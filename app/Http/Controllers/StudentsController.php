<?php

namespace App\Http\Controllers;

use App\Imports\StudentsImport;
use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\StudentSection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;

class StudentsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'jenis_kelamin' => [
                'nullable',
                'string',
                Rule::in(['Laki-laki', 'Perempuan', 'Transgender']),
            ],
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
            'section_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:255'],
            'sort' => [
                'sometimes',
                'string',
                Rule::in([
                    'id',
                    'nama_lengkap',
                    'nis',
                    'nisn',
                    'jenis_kelamin',
                    'asal_sekolah',
                    'tanggal_lahir',
                    'created_at',
                ]),
            ],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $query = Student::query();
        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $studentQuery) use ($search): void {
                $studentQuery
                    ->where('nama_lengkap', 'like', '%'.$search.'%')
                    ->orWhere('nis', 'like', '%'.$search.'%')
                    ->orWhere('nisn', 'like', '%'.$search.'%');
            });
        }
        if (isset($filters['jenis_kelamin'])) {
            $query->where('jenis_kelamin', $filters['jenis_kelamin']);
        }
        if (isset($filters['asal_sekolah'])) {
            $query->where('asal_sekolah', $filters['asal_sekolah']);
        }
        if (isset($filters['section_id']) || isset($filters['status'])) {
            $query->whereHas(
                'studentSections',
                function (Builder $sectionQuery) use ($filters): void {
                    if (isset($filters['section_id'])) {
                        $sectionQuery->where('section_id', $filters['section_id']);
                    }
                    if (isset($filters['status'])) {
                        $sectionQuery->where('status', $filters['status']);
                    }
                },
            );
        }

        $sort = $filters['sort'] ?? 'nama_lengkap';
        $direction = $filters['direction'] ?? 'asc';
        $query->orderBy($sort, $direction);
        if ($sort !== 'id') {
            $query->orderBy('id', $direction);
        }
        $students = $query->paginate($filters['per_page'] ?? 15);

        return $this->paginatedResponse(
            $students,
            null,
            'Data siswa berhasil diambil',
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateStudent($request);
        $student = Student::query()->create($data);

        return $this->successResponse(
            $student,
            'data siswa berhasil di save',
            201,
        );
    }

    public function show(string $id): JsonResponse
    {
        $student = Student::query()->findOrFail($id);

        return $this->successResponse(
            $student,
            'berhasil mengambil detail siswa',
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $student = Student::query()->findOrFail($id);
        $data = $this->validateStudent($request, $student);
        $student->update($data);

        return $this->successResponse(
            $student->refresh(),
            'data siswa berhasil di update',
        );
    }

    public function destroy(string $id): JsonResponse
    {
        $student = Student::query()->findOrFail($id);
        $student->delete();

        return $this->successResponse(
            null,
            'data siswa berhasil dihapus',
        );
    }

    // Validasi bahwa upload wajib berupa file XLSX dan ukurannya tidak lebih dari 10 MB.
    public function import(Request $request): JsonResponse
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
            $sheetInfo = IOFactory::createReader('Xlsx')->listWorksheetInfo($file->getPathname());
            $sheetNames = array_column($sheetInfo, 'worksheetName');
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

        $dataSheets = array_values(array_map(
            fn (array $sheet): string => $sheet['worksheetName'],
            array_filter($sheetInfo, fn (array $sheet): bool => $sheet['totalRows'] > 1),
        ));
        $import = new StudentsImport($activeYears->sole(), $dataSheets);

        // menjalankan proses import
        try {
            if ($dataSheets !== []) {
                Excel::import($import, $file);
            }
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

    public function sections(Request $request, Student $student): JsonResponse
    {
        return $this->paginatedResponse($student->studentSections()->with('section.academicYear')
            ->orderBy('id')->paginate(max(1, min(100, $request->integer('per_page', 15)))));
    }

    public function attachSection(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'integer', 'exists:sections,id'],
            'status' => ['sometimes', 'required', Rule::in(StudentSection::STATUSES)],
        ]);
        $data['student_id'] = $student->id;
        $data['status'] ??= 'aktif';

        return $this->successResponse(StudentSection::saveEnrollment($data), 'Penempatan siswa berhasil disimpan', 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateStudent(
        Request $request,
        ?Student $student = null,
    ): array {
        return $request->validate([
            'nama_lengkap' => [
                $student === null ? 'required' : 'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'nis' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('students', 'nis')->ignore($student?->id),
            ],
            'nisn' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('students', 'nisn')->ignore($student?->id),
            ],
            'asal_sekolah' => ['nullable', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:255'],
            'jenis_kelamin' => [
                'nullable',
                'string',
                Rule::in(['Laki-laki', 'Perempuan', 'Transgender']),
            ],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d'],
            'kk' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:255'],

            'ayah_nama' => ['nullable', 'string', 'max:255'],
            'ayah_nik' => ['nullable', 'string', 'max:255'],
            'ayah_pendidikan' => ['nullable', 'string', 'max:255'],
            'ayah_pekerjaan' => ['nullable', 'string', 'max:255'],
            'ayah_tempat_lahir' => ['nullable', 'string', 'max:255'],
            'ayah_tanggal_lahir' => ['nullable', 'date_format:Y-m-d'],
            'ayah_penghasilan' => ['nullable', 'string', 'max:255'],
            'ayah_telepon' => ['nullable', 'string', 'max:255'],

            'ibu_nama' => ['nullable', 'string', 'max:255'],
            'ibu_nik' => ['nullable', 'string', 'max:255'],
            'ibu_pendidikan' => ['nullable', 'string', 'max:255'],
            'ibu_pekerjaan' => ['nullable', 'string', 'max:255'],
            'ibu_tempat_lahir' => ['nullable', 'string', 'max:255'],
            'ibu_tanggal_lahir' => ['nullable', 'date_format:Y-m-d'],
            'ibu_penghasilan' => ['nullable', 'string', 'max:255'],
            'ibu_telepon' => ['nullable', 'string', 'max:255'],

            'wali_nama' => ['nullable', 'string', 'max:255'],
            'wali_nik' => ['nullable', 'string', 'max:255'],
            'wali_pendidikan' => ['nullable', 'string', 'max:255'],
            'wali_pekerjaan' => ['nullable', 'string', 'max:255'],
            'wali_tempat_lahir' => ['nullable', 'string', 'max:255'],
            'wali_tanggal_lahir' => ['nullable', 'date_format:Y-m-d'],
            'wali_penghasilan' => ['nullable', 'string', 'max:255'],
            'wali_telepon' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nis.unique' => 'NIS sudah digunakan oleh siswa lain.',
            'nisn.unique' => 'NISN sudah digunakan oleh siswa lain.',
            'jenis_kelamin.in' => 'Jenis kelamin harus Laki-laki, Perempuan, atau Transgender.',
            '*.date_format' => 'Tanggal harus menggunakan format YYYY-MM-DD.',
        ]);
    }
}
