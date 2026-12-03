<?php

namespace app\commands;

use app\services\XbrlParserService;
use Throwable;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Console command for importing IDX XBRL financial report instances.
 */
class XbrlController extends Controller
{
    /**
     * Import an XBRL instance file into the `financial_reports` table.
     *
     * @param string $filePath Path to the `.xbrl` or `.xml` file.
     * @param string|null $companyCode Optional 4-letter ticker code override (e.g. AALI).
     * @return int
     */
    public function actionImportFile(string $filePath, ?string $companyCode = null): int
    {
        $service = new XbrlParserService();
        try {
            $result = $service->importFile($filePath, $companyCode);
        } catch (Throwable $e) {
            $this->stderr("XBRL import failed: {$e->getMessage()}\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout(
            sprintf(
                "XBRL import completed for %s: processed=%d, inserted=%d, updated=%d, skipped=%d\n",
                $result['company_code'],
                $result['processed'],
                $result['inserted'],
                $result['updated'],
                $result['skipped']
            ),
            Console::FG_GREEN
        );

        return ExitCode::OK;
    }
}
