<?php

namespace App\Http\Controllers;

use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;

class StudentsController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(['message' => 'Success', 'data' => []]);
    }

    public function store(Request $request)
    {
        return response()->json(['message' => 'Success', 'data' => null], 201);
    }

    public function show(string $id)
    {
        return response()->json(['message' => 'Success', 'data' => null]);
    }

    public function update(Request $request, string $id)
    {
        return response()->json(['message' => 'Success', 'data' => null]);
    }

    public function destroy(string $id)
    {
        return response()->json(['message' => 'Success', 'data' => null]);
    }

    // Validasi bahwa upload wajib berupa file XLSX dan ukurannya tidak lebih dari 10 MB.
    public function import(Request $request)
    {
        // Import harus terhubung ke tepat satu tahun ajaran aktif.
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:10240'],
        ]);

        // baca nama sheet dari file
        $activeYears = AcademicYear::query()
            ->where('is_active', true)
            ->limit(2)
            ->get();

        if ($activeYears->count() !== 1) {
            throw ValidationException::withMessages([
                'academic_year' => [
                    'Import memerlukan tepat satu tahun ajaran aktif.',
                ],
            ]);
        }

        $file = $validated['file'];

        try {
            $sheetNames = IOFactory::createReader('Xlsx')->listWorksheetNames($file->getPathname());
        } catch (SpreadsheetReaderException) {
            throw ValidationException::withMessages([
                'file' => ['File Excel tidak dapat dibaca. Pastikan file XLSX valid.'],
            ]);
        }

        // Memeriksa nama sheet yang tidak dikenal
        $unknownSheets = array_values(array_diff($sheetNames, StudentsImport::sheetNames()));

        if ($unknownSheets !== []) {
            throw ValidationException::withMessages([
                'file' => [
                    'Nama sheet tidak dikenali: '.implode(', ', $unknownSheets).'.',
                ],
            ]);
        }

        $import = new StudentsImport($activeYears->sole());

        // menjalankan proses import
        try {
            Excel::import($import, $file);
        } catch (SpreadsheetReaderException) {
            throw ValidationException::withMessages([
                'file' => ['File Excel tidak dapat dibaca. Pastikan file XLSX valid.'],
            ]);
        }

        // Mengembalikan ringkasan hasil import
        return response()->json([
            'message' => 'Import siswa selesai.',
            'data' => $import->summary(),
        ]);
    }

    public function sections(string $student)
    {
        return response()->json(['message' => 'Success', 'data' => []]);
    }

    public function attachSection(Request $request, string $student)
    {
        return response()->json(['message' => 'Success', 'data' => null], 201);
    }
}
