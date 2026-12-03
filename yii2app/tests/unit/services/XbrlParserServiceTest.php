<?php

namespace tests\unit\services;

use app\models\Company;
use app\models\FinancialReport;
use app\services\XbrlParserService;
use Codeception\Test\Unit;

class XbrlParserServiceTest extends Unit
{
    private ?Company $company = null;

    protected function _before(): void
    {
        $this->company = Company::findOne(['code' => 'AALI']);
        if ($this->company === null) {
            $this->company = new Company([
                'code' => 'AALI',
                'name' => 'PT Astra Agro Lestari Tbk',
            ]);
            $this->assertTrue($this->company->save());
        }

        FinancialReport::deleteAll(['company_id' => $this->company->id]);
    }

    public function testImportFileIsIdempotentAndPreservesBcmathPrecision(): void
    {
        $fixture = dirname(__DIR__, 2) . '/_data/sample_aali.xbrl';
        $service = new XbrlParserService();

        $firstRun = $service->importFile($fixture);
        $this->assertSame('AALI', $firstRun['company_code']);
        $this->assertSame(4, $firstRun['processed']);
        $this->assertSame(4, $firstRun['inserted']);
        $this->assertSame(0, $firstRun['updated']);
        $this->assertSame(0, $firstRun['skipped']);

        $assets = FinancialReport::findOne([
            'company_id' => $this->company->id,
            'concept' => 'Assets',
            'context_ref' => 'CTX_FY2025_INSTANT',
        ]);
        $this->assertNotNull($assets);
        $this->assertSame('28901234567890.1234', $assets->value_numeric);
        $this->assertSame('IDR', $assets->currency);
        $this->assertSame(2025, (int) $assets->fiscal_year);

        $entityName = FinancialReport::findOne([
            'company_id' => $this->company->id,
            'concept' => 'EntityName',
            'context_ref' => 'CTX_FY2025_DURATION',
        ]);
        $this->assertNotNull($entityName);
        $this->assertSame('PT Astra Agro Lestari Tbk', $entityName->value_text);
        $this->assertSame('annual', $entityName->period_type);

        // Second run must be idempotent (0 inserted, 0 updated, 4 skipped)
        $secondRun = $service->importFile($fixture);
        $this->assertSame(4, $secondRun['processed']);
        $this->assertSame(0, $secondRun['inserted']);
        $this->assertSame(0, $secondRun['updated']);
        $this->assertSame(4, $secondRun['skipped']);
    }
}
