<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SpreadsheetExportService
{
    /**
     * Generate and download an XLSX workbook with one or more worksheets.
     *
     * @param  list<array{name: string, headings: list<string>, rows: iterable<int, list<bool|float|int|string|null>>}>  $sheets
     */
    public function downloadXlsx(string $filename, array $sheets): BinaryFileResponse
    {
        $tempDir = storage_path('app/private/exports');
        File::ensureDirectoryExists($tempDir);

        $tempPath = $tempDir.DIRECTORY_SEPARATOR.uniqid('export_', true).'.xlsx';
        $writer = new Writer;
        $writer->openToFile($tempPath);

        $headerStyle = (new Style)->setFontBold();

        foreach ($sheets as $index => $sheetData) {
            if ($index === 0) {
                $sheet = $writer->getCurrentSheet();
            } else {
                $sheet = $writer->addNewSheetAndMakeItCurrent();
            }

            $sheetName = substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $sheetData['name']) ?: 'Sheet', 0, 31);
            $sheet->setName($sheetName);

            $writer->addRow(Row::fromValues($sheetData['headings'], $headerStyle));

            foreach ($sheetData['rows'] as $row) {
                $writer->addRow(Row::fromValues(array_values($row)));
            }
        }

        $writer->close();

        return response()
            ->download($tempPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }
}
