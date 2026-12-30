<?php

namespace App\Http\Controllers;

use App\Models\MonthlyWorkspace;
use App\Models\MealAllowanceEntry;
use App\Models\MealAllowanceTable;
use App\Models\OperationalYear;
use App\Services\MealAllowancePersistenceService;
use Illuminate\Http\JsonResponse;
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

    /**
     * Dedicated lightweight JSON endpoint for fast cell batch saves.
     * Bypasses Livewire component snapshot serialization/checksum overhead.
     */
    public function saveCells(Request $request, MealAllowancePersistenceService $persistence): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user, 401, 'Silakan login terlebih dahulu.');

        $validated = $request->validate([
            'monthly_workspace_id' => ['required', 'integer', 'min:1'],
            'changes' => ['required', 'array', 'max:250'],
            'changes.*.index' => ['required', 'integer', 'min:0'],
            'changes.*.field' => ['required', 'string', 'in:purchase_date,item_name,quantity_kg,price'],
            'changes.*.value' => ['present', 'nullable', 'string'],
            'changes.*.table_id' => ['required', 'integer', 'min:1'],
            'changes.*.expected_version' => ['nullable', 'integer', 'min:0'],
        ]);

        // Laravel's ConvertEmptyStringsToNull converts "" to null; normalize back to ""
        // so clearing/deleting any cell works cleanly through the JSON endpoint.
        $changes = array_map(static function (array $change): array {
            $change['value'] = (string) ($change['value'] ?? '');

            return $change;
        }, $validated['changes']);

        $workspace = $persistence->authorizeWorkspace((int) $validated['monthly_workspace_id'], $user);
        $result = $persistence->saveCells($workspace, $user, $changes);

        if ($result['status'] === 'locked') {
            return response()->json($result, 423);
        }
        if ($result['status'] === 'invalid') {
            return response()->json($result, 422);
        }
        if ($result['status'] === 'conflict') {
            return response()->json($result + [
                'message' => 'Konflik edit: sel ini baru saja diperbarui pengguna lain.',
            ], 409);
        }

        return response()->json($result);
    }

    public function exportXlsx(Request $request, int $year, int $month): BinaryFileResponse
    {
        [$opYear, $monthlyWorkspace] = $this->resolveWorkspace($year, $month);
        $tables = $monthlyWorkspace->mealAllowanceTables()->with('entries')->get();
        if ($tables->isEmpty()) {
            $tables = collect([MealAllowanceTable::create([
                'monthly_workspace_id' => $monthlyWorkspace->id,
                'position' => 1,
            ])]);
        }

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

        $startRow = 1;
        foreach ($tables as $tableIndex => $table) {
            $entries = $table->entries->keyBy('row_number');
            foreach ($headers as $index => $header) {
                $sheet->setCellValue(chr(65 + $index) . $startRow, $header);
            }

            for ($rowNumber = 1; $rowNumber <= $table->row_count; $rowNumber++) {
                $sheetRow = $startRow + $rowNumber;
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

            $totalRow = $startRow + $table->row_count + 1;
            $sheet->setCellValue('C' . $totalRow, 'TOTAL');
            $sheet->setCellValue('D' . $totalRow, (float) $entries->sum(fn (MealAllowanceEntry $entry) => (float) ($entry->price ?? 0)));
            $sheet->getStyle('D' . $totalRow)->getNumberFormat()->setFormatCode('"Rp" #,##0.00');
            $sheet->getStyle('C' . $totalRow . ':D' . $totalRow)->getFont()->setBold(true);
            $sheet->getStyle('C' . $totalRow . ':D' . $totalRow)->getFill()->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB($tableIndex % 2 === 0 ? '386E87' : '173B63');
            $sheet->getStyle('C' . $totalRow . ':D' . $totalRow)->getFont()->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('C' . $totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('D' . ($startRow + 1) . ':D' . $totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('A' . $startRow . ':D' . $totalRow)->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                ->getColor()->setRGB($tableIndex % 2 === 0 ? 'B7C8D6' : '9FB4CA');
            $sheet->getStyle('A' . $startRow . ':D' . $startRow)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($tableIndex % 2 === 0 ? '28506A' : '173B63');
            $sheet->getStyle('A' . $startRow . ':D' . $startRow)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $startRow += $table->row_count + 3;
        }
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
