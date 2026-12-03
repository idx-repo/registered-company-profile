<?php

namespace app\services;

use app\models\Company;
use app\models\FinancialReport;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use Throwable;
use Yii;

/**
 * PHP 8.4-native XBRL 2.1 instance parser for IDX financial reports.
 *
 * Uses DOMDocument/DOMXPath and bcmath for high-precision numeric parsing,
 * storing facts idempotently into `financial_reports` inside a DB transaction.
 */
class XbrlParserService
{
    private const XBRLI_NS = 'http://www.xbrl.org/2003/instance';

    /**
     * Parse an XBRL instance file and persist its facts for the target company.
     *
     * @param string $filePath Absolute or relative path to the `.xbrl` / `.xml` file.
     * @param string|null $companyCode Optional 4-letter ticker override (e.g. "AALI").
     * @return array{company_code: string, processed: int, inserted: int, updated: int, skipped: int}
     */
    public function importFile(string $filePath, ?string $companyCode = null): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException("XBRL file not found or not readable: {$filePath}");
        }

        $xml = file_get_contents($filePath);
        if ($xml === false || trim($xml) === '') {
            throw new RuntimeException("XBRL file is empty: {$filePath}");
        }

        return $this->importXml($xml, $companyCode, basename($filePath));
    }

    /**
     * Parse raw XBRL XML string and persist facts idempotently.
     *
     * @param string $xml
     * @param string|null $companyCode
     * @param string|null $sourceFile
     * @return array{company_code: string, processed: int, inserted: int, updated: int, skipped: int}
     */
    public function importXml(string $xml, ?string $companyCode = null, ?string $sourceFile = null): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previousErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        if (!$loaded || $dom->documentElement === null) {
            $firstError = $errors[0]->message ?? 'Invalid XML';
            throw new RuntimeException('Failed to parse XBRL XML: ' . trim($firstError));
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('xbrli', self::XBRLI_NS);

        $contexts = $this->parseContexts($xpath);
        $units = $this->parseUnits($xpath);

        $resolvedCode = $this->resolveCompanyCode($companyCode, $contexts);
        if ($resolvedCode === null) {
            throw new RuntimeException('Unable to determine company ticker code from XBRL contexts or arguments.');
        }

        $company = Company::findOne(['code' => $resolvedCode]);
        if ($company === null) {
            throw new RuntimeException("Company with code '{$resolvedCode}' not found in database.");
        }

        $facts = $this->extractFacts($dom->documentElement, $contexts, $units);

        $inserted = 0;
        $updated = 0;
        $skipped = 0;

        $transaction = Yii::$app->db->beginTransaction();
        try {
            foreach ($facts as $fact) {
                $existing = FinancialReport::findOne([
                    'company_id' => $company->id,
                    'context_ref' => $fact['context_ref'],
                    'concept' => $fact['concept'],
                ]);

                if ($existing === null) {
                    $record = new FinancialReport();
                    $record->company_id = $company->id;
                    $record->context_ref = $fact['context_ref'];
                    $record->concept = $fact['concept'];
                    $this->populateRecord($record, $fact, $sourceFile);
                    if (!$record->save()) {
                        throw new RuntimeException('Failed to save FinancialReport: ' . json_encode($record->errors));
                    }
                    $inserted++;
                } else {
                    $this->populateRecord($existing, $fact, $sourceFile);
                    if ($existing->getDirtyAttributes() !== []) {
                        if (!$existing->save()) {
                            throw new RuntimeException('Failed to update FinancialReport: ' . json_encode($existing->errors));
                        }
                        $updated++;
                    } else {
                        $skipped++;
                    }
                }
            }

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        return [
            'company_code' => $company->code,
            'processed' => count($facts),
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * Parse `<xbrli:context>` elements into a map keyed by context ID.
     *
     * @return array<string, array{entity: ?string, period_start: ?string, period_end: ?string, period_type: string, fiscal_year: ?int}>
     */
    private function parseContexts(DOMXPath $xpath): array
    {
        $contexts = [];
        $nodes = $xpath->query('//xbrli:context');
        if ($nodes === false) {
            return $contexts;
        }

        foreach ($nodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $id = trim($node->getAttribute('id'));
            if ($id === '') {
                continue;
            }

            $entityNode = $xpath->query('xbrli:entity/xbrli:identifier', $node)->item(0);
            $entity = $entityNode ? strtoupper(trim($entityNode->textContent)) : null;

            $instantNode = $xpath->query('xbrli:period/xbrli:instant', $node)->item(0);
            $startNode = $xpath->query('xbrli:period/xbrli:startDate', $node)->item(0);
            $endNode = $xpath->query('xbrli:period/xbrli:endDate', $node)->item(0);

            $periodStart = $startNode ? $this->normalizeDate($startNode->textContent) : null;
            $periodEnd = $endNode
                ? $this->normalizeDate($endNode->textContent)
                : ($instantNode ? $this->normalizeDate($instantNode->textContent) : null);

            $fiscalYear = $periodEnd !== null ? (int) substr($periodEnd, 0, 4) : null;
            $periodType = $this->inferPeriodType($periodStart, $periodEnd);

            $contexts[$id] = [
                'entity' => $entity,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'period_type' => $periodType,
                'fiscal_year' => $fiscalYear,
            ];
        }

        return $contexts;
    }

    /**
     * Parse `<xbrli:unit>` elements into a map keyed by unit ID.
     *
     * @return array<string, string>
     */
    private function parseUnits(DOMXPath $xpath): array
    {
        $units = [];
        $nodes = $xpath->query('//xbrli:unit');
        if ($nodes === false) {
            return $units;
        }

        foreach ($nodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $id = trim($node->getAttribute('id'));
            if ($id === '') {
                continue;
            }

            $measureNode = $xpath->query('xbrli:measure', $node)->item(0);
            if ($measureNode) {
                $measure = trim($measureNode->textContent);
                if (str_contains($measure, ':')) {
                    [, $measure] = explode(':', $measure, 2);
                }
                $units[$id] = strtoupper(substr($measure, 0, 16));
            }
        }

        return $units;
    }

    /**
     * Extract fact elements from the XBRL root element.
     *
     * @param array<string, array{entity: ?string, period_start: ?string, period_end: ?string, period_type: string, fiscal_year: ?int}> $contexts
     * @param array<string, string> $units
     * @return array<int, array<string, mixed>>
     */
    private function extractFacts(DOMElement $root, array $contexts, array $units): array
    {
        $facts = [];
        $ignoredLocalNames = ['schemaRef', 'linkbaseRef', 'roleRef', 'arcroleRef', 'context', 'unit', 'footnoteLink'];

        foreach ($root->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }

            $localName = $child->localName;
            if (in_array($localName, $ignoredLocalNames, true)) {
                continue;
            }

            $contextRef = trim($child->getAttribute('contextRef'));
            if ($contextRef === '' || !isset($contexts[$contextRef])) {
                continue;
            }

            $ctx = $contexts[$contextRef];
            $unitRef = trim($child->getAttribute('unitRef')) ?: null;
            $decimals = trim($child->getAttribute('decimals')) ?: null;
            $rawValue = trim($child->textContent);

            if ($rawValue === '') {
                continue;
            }

            $numericValue = null;
            $textValue = null;

            if ($unitRef !== null && is_numeric($rawValue)) {
                $numericValue = $this->normalizeNumericWithBcmath($rawValue);
            } else {
                $textValue = $rawValue;
            }

            $facts[] = [
                'period_type' => $ctx['period_type'],
                'fiscal_year' => $ctx['fiscal_year'],
                'period_start' => $ctx['period_start'],
                'period_end' => $ctx['period_end'],
                'currency' => ($unitRef !== null && isset($units[$unitRef])) ? $units[$unitRef] : 'IDR',
                'taxonomy_namespace' => $child->namespaceURI ?: null,
                'concept' => substr($localName, 0, 191),
                'label' => $this->humanizeConcept($localName),
                'context_ref' => substr($contextRef, 0, 128),
                'unit_ref' => $unitRef ? substr($unitRef, 0, 64) : null,
                'decimals' => $decimals ? substr($decimals, 0, 16) : null,
                'value_numeric' => $numericValue,
                'value_text' => $textValue,
            ];
        }

        return $facts;
    }

    /**
     * Normalize numeric string using bcmath to 4 decimal places without float precision loss.
     */
    private function normalizeNumericWithBcmath(string $value): string
    {
        return bcadd($value, '0', 4);
    }

    private function populateRecord(FinancialReport $record, array $fact, ?string $sourceFile): void
    {
        $record->period_type = $fact['period_type'];
        $record->fiscal_year = $fact['fiscal_year'];
        $record->period_start = $fact['period_start'];
        $record->period_end = $fact['period_end'];
        $record->currency = $fact['currency'];
        $record->taxonomy_namespace = $fact['taxonomy_namespace'];
        $record->label = $fact['label'];
        $record->unit_ref = $fact['unit_ref'];
        $record->decimals = $fact['decimals'];
        $record->value_numeric = $fact['value_numeric'];
        $record->value_text = $fact['value_text'];
        $record->source_file = $sourceFile ? substr($sourceFile, 0, 255) : null;
    }

    private function resolveCompanyCode(?string $companyCode, array $contexts): ?string
    {
        if ($companyCode !== null && trim($companyCode) !== '') {
            return strtoupper(substr(trim($companyCode), 0, 4));
        }

        foreach ($contexts as $ctx) {
            if (!empty($ctx['entity']) && preg_match('/^[A-Z]{4}$/', $ctx['entity'])) {
                return $ctx['entity'];
            }
        }

        return null;
    }

    private function normalizeDate(string $value): ?string
    {
        $trimmed = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $trimmed, $matches)) {
            return $matches[0];
        }

        return null;
    }

    private function inferPeriodType(?string $start, ?string $end): string
    {
        if ($start === null || $end === null) {
            return 'instant';
        }

        $startTs = strtotime($start);
        $endTs = strtotime($end);
        if ($startTs === false || $endTs === false) {
            return 'annual';
        }

        $days = (int) round(($endTs - $startTs) / 86400);
        if ($days >= 350) {
            return 'annual';
        }
        if ($days >= 250) {
            return 'Q3';
        }
        if ($days >= 160) {
            return 'Q2';
        }
        if ($days >= 70) {
            return 'Q1';
        }

        return 'interim';
    }

    private function humanizeConcept(string $concept): string
    {
        $spaced = preg_replace('/(?<!^)([A-Z])/', ' $1', $concept);
        return substr(trim((string) $spaced), 0, 255);
    }
}
