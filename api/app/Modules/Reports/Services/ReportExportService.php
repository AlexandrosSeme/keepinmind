<?php

declare(strict_types=1);

namespace App\Modules\Reports\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Report export: plain CSV or a real Office Open XML (.xlsx) workbook via
 * PhpSpreadsheet. Server-side so large reports never need to travel to the
 * browser as JSON first.
 */
final class ReportExportService
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function response(array $rows, string $filename, string $format): StreamedResponse
    {
        $headers = $rows === [] ? [] : array_keys($rows[0]);
        $isXlsx = $format === 'xlsx';

        return response()->streamDownload(
            function () use ($rows, $headers, $isXlsx): void {
                if ($isXlsx) {
                    $this->writeXlsx($headers, $rows);
                    return;
                }

                $handle = fopen('php://output', 'w');
                fwrite($handle, "\u{FEFF}");
                fputcsv($handle, $headers);
                foreach ($rows as $row) {
                    fputcsv($handle, array_map(
                        static fn ($value) => is_array($value) ? json_encode($value) : (string) ($value ?? ''),
                        $row,
                    ));
                }
                fclose($handle);
            },
            $filename.($isXlsx ? '.xlsx' : '.csv'),
            [
                'Content-Type' => $isXlsx
                    ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                    : 'text/csv; charset=utf-8',
                'Cache-Control' => 'no-cache',
            ],
        );
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function writeXlsx(array $headers, array $rows): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report');

        $data = [$headers];
        foreach ($rows as $row) {
            $data[] = array_map(
                static fn ($value) => is_array($value) ? json_encode($value) : $value,
                array_values($row),
            );
        }
        $sheet->fromArray($data, null, 'A1', true);

        if ($headers !== []) {
            $lastColumn = $sheet->getHighestColumn();
            $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '0B0B0D']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'D7FF1E'],
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->freezePane('A2');

            foreach (range('A', $lastColumn) as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
        }

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
    }
}
