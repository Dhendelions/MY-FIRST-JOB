<?php

namespace App\Services\Payroll;

use App\Models\PayrollPeriod;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Exports a 1:1 faithful 4-sheet Payroll workbook (Absensi, Borongan, Payroll, THR)
 * replicating the exact layout, employee order, colors, borders, freeze panes,
 * 35 additional empty rows, blank-vs-zero rules, and Excel formulas of `Payroll.xlsx`.
 */
class PayrollXlsxExporter
{
    private const THIN_BORDER = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => '000000'],
            ],
        ],
    ];

    public function __construct(
        private PayrollAttendanceService $attendanceService,
        private PayrollBoronganService $boronganService,
        private PayrollCalculationService $calculationService,
        private PayrollThrService $thrService
    ) {
    }

    public function createWorkbook(PayrollPeriod $period): Spreadsheet
    {
        $period->loadMissing('operationalYear', 'monthlyWorkspace');

        $workbook = new Spreadsheet();
        $workbook->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $absensiData = $this->attendanceService->getWorksheetData($period);
        $boronganData = $this->boronganService->getWorksheetData($period);
        $payrollData = $this->calculationService->getWorksheetData($period);
        $thrData = $this->thrService->getWorksheetData($period);

        $absensiSheet = $workbook->getActiveSheet();
        $absensiSheet->setTitle('Absensi');
        $this->buildAbsensiSheet($absensiSheet, $absensiData);

        $boronganSheet = $workbook->createSheet();
        $boronganSheet->setTitle('Borongan');
        $boronganPaidRow = $this->buildBoronganSheet($boronganSheet, $boronganData);

        $payrollSheet = $workbook->createSheet();
        $payrollSheet->setTitle('Payroll');
        $this->buildPayrollSheet($payrollSheet, $payrollData, $absensiData, $boronganData, $boronganPaidRow);

        $thrSheet = $workbook->createSheet();
        $thrSheet->setTitle('THR');
        $this->buildThrSheet($thrSheet, $thrData);

        $workbook->setActiveSheetIndex(0);

        return $workbook;
    }

    public function writeToPath(PayrollPeriod $period, string $path): void
    {
        $writer = new Xlsx($this->createWorkbook($period));
        $writer->save($path);
    }

    private function buildAbsensiSheet(Worksheet $sheet, array $data): int
    {
        $cycleDates = $data['cycle_dates'] ?? [];
        $attendancesBySlot = $data['attendances']->keyBy('row_order');
        // Absensi headers rows 1..2 -> slots 1..35 occupy rows 3..37 (Total = row 38)
        $maxOpsSlot = max(35, (int) ($attendancesBySlot->keys()->max() ?? 0));
        $highlightedSlots = [1, 2, 4, 5, 7, 8, 10, 11, 13, 14, 15, 16, 18, 19, 20, 21];

        $sheet->freezePane('C3');
        $sheet->getRowDimension(1)->setRowHeight(15);
        $sheet->getColumnDimension('B')->setWidth(11.14);

        $sheet->setCellValue('A1', 'No');
        $sheet->setCellValue('B1', 'Nama');
        $sheet->mergeCells('A1:A2');
        $sheet->mergeCells('B1:B2');
        $sheet->getStyle('A1:B2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:B2')->getFont()->setBold(true);

        $subHeaders = ['Bongkar', 'Muat', 'Lembur', 'Overtime', 'Absen'];
        $dayColStartMap = [];
        $colIndex = 3;

        foreach ($cycleDates as $dIdx => $dayMeta) {
            $dayNum = (int) ($dayMeta['day_number'] ?? 0);
            $dayLabel = $dayMeta['label'] ?? (string) $dayNum;
            $isSunday = (bool) ($dayMeta['is_sunday'] ?? false);
            $startLetter = Coordinate::stringFromColumnIndex($colIndex);
            $endLetter = Coordinate::stringFromColumnIndex($colIndex + 4);
            $subBg = ($dIdx % 2 === 0) ? 'E6B9B8' : 'B6DEE8';
            $headBg = $isSunday ? 'FF0000' : $subBg;

            $sheet->setCellValue("{$startLetter}1", is_numeric($dayLabel) ? (int) $dayLabel : $dayLabel);
            $sheet->mergeCells("{$startLetter}1:{$endLetter}1");
            $this->fillRange($sheet, "{$startLetter}1:{$endLetter}1", $headBg);
            $sheet->getStyle("{$startLetter}1:{$endLetter}1")->getFont()->setBold(true);
            $sheet->getStyle("{$startLetter}1:{$endLetter}1")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $dayColStartMap[$dayNum] = ['start' => $colIndex, 'bg' => $subBg];

            foreach ($subHeaders as $offset => $label) {
                $letter = Coordinate::stringFromColumnIndex($colIndex + $offset);
                $sheet->setCellValue("{$letter}2", $label);
                $sheet->getStyle("{$letter}2")->getFont()->setBold(true);
                $sheet->getStyle("{$letter}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $this->fillRange($sheet, "{$letter}2", $subBg);
                if ($label === 'Absen') {
                    $sheet->getStyle("{$letter}2")->getFont()->getColor()->setRGB('FF0000');
                }
            }
            $colIndex += 5;
        }

        $summaryStartCol = $colIndex;
        $fb = Coordinate::stringFromColumnIndex($summaryStartCol);
        $fc = Coordinate::stringFromColumnIndex($summaryStartCol + 1);
        $fd = Coordinate::stringFromColumnIndex($summaryStartCol + 2);
        $fe = Coordinate::stringFromColumnIndex($summaryStartCol + 3);
        $ff = Coordinate::stringFromColumnIndex($summaryStartCol + 4);
        $fg = Coordinate::stringFromColumnIndex($summaryStartCol + 5);
        $fh = Coordinate::stringFromColumnIndex($summaryStartCol + 6);
        $fi = Coordinate::stringFromColumnIndex($summaryStartCol + 7);
        $fj = Coordinate::stringFromColumnIndex($summaryStartCol + 8);

        $sheet->setCellValue("{$fb}1", 'T O T A L');
        $sheet->mergeCells("{$fb}1:{$fg}1");
        $this->fillRange($sheet, "{$fb}1:{$fg}1", 'CCC1DA');
        $sheet->getStyle("{$fb}1:{$fg}1")->getFont()->setBold(true);
        $sheet->getStyle("{$fb}1:{$fg}1")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach (['Bongkar', 'Muat', 'Lembur', 'Overtime', 'Absen', 'Total'] as $offset => $lbl) {
            $colL = Coordinate::stringFromColumnIndex($summaryStartCol + $offset);
            $sheet->setCellValue("{$colL}2", $lbl);
            $sheet->getStyle("{$colL}2")->getFont()->setBold(true);
            $sheet->getStyle("{$colL}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $this->fillRange($sheet, "{$colL}2", 'CCC1DA');
            if ($lbl === 'Absen') {
                $sheet->getStyle("{$colL}2")->getFont()->getColor()->setRGB('FF0000');
            }
        }

        $sheet->setCellValue("{$fh}1", 'Grand Total');
        $sheet->mergeCells("{$fh}1:{$fh}2");
        $this->fillRange($sheet, "{$fh}1:{$fh}2", 'FABF8F');
        $sheet->setCellValue("{$fi}1", 'Month');
        $sheet->mergeCells("{$fi}1:{$fi}2");
        $sheet->setCellValue("{$fj}1", 'Total Absen');
        $sheet->mergeCells("{$fj}1:{$fj}2");
        $sheet->getStyle("{$fh}1:{$fj}2")->getFont()->setBold(true);
        $sheet->getStyle("{$fh}1:{$fj}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        foreach ([$fb => 11.57, $fc => 10.29, $fd => 11.0, $fe => 9.57, $ff => 11.29, $fg => 10.57] as $colL => $width) {
            $sheet->getColumnDimension($colL)->setWidth($width);
        }

        for ($slot = 1; $slot <= $maxOpsSlot; $slot++) {
            $row = $slot + 2;
            $att = $attendancesBySlot->get($slot);
            $isHighlighted = in_array($slot, $highlightedSlots, true);

            $sheet->setCellValue("A{$row}", $slot);
            $sheet->setCellValue("B{$row}", $att?->employee?->name ?? '');
            $sheet->getStyle("A{$row}:B{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($isHighlighted) {
                $this->fillRange($sheet, "A{$row}:B{$row}", 'E6B9B8');
            }

            $daysByNum = $att ? $att->days->keyBy('day_number') : collect();
            $catCols = [[], [], [], [], []];

            foreach ($dayColStartMap as $dayNum => $meta) {
                $startCol = $meta['start'];
                $day = $daysByNum->get($dayNum);
                if ($isHighlighted) {
                    $endDayL = Coordinate::stringFromColumnIndex($startCol + 4);
                    $this->fillRange($sheet, Coordinate::stringFromColumnIndex($startCol) . "{$row}:{$endDayL}{$row}", $meta['bg']);
                }
                foreach (['bongkar', 'muat', 'lembur', 'overtime', 'absen'] as $idx => $field) {
                    $letter = Coordinate::stringFromColumnIndex($startCol + $idx);
                    $catCols[$idx][] = "{$letter}{$row}";
                    if ($day && $day->{$field} !== null) {
                        $sheet->setCellValue("{$letter}{$row}", (int) $day->{$field});
                    }
                }
            }

            $sumLetters = [$fb, $fc, $fd, $fe, $ff];
            for ($idx = 0; $idx < 5; $idx++) {
                $letter = $sumLetters[$idx];
                if ($catCols[$idx] !== []) {
                    $sheet->setCellValue("{$letter}{$row}", '=' . implode('+', $catCols[$idx]));
                }
            }

            $sheet->setCellValue("{$fg}{$row}", "=({$fb}{$row}+{$fc}{$row}+{$fd}{$row}+{$fe}{$row})-{$ff}{$row}");
            $sheet->getStyle("{$fb}{$row}:{$fh}{$row}")->getFont()->setBold(true);
            $sheet->getStyle("{$ff}{$row}")->getFont()->getColor()->setRGB('FF0000');

            if ($isHighlighted) {
                $this->fillRange($sheet, "{$fb}{$row}:{$fg}{$row}", 'CCC1DA');
                $this->fillRange($sheet, "{$fh}{$row}", 'FABF8F');
            }

            if ($att && $att->previous_accumulated_absen !== null) {
                $sheet->setCellValue("{$fi}{$row}", (int) $att->previous_accumulated_absen);
                $sheet->setCellValue("{$fj}{$row}", "={$ff}{$row}+{$fi}{$row}");
            }
            $sheet->getStyle("{$fi}{$row}:{$fj}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("{$fj}{$row}")->getFont()->setBold(true);
        }

        $lastEmpRow = $maxOpsSlot + 2;
        $totRow = $lastEmpRow + 1;
        $sheet->getRowDimension($totRow)->setRowHeight(15.75);
        foreach ([$fb, $fc, $fd, $fe, $ff, $fg] as $colL) {
            $sheet->setCellValue("{$colL}{$totRow}", "=SUM({$colL}3:{$colL}{$lastEmpRow})");
        }
        $sheet->getStyle("{$fb}{$totRow}:{$fg}{$totRow}")->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle("{$ff}{$totRow}")->getFont()->getColor()->setRGB('FF0000');

        $sheet->getStyle("A1:{$fj}{$lastEmpRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("{$fb}{$totRow}:{$fj}{$totRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("C3:{$fj}{$totRow}")->getNumberFormat()->setFormatCode('#,##0');

        return $maxOpsSlot;
    }

    private function buildBoronganSheet(Worksheet $sheet, array $data): int
    {
        $rate = (float) ($data['trimming_rate_per_kg'] ?? 1650);
        $batches = $data['batches'];
        $summaries = $data['summaries'];

        $defaultWorkers = ['B Har', 'B Katri', 'Tika'];
        $existingWorkers = $summaries->pluck('worker_name')->values()->all();
        $workerNames = array_values(array_unique(array_merge($defaultWorkers, $existingWorkers)));
        $palette = ['B Har' => 'C3D69B', 'B Katri' => 'FABF8F', 'Tika' => '93CEDD'];

        $sheet->freezePane('C4');
        $sheet->getRowDimension(2)->setRowHeight(18);
        $sheet->getColumnDimension('A')->setWidth(10.43);
        $sheet->getColumnDimension('B')->setWidth(9.0);

        $sheet->setCellValue('D1', $rate);
        $this->fillRange($sheet, 'C1', 'FF0000');
        $this->fillRange($sheet, 'D1', 'FFFF00');
        $this->fillRange($sheet, 'E1', '92D050');
        $sheet->getStyle('C1:E1')->getFont()->setBold(true);
        $sheet->getStyle('C1:E1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C1:E1')->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle('D1')->getNumberFormat()->setFormatCode('#,##0');

        $sheet->setCellValue('A2', 'Tanggal');
        $sheet->setCellValue('B2', 'Raw Mtrl');
        $sheet->mergeCells('A2:A3');
        $sheet->mergeCells('B2:B3');
        $sheet->getStyle('A2:B3')->getFont()->setBold(true);
        $sheet->getStyle('A2:B3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $colIndex = 3;
        $workerStartCol = [];
        foreach ($workerNames as $wIdx => $workerName) {
            $bg = $palette[$workerName] ?? (($wIdx % 2 === 0) ? 'C3D69B' : '93CEDD');
            $start = Coordinate::stringFromColumnIndex($colIndex);
            $end = Coordinate::stringFromColumnIndex($colIndex + 4);
            $sheet->setCellValue("{$start}2", $workerName);
            $sheet->mergeCells("{$start}2:{$end}2");
            foreach (['Rm', 'Hasil', 'Rp', 'Average', '%'] as $off => $sub) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIndex + $off) . '3', $sub);
            }
            $this->fillRange($sheet, "{$start}2:{$end}3", $bg);
            $sheet->getStyle("{$start}2:{$end}3")->getFont()->setBold(true);
            $sheet->getStyle("{$start}2:{$end}3")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $workerStartCol[$workerName] = ['start' => $colIndex, 'bg' => $bg];
            $colIndex += 5;
        }

        $totalStart = $colIndex;
        $totStartL = Coordinate::stringFromColumnIndex($totalStart);
        $totR3EndL = Coordinate::stringFromColumnIndex($totalStart + 3);
        $totRpCol = Coordinate::stringFromColumnIndex($totalStart + 4);
        $sheet->setCellValue("{$totStartL}2", 'Total Fillet');
        $sheet->mergeCells("{$totStartL}2:{$totR3EndL}2");
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($totalStart) . '3', 'Bahan');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($totalStart + 1) . '3', '%');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($totalStart + 2) . '3', 'Hasil');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($totalStart + 3) . '3', '%');
        $sheet->getStyle("{$totStartL}2:{$totR3EndL}3")->getFont()->setBold(true);
        $sheet->getStyle("{$totStartL}2:{$totR3EndL}3")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $batchesBySlot = [];
        $nextSlot = 1;
        foreach ($batches as $b) {
            $slot = (int) $b->sort_order > 0 ? (int) $b->sort_order : $nextSlot++;
            while (isset($batchesBySlot[$slot])) {
                $slot++;
            }
            $batchesBySlot[$slot] = $b;
        }
        // Borongan rate row 1, headers 2..3 -> batch slots 1..32 occupy rows 4..35 (Summary rows 36..40)
        $maxBoronganSlot = max(32, $batchesBySlot !== [] ? max(array_keys($batchesBySlot)) : 0);

        for ($slot = 1; $slot <= $maxBoronganSlot; $slot++) {
            $row = $slot + 3;
            $batch = $batchesBySlot[$slot] ?? null;

            if ($batch) {
                $sheet->setCellValue("A{$row}", $batch->date_label);
                if ($batch->raw_material_kg !== null) {
                    $sheet->setCellValue("B{$row}", (float) $batch->raw_material_kg);
                }
            }
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $itemsByWorker = $batch ? $batch->items->keyBy('worker_name') : collect();
            $rmRefs = [];
            $hasilRefs = [];

            foreach ($workerNames as $wName) {
                $startCol = $workerStartCol[$wName]['start'];
                $bg = $workerStartCol[$wName]['bg'];
                $rmCol = Coordinate::stringFromColumnIndex($startCol);
                $hasilCol = Coordinate::stringFromColumnIndex($startCol + 1);
                $rpCol = Coordinate::stringFromColumnIndex($startCol + 2);
                $pctCol = Coordinate::stringFromColumnIndex($startCol + 4);

                $this->fillRange($sheet, "{$rmCol}{$row}:{$pctCol}{$row}", $bg);
                $rmRefs[] = "{$rmCol}{$row}";
                $hasilRefs[] = "{$hasilCol}{$row}";

                $item = $itemsByWorker->get($wName);
                if ($item && $item->raw_material_kg !== null) {
                    $sheet->setCellValue("{$rmCol}{$row}", (float) $item->raw_material_kg);
                }
                if ($item && $item->fillet_yield_kg !== null) {
                    $sheet->setCellValue("{$hasilCol}{$row}", (float) $item->fillet_yield_kg);
                    $sheet->setCellValue("{$rpCol}{$row}", "={$hasilCol}{$row}*\$D\$1");
                    $sheet->setCellValue("{$pctCol}{$row}", "=IF({$rmCol}{$row}>0,({$hasilCol}{$row}/{$rmCol}{$row})*100,\"\")");
                }
            }

            $totBahanCol = Coordinate::stringFromColumnIndex($totalStart);
            $totBahanPctCol = Coordinate::stringFromColumnIndex($totalStart + 1);
            $totHasilCol = Coordinate::stringFromColumnIndex($totalStart + 2);
            $totHasilPctCol = Coordinate::stringFromColumnIndex($totalStart + 3);

            if ($batch && ($batch->raw_material_kg !== null || $batch->items->isNotEmpty())) {
                $sheet->setCellValue("{$totBahanCol}{$row}", '=' . implode('+', $rmRefs));
                $sheet->setCellValue("{$totBahanPctCol}{$row}", "=IF(B{$row}>0,({$totBahanCol}{$row}/B{$row})*100,\"\")");
                $sheet->setCellValue("{$totHasilCol}{$row}", '=' . implode('+', $hasilRefs));
                $sheet->setCellValue("{$totHasilPctCol}{$row}", "=IF(B{$row}>0,({$totHasilCol}{$row}/B{$row})*100,\"\")");
                $sheet->setCellValue("{$totRpCol}{$row}", "=\$D\$1*{$totHasilCol}{$row}");
            }
            $sheet->getStyle("{$totBahanCol}{$row}:{$totRpCol}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $lastBatchRow = $maxBoronganSlot + 3;
        $totalRow = $lastBatchRow + 1;
        $pendingRow = $totalRow + 1;
        $grandRow = $totalRow + 2;
        $paidRow = $totalRow + 3;
        $selisihRow = $totalRow + 4;

        $sheet->setCellValue("A{$totalRow}", 'Total');
        $sheet->setCellValue("A{$pendingRow}", 'Pendingan');
        $sheet->setCellValue("A{$grandRow}", 'TOTAL');
        $sheet->setCellValue("A{$paidRow}", 'Paid');
        $sheet->setCellValue("A{$selisihRow}", 'Selisih');
        $sheet->getRowDimension($paidRow)->setRowHeight(18.75);

        $summariesByWorker = $summaries->keyBy('worker_name');
        $paidCells = [];
        $grandCells = [];

        foreach ($workerNames as $wName) {
            $startCol = $workerStartCol[$wName]['start'];
            $rmCol = Coordinate::stringFromColumnIndex($startCol);
            $hasilCol = Coordinate::stringFromColumnIndex($startCol + 1);
            $rpCol = Coordinate::stringFromColumnIndex($startCol + 2);
            $pctCol = Coordinate::stringFromColumnIndex($startCol + 4);

            $sheet->setCellValue("{$rmCol}{$totalRow}", "=SUM({$rmCol}4:{$rmCol}{$lastBatchRow})");
            $sheet->setCellValue("{$hasilCol}{$totalRow}", "=SUM({$hasilCol}4:{$hasilCol}{$lastBatchRow})");
            $sheet->setCellValue("{$rpCol}{$totalRow}", "=SUM({$rpCol}4:{$rpCol}{$lastBatchRow})");
            $sheet->setCellValue("{$pctCol}{$totalRow}", "=IF({$rmCol}{$totalRow}>0,({$hasilCol}{$totalRow}/{$rmCol}{$totalRow})*100,\"\")");
            $this->fillRange($sheet, "{$pctCol}{$totalRow}", $workerStartCol[$wName]['bg']);

            $summary = $summariesByWorker->get($wName);
            if ($summary && $summary->pending_wage !== null) {
                $sheet->setCellValue("{$rpCol}{$pendingRow}", (float) $summary->pending_wage);
            }
            $sheet->setCellValue("{$rpCol}{$grandRow}", "={$rpCol}{$totalRow}+{$rpCol}{$pendingRow}");
            $grandCells[] = "{$rpCol}{$grandRow}";

            if ($summary && $summary->paid_wage !== null) {
                $sheet->setCellValue("{$rpCol}{$paidRow}", (float) $summary->paid_wage);
            }
            $paidCells[] = "{$rpCol}{$paidRow}";
            $sheet->setCellValue("{$rpCol}{$selisihRow}", "={$rpCol}{$grandRow}-{$rpCol}{$paidRow}");
        }

        $avgCol = Coordinate::stringFromColumnIndex($totalStart);
        $sheet->setCellValue("{$avgCol}{$grandRow}", '=(' . implode('+', $grandCells) . ')/' . max(1, count($workerNames)));
        $sheet->setCellValue("{$totRpCol}{$totalRow}", "=SUM({$totRpCol}4:{$totRpCol}{$lastBatchRow})");
        $sheet->setCellValue("{$totRpCol}{$paidRow}", '=' . implode('+', $paidCells));

        $lastWorkerColL = Coordinate::stringFromColumnIndex($totalStart - 1);
        $this->fillRange($sheet, "A{$paidRow}:{$lastWorkerColL}{$paidRow}", 'D99694');
        $sheet->getStyle("A{$totalRow}:{$totRpCol}{$selisihRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$paidRow}:B{$paidRow}")->getFont()->setSize(14);
        $sheet->getStyle("C{$paidRow}:{$lastWorkerColL}{$paidRow}")->getFont()->setSize(12);

        $sheet->getStyle("A2:{$totRpCol}{$lastBatchRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("A{$totalRow}:{$lastWorkerColL}{$selisihRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("{$totRpCol}{$totalRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("{$totRpCol}{$paidRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("B4:{$totRpCol}{$selisihRow}")->getNumberFormat()->setFormatCode('#,##0');

        return $paidRow;
    }

    private function buildPayrollSheet(
        Worksheet $sheet,
        array $data,
        array $absensiData,
        array $boronganData,
        int $boronganPaidRow
    ): void {
        $sheet->freezePane('D2');
        $headers = [
            'A' => 'N0', 'B' => 'Nama', 'C' => 'Salary', 'D' => 'Bonus',
            'E' => 'Bongkar', 'F' => 'Muat', 'G' => 'Lembur', 'H' => 'Overtime',
            'I' => 'Absensi', 'J' => 'Total', 'K' => 'Month',
        ];
        foreach ($headers as $col => $title) {
            $sheet->setCellValue("{$col}1", $title);
        }
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->getStyle('A1:K1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('I1')->getFont()->getColor()->setRGB('FF0000');

        foreach (['B' => 10.43, 'C' => 12.29, 'D' => 10.43, 'E' => 10.29, 'F' => 12.14, 'G' => 10.57, 'I' => 10.71, 'J' => 13.57, 'L' => 11.0, 'M' => 11.0, 'N' => 11.0, 'P' => 12.43, 'Q' => 12.57, 'R' => 10.0, 'S' => 9.86] as $colL => $w) {
            $sheet->getColumnDimension($colL)->setWidth($w);
        }

        $calDays = max(1, (int) ($data['calendar_days'] ?? 31));
        $workDays = max(1, (int) ($data['work_days'] ?? 26));
        $dailyConst = (float) ($data['daily_allowance_constant'] ?? 250000);
        $staffConst = (float) ($data['staff_allowance_constant'] ?? 500000);

        $stafBySlot = $data['records']->where('employee_group', 'staf')->keyBy('row_order');
        $opsBySlot = $data['records']->where('employee_group', '!=', 'staf')->keyBy('row_order');
        $maxStafSlot = max(4, (int) ($stafBySlot->keys()->max() ?? 0));
        // Header row 1 + Staf rows 2..5 -> 35 Ops slots occupy rows 6..40 (Total follows)
        $maxOpsSlot = max(35, (int) ($opsBySlot->keys()->max() ?? 0));

        $cycleCount = count($absensiData['cycle_dates'] ?? []);
        $absSummaryStart = 3 + ($cycleCount * 5);
        $absFbCol = Coordinate::stringFromColumnIndex($absSummaryStart);
        $absFcCol = Coordinate::stringFromColumnIndex($absSummaryStart + 1);
        $absFdCol = Coordinate::stringFromColumnIndex($absSummaryStart + 2);
        $absFeCol = Coordinate::stringFromColumnIndex($absSummaryStart + 3);
        $absFfCol = Coordinate::stringFromColumnIndex($absSummaryStart + 4);

        // Top Staf section: rows 2..5
        for ($stafSlot = 1; $stafSlot <= $maxStafSlot; $stafSlot++) {
            $row = $stafSlot + 1;
            $rec = $stafBySlot->get($stafSlot);
            $sheet->setCellValue("A{$row}", $stafSlot);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            if ($rec) {
                $sheet->setCellValue("B{$row}", $rec->employee?->name ?? '');
                if ($rec->base_salary !== null) {
                    $sheet->setCellValue("C{$row}", (float) $rec->base_salary);
                }
                if ($rec->bonus !== null) {
                    $sheet->setCellValue("D{$row}", (float) $rec->bonus);
                }
                if ($rec->month_note !== null) {
                    $sheet->setCellValue("K{$row}", $rec->month_note);
                }
                if ($rec->absensi_note !== null) {
                    $sheet->setCellValue("O{$row}", $rec->absensi_note);
                }
                if ($rec->reference_base_salary !== null) {
                    $sheet->setCellValue("P{$row}", (float) $rec->reference_base_salary);
                    $sheet->setCellValue("Q{$row}", "=C{$row}-P{$row}");
                }
            }
            if ($row === 5 && (!$rec || $rec->absensi_note === null)) {
                $sheet->setCellValue("O5", 'Absensi');
                $sheet->getStyle("O5")->getFont()->setBold(true);
            }
            if ($row === 2) {
                $this->fillRange($sheet, 'P2', 'CCC1DA');
            }

            $sheet->setCellValue("J{$row}", "=((SUM(C{$row}:H{$row})-I{$row}))");
            $sheet->getStyle("J{$row}")->getFont()->setBold(true);
            if ($row <= 3) {
                $sheet->setCellValue("L{$row}", "=IF(COUNTA(C{$row}:I{$row})>0,J{$row}+{$staffConst},\"\")");
            }
        }

        // Main operational section: rows 6..64 (24 original + 35 empty rows)
        $greenRows = [1, 12];
        $peachRows = [2, 3, 4, 5, 15, 16, 19];

        for ($slot = 1; $slot <= $maxOpsSlot; $slot++) {
            $row = $slot + 1 + $maxStafSlot; // starts at row 6
            $absRow = $slot + 2;              // corresponds to Absensi row 3+
            $rec = $opsBySlot->get($slot);

            $sheet->setCellValue("A{$row}", $slot);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$row}:B{$row}")->getFont()->setBold(true);
            $sheet->setCellValue("B{$row}", "=Absensi!B{$absRow}");

            if ($rec) {
                if ($rec->base_salary !== null) {
                    $sheet->setCellValue("C{$row}", (float) $rec->base_salary);
                }
                if ($rec->bonus !== null) {
                    $sheet->setCellValue("D{$row}", (float) $rec->bonus);
                }
                if ($rec->month_note !== null) {
                    $sheet->setCellValue("K{$row}", $rec->month_note);
                }
                if ($rec->absensi_note !== null) {
                    $sheet->setCellValue("O{$row}", $rec->absensi_note);
                }
                if ($rec->reference_base_salary !== null) {
                    $sheet->setCellValue("P{$row}", (float) $rec->reference_base_salary);
                }
            }

            $sheet->setCellValue("E{$row}", "=Absensi!{$absFbCol}{$absRow}");
            $sheet->setCellValue("F{$row}", "=Absensi!{$absFcCol}{$absRow}");
            $sheet->setCellValue("G{$row}", "=Absensi!{$absFdCol}{$absRow}");
            $sheet->setCellValue("H{$row}", "=Absensi!{$absFeCol}{$absRow}");
            $sheet->setCellValue("I{$row}", "=Absensi!{$absFfCol}{$absRow}");
            $sheet->setCellValue("J{$row}", "=((SUM(C{$row}:H{$row})-I{$row}))");
            $sheet->getStyle("J{$row}")->getFont()->setBold(true);

            $sheet->setCellValue("L{$row}", "=IF(C{$row}<>\"\",C{$row}/{$calDays},\"\")");
            $sheet->setCellValue("M{$row}", "=IF(COUNTA(C{$row}:I{$row})>0,J{$row}/{$calDays},\"\")");
            $sheet->setCellValue("N{$row}", "=IF(COUNTA(C{$row}:I{$row})>0,(J{$row}+{$dailyConst})/{$calDays},\"\")");
            $sheet->setCellValue("Q{$row}", "=IF(AND(C{$row}<>\"\",P{$row}<>\"\"),C{$row}-P{$row},\"\")");
            $sheet->setCellValue("R{$row}", "=IF(C{$row}<>\"\",C{$row}/{$workDays},\"\")");
            $sheet->setCellValue("S{$row}", "=IF(COUNTA(C{$row}:I{$row})>0,J{$row}/{$workDays},\"\")");

            $bcpBg = in_array($slot, $greenRows, true) ? 'D7E4BD' : (in_array($slot, $peachRows, true) ? 'FCD5B6' : 'E6B9B8');
            $this->fillRange($sheet, "A{$row}:J{$row}", 'E6B9B8');
            $this->fillRange($sheet, "B{$row}:C{$row}", $bcpBg);
            $this->fillRange($sheet, "P{$row}", $bcpBg);
        }

        $firstOpsRow = 2 + $maxStafSlot; // 6
        $lastEmpRow = $maxStafSlot + 1 + $maxOpsSlot; // 64
        $r30 = $lastEmpRow + 1;
        $sheet->getRowDimension($r30)->setRowHeight(15.75);

        $sheet->setCellValue("C{$r30}", "=SUM(C2:C{$lastEmpRow})");
        $sheet->setCellValue("D{$r30}", "=SUM(D{$firstOpsRow}:D{$lastEmpRow})");
        $sheet->setCellValue("E{$r30}", "=SUM(E{$firstOpsRow}:E{$lastEmpRow})");
        $sheet->setCellValue("F{$r30}", "=SUM(F{$firstOpsRow}:F{$lastEmpRow})");
        $sheet->setCellValue("G{$r30}", "=SUM(G{$firstOpsRow}:G{$lastEmpRow})");
        $sheet->setCellValue("H{$r30}", "=SUM(H{$firstOpsRow}:H{$lastEmpRow})");
        $sheet->setCellValue("I{$r30}", "=SUM(I{$firstOpsRow}:I{$lastEmpRow})");
        $sheet->setCellValue("J{$r30}", "=SUM(J2:J{$lastEmpRow})");
        $sheet->setCellValue("L{$r30}", "=SUM(L{$firstOpsRow}:L{$lastEmpRow})");
        $sheet->setCellValue("P{$r30}", "=SUM(P2:P{$lastEmpRow})");
        $sheet->setCellValue("Q{$r30}", "=SUM(Q2:Q{$lastEmpRow})");

        $this->fillRange($sheet, "C{$r30}", 'CCC1DA');
        $this->fillRange($sheet, "P{$r30}:Q{$r30}", 'CCC1DA');
        $this->fillRange($sheet, "J{$r30}", 'B6DEE8');
        $sheet->getStyle("J{$r30}")->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle("I{$r30}")->getFont()->setBold(true)->getColor()->setRGB('FF0000');

        // Row 31 & 32: Target & Selisih + Borongan Trimming Section
        $r31 = $r30 + 1;
        $r32 = $r30 + 2;
        $r33 = $r30 + 3;
        $r34 = $r30 + 4;
        $r35 = $r30 + 5;
        $r36 = $r30 + 6;
        $r37 = $r30 + 7;
        $r38 = $r30 + 8;
        $r39 = $r30 + 9;
        $r40 = $r30 + 10;

        $sheet->setCellValue("I{$r31}", 'Target');
        $sheet->setCellValue("J{$r31}", (float) ($data['payroll_target_budget'] ?? 50000000));
        $this->fillRange($sheet, "I{$r31}:J{$r31}", '92D050');
        $sheet->getStyle("I{$r31}:J{$r31}")->getFont()->setBold(true);

        $sheet->setCellValue("A{$r32}", 'Borongan Trimming');
        $sheet->setCellValue("I{$r32}", 'Selisih');
        $sheet->setCellValue("J{$r32}", "=J{$r31}-J{$r30}");
        $this->fillRange($sheet, "I{$r32}:J{$r32}", 'FCD5B6');
        $sheet->getStyle("I{$r32}:J{$r32}")->getFont()->setBold(true);

        foreach (['A' => 'No', 'B' => 'Nama', 'C' => 'Hasil Kg', 'D' => 'Rupiah', 'E' => 'Pend', 'F' => 'Total'] as $colL => $lbl) {
            $sheet->setCellValue("{$colL}{$r33}", $lbl);
        }
        $sheet->getStyle("A{$r33}:F{$r33}")->getFont()->setBold(true);
        $sheet->getStyle("A{$r33}:F{$r33}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue("A{$r34}", 1)->setCellValue("B{$r34}", 'b Katri')->setCellValue("D{$r34}", "=Borongan!J{$boronganPaidRow}")->setCellValue("F{$r34}", "=D{$r34}");
        $sheet->setCellValue("A{$r35}", 2)->setCellValue("B{$r35}", 'b Har')->setCellValue("D{$r35}", "=Borongan!E{$boronganPaidRow}")->setCellValue("F{$r35}", "=D{$r35}");
        $sheet->setCellValue("A{$r36}", 3)->setCellValue("B{$r36}", 'Tika')->setCellValue("D{$r36}", "=Borongan!O{$boronganPaidRow}")->setCellValue("F{$r36}", "=D{$r36}");

        $sheet->setCellValue("D{$r37}", ' ');
        $sheet->mergeCells("D{$r37}:E{$r37}");
        $sheet->setCellValue("F{$r37}", "=SUM(F{$r34}:F{$r36})");
        $this->fillRange($sheet, "D{$r37}:F{$r37}", 'B6DEE8');
        $sheet->getStyle("D{$r37}:F{$r37}")->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue("E{$r38}", 'Target');
        $sheet->setCellValue("F{$r38}", (float) ($data['trimming_target_budget'] ?? 10000000));
        $this->fillRange($sheet, "E{$r38}:F{$r38}", '92D050');
        $sheet->getStyle("E{$r38}:F{$r38}")->getFont()->setBold(true);

        $sheet->setCellValue("E{$r39}", 'Selisih');
        $sheet->setCellValue("F{$r39}", "=F{$r38}-F{$r37}");
        $this->fillRange($sheet, "E{$r39}:F{$r39}", 'FCD5B6');
        $sheet->getStyle("E{$r39}:F{$r39}")->getFont()->setBold(true);

        // Overall Consolidated Summary H38:L40 (Bahnschrift 16pt)
        foreach ([$r38 => ['Total', "=J{$r30}+F{$r37}", 'FFFF00'], $r39 => ['Target', "=F{$r38}+J{$r31}", '92D050'], $r40 => ['Selisih', "=J{$r39}-J{$r38}", 'FCD5B6']] as $rNum => [$lbl, $formula, $bg]) {
            $sheet->getRowDimension($rNum)->setRowHeight(19.5);
            $sheet->setCellValue("H{$rNum}", $lbl)->mergeCells("H{$rNum}:I{$rNum}");
            $sheet->setCellValue("J{$rNum}", $formula)->mergeCells("J{$rNum}:K{$rNum}");
            $this->fillRange($sheet, "H{$rNum}:K{$rNum}", $bg);
            $sheet->getStyle("H{$rNum}:K{$rNum}")->getFont()->setName('Bahnschrift Light SemiCondensed')->setSize(16)->setBold(true);
            $sheet->getStyle("H{$rNum}:K{$rNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet->setCellValue("L{$r38}", "=J{$r38}");

        $sheet->getStyle("A1:S{$lastEmpRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("C{$r30}:Q{$r30}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("I{$r31}:J{$r32}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("A{$r33}:F{$r36}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("D{$r37}:F{$r37}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("E{$r38}:F{$r39}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("H{$r38}:K{$r40}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("C2:S{$r40}")->getNumberFormat()->setFormatCode('#,##0');
    }

    private function buildThrSheet(Worksheet $sheet, array $data): void
    {
        $sheet->freezePane('B2');
        $headers = ['A' => 'N0', 'B' => 'Nama', 'C' => 'Salary', 'D' => 'Month', 'E' => 'THR'];
        foreach ($headers as $col => $title) {
            $sheet->setCellValue("{$col}1", $title);
        }
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        $sheet->getStyle('A1:E1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getColumnDimension('B')->setWidth(11.43);
        $sheet->getColumnDimension('C')->setWidth(11.43);
        $sheet->getColumnDimension('E')->setWidth(14.0);

        $thrBySlot = $data['records']->keyBy('row_order');
        // THR header row 1 -> slots 1..35 occupy rows 2..36 (Total = row 37)
        $maxThrSlot = max(35, (int) ($thrBySlot->keys()->max() ?? 0));

        for ($slot = 1; $slot <= $maxThrSlot; $slot++) {
            $row = $slot + 1;
            $rec = $thrBySlot->get($slot);

            $sheet->setCellValue("A{$row}", $slot);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($slot >= 4) {
                $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            }
            $sheet->setCellValue("B{$row}", $rec?->employee?->name ?? '');

            if ($rec) {
                if ($rec->base_salary !== null) {
                    $sheet->setCellValue("C{$row}", (float) $rec->base_salary);
                }
                if ($rec->month_note !== null) {
                    $sheet->setCellValue("D{$row}", $rec->month_note);
                } elseif ($rec->service_months !== null) {
                    $sheet->setCellValue("D{$row}", (int) $rec->service_months);
                }
                if ($rec->thr_amount !== null) {
                    $sheet->setCellValue("E{$row}", (float) $rec->thr_amount);
                }
            }
        }

        $lastEmpRow = $maxThrSlot + 1;
        $totRow = $lastEmpRow + 1;
        $sheet->getRowDimension($totRow)->setRowHeight(15.75);
        $sheet->setCellValue("E{$totRow}", "=SUM(E2:E{$lastEmpRow})");
        $sheet->getStyle("E{$totRow}")->getFont()->setBold(true)->setSize(12);

        $sheet->getStyle("A1:E{$lastEmpRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("E{$totRow}")->applyFromArray(self::THIN_BORDER);
        $sheet->getStyle("C2:E{$totRow}")->getNumberFormat()->setFormatCode('#,##0');
    }

    private function fillRange(Worksheet $sheet, string $range, string $rgb): void
    {
        $sheet->getStyle($range)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB($rgb);
    }
}
