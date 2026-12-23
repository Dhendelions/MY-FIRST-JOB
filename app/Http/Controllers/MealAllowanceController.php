<?php

namespace App\Http\Controllers;

use App\Models\MonthlyWorkspace;
use App\Models\MealAllowanceEntry;
use App\Models\OperationalYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MealAllowanceController extends Controller
{
    public function workspace(Request $request, int $year, int $month): View
    {
        [$opYear, $monthlyWorkspace] = $this->resolveWorkspace($year, $month);

        return view('meal-allowance.workspace', [
            'opYear' => $opYear,
            'monthlyWorkspace' => $monthlyWorkspace,
        ]);
    }

    public function exportXlsx(Request $request, int $year, int $month): BinaryFileResponse
    {
        [$opYear, $monthlyWorkspace] = $this->resolveWorkspace($year, $month);
        $entries = MealAllowanceEntry::where('monthly_workspace_id', $monthlyWorkspace->id)
            ->orderBy('row_number')
            ->get()
            ->keyBy('row_number');

        $workbook = new Spreadsheet();
        $sheet = $workbook->getActiveSheet();
        $sheet->setTitle('Uang Makan');
        $headers = ['TANGGAL', 'NAMA BARANG', 'JUMLAH/KG', 'HARGA'];
        foreach (range('A', 'D') as $index => $letter) {
            if (isset($headers[$index])) {
                $sheet->setCellValue($letter . '1', $headers[$index]);
            }
            $sheet->getColumnDimension($letter)->setWidth([22, 32, 18, 22][$index]);
        }

        for ($rowNumber = 1; $rowNumber <= 10; $rowNumber++) {
            $sheetRow = $rowNumber + 1;
            $entry = $entries->get($rowNumber);
            if ($entry?->purchase_date !== null && $entry->purchase_date !== '') {
                $sheet->setCellValueExplicit('A' . $sheetRow, $entry->purchase_date, DataType::TYPE_STRING);
            }
            $sheet->setCellValue('B' . $sheetRow, $entry?->item_name);
            if ($entry?->quantity_kg !== null) {
                $sheet->setCellValueExplicit('C' . $sheetRow, (string) $entry->quantity_kg, DataType::TYPE_STRING);
            }
            if ($entry?->price !== null) {
                $sheet->setCellValue('D' . $sheetRow, (float) $entry->price);
                $sheet->getStyle('D' . $sheetRow)->getNumberFormat()->setFormatCode('"Rp" #,##0.00');
            }
            if ($rowNumber % 2 === 0) {
                $sheet->getStyle('A' . $sheetRow . ':D' . $sheetRow)->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F4F7FA');
            }
        }

        $sheet->setCellValue('C12', 'TOTAL');
        $sheet->setCellValue('D12', (float) $entries->sum(fn (MealAllowanceEntry $entry) => (float) ($entry->price ?? 0)));
        $sheet->getStyle('D12')->getNumberFormat()->setFormatCode('"Rp" #,##0.00');
        $sheet->getStyle('C12:D12')->getFont()->setBold(true);
        $sheet->getStyle('C12:D12')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('386E87');
        $sheet->getStyle('C12:D12')->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('C12')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('D2:D12')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A1:D12')->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
            ->getColor()->setRGB('B7C8D6');
        $sheet->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('28506A');
        $sheet->getStyle('A1:D1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->freezePane('B2');

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $tmpPath = $tmpDir . '/meal_allowance_' . $monthlyWorkspace->id . '_' . uniqid() . '.xlsx';
        (new Xlsx($workbook))->save($tmpPath);
        $workbook->disconnectWorksheets();

        return response()->download(
            $tmpPath,
            sprintf('Uang_Makan_%s_%s.xlsx', $monthlyWorkspace->name, $opYear->year),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    private function resolveWorkspace(int $year, int $month): array
    {
        $opYear = OperationalYear::where('year', $year)->firstOrFail();
        $user = Auth::user();
        abort_if(
            $user?->isAdmin() && ($opYear->isArchived() || !$opYear->isUnlockedForUser($user->id)),
            403,
            'Workspace tahun ini belum dibuka atau telah diarsipkan.'
        );

        $monthlyWorkspace = MonthlyWorkspace::with(['year', 'group'])
            ->where('year_id', $opYear->id)
            ->where('month', $month)
            ->firstOrFail();

        return [$opYear, $monthlyWorkspace];
    }
}
