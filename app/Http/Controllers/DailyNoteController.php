<?php

namespace App\Http\Controllers;

use App\Models\DailyNote;
use App\Models\Section;
use App\Models\StudentSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DailyNoteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'student_id' => ['nullable', 'integer', 'min:1'],
            'section_id' => ['nullable', 'integer', 'min:1'],
            'employee_id' => ['nullable', 'integer', 'min:1'],
            'academic_year_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = DailyNote::query()->with('student', 'section', 'employee', 'academicYear');

        foreach ($filters as $field => $value) {
            if ($value !== null) {
                if ($field === 'date') {
                    $query->whereDate($field, $value);
                } else {
                    $query->where($field, $value);
                }
            }
        }

        return $this->paginatedResponse(
            $query->orderByDesc('date')->orderByDesc('id')->paginate(max(1, min(100, $request->integer('per_page', 15)))),
            message: 'Catatan harian berhasil diambil',
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateNote($request);
        $employee = $request->user()->employee;

        if ($employee === null) {
            throw ValidationException::withMessages([
                'employee_id' => ['Akun harus terhubung dengan data pegawai sebelum membuat catatan harian.'],
            ]);
        }

        $data['employee_id'] = $employee->id;
        $note = DailyNote::query()->create($data);

        return $this->successResponse($note->load('student', 'section', 'employee', 'academicYear'), 'Catatan harian berhasil disimpan', 201);
    }

    public function show(DailyNote $dailyNote): JsonResponse
    {
        return $this->successResponse($dailyNote->load('student', 'section', 'employee', 'academicYear'), 'Detail catatan harian berhasil diambil');
    }

    public function update(Request $request, DailyNote $dailyNote): JsonResponse
    {
        $dailyNote->update($this->validateNote($request, $dailyNote));

        return $this->successResponse($dailyNote->refresh()->load('student', 'section', 'employee', 'academicYear'), 'Catatan harian berhasil diperbarui');
    }

    public function destroy(DailyNote $dailyNote): JsonResponse
    {
        $dailyNote->delete();

        return $this->successResponse(message: 'Catatan harian berhasil dihapus');
    }

    /** @return array<string, mixed> */
    private function validateNote(Request $request, ?DailyNote $note = null): array
    {
        $data = $request->validate([
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->whereNull('deleted_at')],
            'employee_id' => ['prohibited'],
            'date' => [$note === null ? 'required' : 'sometimes', 'required', 'date_format:Y-m-d'],
            'title' => ['nullable', 'string', 'max:255'],
            'content' => [$note === null ? 'required' : 'sometimes', 'required', 'string'],
            'category' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
        ]);
        $effective = array_replace($note?->only(['student_id', 'section_id', 'academic_year_id']) ?? [], $data);
        $studentId = $effective['student_id'] ?? null;
        $sectionId = $effective['section_id'] ?? null;

        if ($studentId === null && $sectionId === null) {
            throw ValidationException::withMessages(['student_id' => ['Pilih siswa atau rombel untuk catatan harian.']]);
        }

        if ($sectionId !== null) {
            $section = Section::query()->whereHas('academicYear')->find($sectionId);

            if ($section === null) {
                throw ValidationException::withMessages(['section_id' => ['Rombel atau tahun ajaran tidak tersedia.']]);
            }

            $yearId = $effective['academic_year_id'] ?? $section->academic_year_id;

            if ((int) $yearId !== (int) $section->academic_year_id) {
                throw ValidationException::withMessages(['academic_year_id' => ['Tahun ajaran harus sesuai dengan rombel yang dipilih.']]);
            }

            if ($studentId !== null && ! StudentSection::query()->where('student_id', $studentId)->where('section_id', $sectionId)->exists()) {
                throw ValidationException::withMessages(['student_id' => ['Siswa harus terdaftar pada rombel yang dipilih.']]);
            }

            $data['academic_year_id'] = $yearId;
        }

        return $data;
    }
}
