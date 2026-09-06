<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;

final class ApplicationReportExport
{
    /** @param array<string, mixed> $summary */
    public function build(Collection $rows, array $summary): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $dataSheet = $spreadsheet->getActiveSheet();
        $dataSheet->setTitle('Data Peserta');
        $headers = ['No.', 'Kode Pengajuan', 'Nama Lengkap beserta Gelar', 'NIP', 'Instansi', 'Unit Kerja', 'Periode', 'Kategori', 'Jenjang UPKP', 'Status', 'Tanggal Pengiriman', 'Submission'];
        $dataSheet->fromArray($headers, null, 'A1');

        foreach ($rows->values() as $index => $row) {
            $excelRow = $index + 2;
            $values = [
                $index + 1,
                $row['code'],
                $row['display_name'],
                $row['nip'],
                $row['institution'],
                $row['work_unit'],
                $row['period'],
                $row['category'],
                $row['level'] ?? '—',
                $row['status'],
                $row['submitted_at'] ? Date::PHPToExcel($row['submitted_at']) : null,
                $row['submission_sequence'],
            ];

            foreach ($values as $columnIndex => $value) {
                $cell = $dataSheet->getCell([$columnIndex + 1, $excelRow]);

                if (in_array($columnIndex, [1, 2, 3, 4, 5, 6, 7, 8, 9], true)) {
                    $cell->setValueExplicit($this->safeText((string) $value), DataType::TYPE_STRING);
                } else {
                    $cell->setValue($value);
                }
            }
        }

        $lastRow = max(2, $rows->count() + 1);
        $dataSheet->getStyle('A1:L1')->applyFromArray($this->headerStyle());
        $dataSheet->getStyle("A1:L{$lastRow}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->setColor(new Color('FFD7DEE8'));
        $dataSheet->getStyle("A2:L{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $dataSheet->getStyle("C2:J{$lastRow}")->getAlignment()->setWrapText(true);
        $dataSheet->getStyle("K2:K{$lastRow}")->getNumberFormat()->setFormatCode('dd-mm-yyyy hh:mm');
        $dataSheet->getStyle("B2:B{$lastRow}")->getNumberFormat()->setFormatCode('@');
        $dataSheet->getStyle("D2:D{$lastRow}")->getNumberFormat()->setFormatCode('@');
        $dataSheet->freezePane('A2');
        $dataSheet->setAutoFilter("A1:L{$lastRow}");
        foreach (['A' => 7, 'B' => 19, 'C' => 30, 'D' => 22, 'E' => 28, 'F' => 30, 'G' => 22, 'H' => 28, 'I' => 16, 'J' => 20, 'K' => 21, 'L' => 13] as $column => $width) {
            $dataSheet->getColumnDimension($column)->setWidth($width);
        }

        $summarySheet = $spreadsheet->createSheet();
        $summarySheet->setTitle('Ringkasan');
        $summarySheet->setCellValue('A1', 'Ringkasan Laporan Registrasi UD-UPKP');
        $summarySheet->setCellValue('A2', 'Jumlah dihitung dari filter yang sama dengan tabel data.');
        $summarySheet->setCellValue('A3', 'Total pengajuan');
        $summarySheet->setCellValue('B3', $summary['total']);
        $summarySheet->getStyle('A1:B1')->getFont()->setBold(true)->setSize(14)->setColor(new Color('FF173F73'));
        $summarySheet->getStyle('A3:B3')->applyFromArray($this->headerStyle());
        $rowCursor = 5;

        foreach (['Kategori' => $summary['categories'], 'Jenjang UPKP' => $summary['levels'], 'Instansi' => $summary['institutions'], 'Status' => $summary['statuses']] as $title => $items) {
            $summarySheet->setCellValue("A{$rowCursor}", $title);
            $summarySheet->setCellValue("B{$rowCursor}", 'Jumlah');
            $summarySheet->getStyle("A{$rowCursor}:B{$rowCursor}")->applyFromArray($this->headerStyle());
            $rowCursor++;

            foreach ($items as $label => $count) {
                $summarySheet->setCellValueExplicit("A{$rowCursor}", $this->safeText((string) $label), DataType::TYPE_STRING);
                $summarySheet->setCellValue("B{$rowCursor}", $count);
                $rowCursor++;
            }

            $rowCursor++;
        }

        $summarySheet->getColumnDimension('A')->setWidth(42);
        $summarySheet->getColumnDimension('B')->setWidth(14);
        $summarySheet->getStyle("A1:B{$rowCursor}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function safeText(string $value): string
    {
        return preg_match('/^[=+\-@]/', ltrim($value)) === 1 ? "'".$value : $value;
    }

    /** @return array<string, mixed> */
    private function headerStyle(): array
    {
        return [
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF173F73']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ];
    }
}
