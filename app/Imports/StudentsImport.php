<?php

namespace App\Imports;

use App\Models\AcademicYear;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StudentsImport implements Import, SkipsUnknownSheets, WithMultipleSheets
{
    /**
     * @var array<string, StudentSheetImport>
     */
    private array $sheetImports = [];

    /** @param list<string>|null $selectedSheets */
    public function __construct(private readonly AcademicYear $academicYear, private readonly ?array $selectedSheets = null) {}

    /**
     * @return list<string>
     */

    // Daftar nama sheet yang dikenali
    public static function sheetNames(): array
    {
        return [
            '1 Al Fajr',
            '1 Al Qomar',
            '1 Ad Dhuha',
            '2 Al Bayyinah',
            '2 An Nur',
            '2 Al Kautsar',
            '2 Al Lail',
            '3 An Naml',
            '3 An Nahl',
            '3 Al Ashr',
            '3 Al Fill',
            '3 Al Ankabut',
            '4 Al Qolam',
            '4 Al Buruj',
            '4 Al Anfal',
            '4 Al Mulk',
            '5 Al Hijr',
            '5 As Syams',
            '5 Al Ahqaf',
            '5 At Thur',
            '6 Ar Rahman',
            '6 Al Insan',
            '6 As Saff',
        ];
    }

    /**
     * @return array<string, StudentSheetImport>
     */

    // Membuat importer untuk tiap sheet
    public function sheets(): array
    {
        foreach (self::sheetNames() as $sheetName) {
            if ($this->selectedSheets !== null && ! in_array($sheetName, $this->selectedSheets, true)) {
                continue;
            }

            preg_match('/^([1-6])\s+(.+)$/', $sheetName, $matches);

            $this->sheetImports[$sheetName] = new StudentSheetImport(
                $sheetName,
                (int) $matches[1],
                $matches[2],
                $this->academicYear,
            );
        }

        return $this->sheetImports;
    }

    public function onUnknownSheet(string|int $sheetName): void {}

    /**
     * @return array{
     *     imported: int,
     *     skipped: int,
     *     failed: int,
     *     errors: list<array{sheet: string, row: int, reason: string}>
     * }
     */

    // Menggabungkan ringkasan hasil semua sheet
    public function summary(): array
    {
        $summary = [
            'imported' => 0,
            'skipped' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        foreach ($this->sheetImports as $sheetImport) {
            $sheetSummary = $sheetImport->summary();
            $summary['imported'] += $sheetSummary['imported'];
            $summary['skipped'] += $sheetSummary['skipped'];
            $summary['failed'] += $sheetSummary['failed'];
            array_push($summary['errors'], ...$sheetSummary['errors']);
        }

        return $summary;
    }
}
