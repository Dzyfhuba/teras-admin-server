<?php

namespace App\Http\Controllers;

use App\Models\StudentSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentSectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = StudentSection::query()->with('student', 'section.academicYear');

        foreach (['student_id', 'section_id', 'status'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        if ($request->filled('academic_year_id')) {
            $query->whereHas('section', fn ($query) => $query->where('academic_year_id', $request->integer('academic_year_id')));
        }

        return $this->paginatedResponse($query->orderBy('id')
            ->paginate(max(1, min(100, $request->integer('per_page', 15)))));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateEnrollment($request);
        $data['status'] ??= 'aktif';

        return $this->successResponse(StudentSection::saveEnrollment($data), 'Penempatan siswa berhasil disimpan', 201);
    }

    public function show(StudentSection $studentSection): JsonResponse
    {
        return $this->successResponse($studentSection->load('student', 'section.academicYear'));
    }

    public function update(Request $request, StudentSection $studentSection): JsonResponse
    {
        $data = array_replace($studentSection->only(['student_id', 'section_id', 'status']), $this->validateEnrollment($request, true));

        return $this->successResponse(StudentSection::saveEnrollment($data, $studentSection), 'Penempatan siswa berhasil diperbarui');
    }

    public function destroy(StudentSection $studentSection): JsonResponse
    {
        StudentSection::removeEnrollment($studentSection);

        return $this->successResponse(null, 'Penempatan siswa berhasil dihapus');
    }

    public function updateStatus(Request $request, StudentSection $studentSection): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(StudentSection::STATUSES)]]);
        $data = array_replace($studentSection->only(['student_id', 'section_id', 'status']), $data);

        return $this->successResponse(StudentSection::saveEnrollment($data, $studentSection), 'Status siswa berhasil diperbarui');
    }

    /** @return array<string, mixed> */
    private function validateEnrollment(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'student_id' => [$updating ? 'sometimes' : 'required', 'required', 'integer', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'section_id' => [$updating ? 'sometimes' : 'required', 'required', 'integer', 'exists:sections,id'],
            'status' => ['sometimes', 'required', Rule::in(StudentSection::STATUSES)],
        ]);
    }
}
