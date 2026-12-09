<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\StudentSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SectionController extends Controller
{
    /**
     * Menampilkan daftar rombel.
     */
    public function index(Request $request)
    {
        $query = Section::with(['academicYear', 'waliKelas']);

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->filled('grade')) {
            $query->where('grade', $request->grade);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $sections = $query
            ->orderBy('grade')
            ->orderBy('name')
            ->paginate(max(1, min(100, $request->integer('per_page', 15))));

        return response()->json([
            'message' => 'Data rombel berhasil diambil',
            'data' => $sections->items(),
            'meta' => [
                'current_page' => $sections->currentPage(),
                'last_page' => $sections->lastPage(),
                'per_page' => $sections->perPage(),
                'total' => $sections->total(),
            ],
        ]);
    }

    /**
     * Menambahkan rombel baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'academic_year_id' => [
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->whereNull('deleted_at'),
            ],
            'grade' => ['required', 'integer', 'between:1,6'],
            'name' => ['required', 'string', 'max:255'],
            'wali_kelas_id' => [
                'nullable',
                'integer',
                Rule::exists('employees', 'id')->whereNull('deleted_at'),
            ],
        ]);

        $exists = Section::where('academic_year_id', $validated['academic_year_id'])
            ->where('grade', $validated['grade'])
            ->where('name', $validated['name'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Rombel pada tahun ajaran dan tingkat kelas tersebut sudah ada.',
            ], 422);
        }

        $section = Section::create($validated);
        $section->load(['academicYear', 'waliKelas']);

        return response()->json([
            'message' => 'Rombel berhasil ditambahkan',
            'data' => $section,
        ], 201);
    }

    /**
     * Menampilkan detail rombel.
     */
    public function show(string $id)
    {
        $section = Section::with(['academicYear', 'waliKelas'])
            ->find($id);

        if (! $section) {
            return response()->json([
                'message' => 'Rombel tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'message' => 'Detail rombel berhasil diambil',
            'data' => $section,
        ]);
    }

    /**
     * Mengubah data rombel.
     */
    public function update(Request $request, string $id)
    {
        $section = Section::find($id);

        if (! $section) {
            return response()->json([
                'message' => 'Rombel tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'academic_year_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->whereNull('deleted_at'),
            ],
            'grade' => ['sometimes', 'required', 'integer', 'between:1,6'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'wali_kelas_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('employees', 'id')->whereNull('deleted_at'),
            ],
        ]);

        $academicYearId = $validated['academic_year_id']
            ?? $section->academic_year_id;

        $grade = $validated['grade'] ?? $section->grade;
        $name = $validated['name'] ?? $section->name;

        $exists = Section::where('academic_year_id', $academicYearId)
            ->where('grade', $grade)
            ->where('name', $name)
            ->where('id', '!=', $section->id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Rombel pada tahun ajaran dan tingkat kelas tersebut sudah ada.',
            ], 422);
        }

        $section->update($validated);
        $section->load(['academicYear', 'waliKelas']);

        return response()->json([
            'message' => 'Rombel berhasil diperbarui',
            'data' => $section,
        ]);
    }

    /**
     * Menghapus rombel.
     */
    public function destroy(string $id)
    {
        $section = Section::find($id);

        if (! $section) {
            return response()->json([
                'message' => 'Rombel tidak ditemukan',
            ], 404);
        }

        $section->delete();

        return response()->json([
            'message' => 'Rombel berhasil dihapus',
        ]);
    }

    /**
     * TASK-08: Menampilkan siswa dalam rombel.
     */
    public function students(Request $request, Section $section): JsonResponse
    {
        $query = $section->students();

        if ($request->filled('status')) {
            $query->wherePivot('status', $request->string('status')->toString());
        }

        return $this->paginatedResponse($query->orderBy('students.id')
            ->paginate(max(1, min(100, $request->integer('per_page', 15)))));
    }

    /**
     * TASK-08: Menambahkan siswa ke rombel.
     */
    public function attachStudents(Request $request, Section $section): JsonResponse
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'status' => ['sometimes', Rule::in(StudentSection::STATUSES)],
        ]);

        $rows = DB::transaction(function () use ($data, $section): array {
            $studentIds = $data['student_ids'];
            sort($studentIds);
            $rows = [];

            foreach ($studentIds as $studentId) {
                $rows[] = StudentSection::saveEnrollment([
                    'student_id' => $studentId,
                    'section_id' => $section->id,
                    'status' => $data['status'] ?? 'aktif',
                ]);
            }

            return $rows;
        });

        return $this->successResponse($rows, 'Anggota rombel berhasil ditambahkan', 201);
    }

    /**
     * TASK-08: Mengeluarkan siswa dari rombel.
     */
    public function detachStudent(Section $section, string $student): JsonResponse
    {
        $row = $section->studentSections()->where('student_id', $student)->firstOrFail();
        StudentSection::removeEnrollment($row);

        return $this->successResponse(null, 'Anggota rombel berhasil dihapus');
    }
}
