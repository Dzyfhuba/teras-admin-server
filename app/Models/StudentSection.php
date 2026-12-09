<?php

namespace App\Models;

use Database\Factories\StudentSectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentSection extends Model
{
    public const STATUSES = ['aktif', 'lulus', 'tinggal kelas', 'mutasi keluar', 'mutasi masuk', 'drop out', 'naik kelas'];

    /** @use HasFactory<StudentSectionFactory> */
    use HasFactory;

    protected $fillable = [
        'student_id',
        'section_id',
        'status',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** @param array{student_id: int|string, section_id: int|string, status: string} $data */
    public static function saveEnrollment(array $data, ?self $enrollment = null): self
    {
        return DB::transaction(function () use ($data, $enrollment): self {
            $studentIds = array_unique(array_filter([$data['student_id'], $enrollment?->student_id]));
            $students = Student::query()->whereIn('id', $studentIds)->orderBy('id')->lockForUpdate()->get();

            if ($students->count() !== count($studentIds)) {
                throw ValidationException::withMessages(['student_id' => ['Siswa tidak ditemukan atau sudah dihapus.']]);
            }

            $section = Section::query()->whereHas('academicYear')->find($data['section_id']);

            if ($section === null) {
                throw ValidationException::withMessages(['section_id' => ['Rombel atau tahun ajaran tidak tersedia.']]);
            }

            $otherRows = self::query()->where('student_id', $data['student_id'])
                ->when($enrollment !== null, fn ($query) => $query->whereKeyNot($enrollment->id))
                ->with('section')->lockForUpdate()->get();

            if ($otherRows->contains('section_id', $section->id)) {
                throw ValidationException::withMessages(['section_id' => ['Siswa sudah terdaftar pada rombel ini.']]);
            }

            if ($data['status'] === 'aktif' && $otherRows->contains(fn (self $row): bool => $row->status === 'aktif'
                && (int) $row->section?->academic_year_id === (int) $section->academic_year_id)) {
                throw ValidationException::withMessages(['status' => ['Siswa sudah memiliki rombel aktif pada tahun ajaran yang sama.']]);
            }

            if ($enrollment === null) {
                $enrollment = self::query()->create($data);
            } else {
                $enrollment->update($data);
            }

            return $enrollment->refresh()->load('student', 'section.academicYear');
        });
    }

    public static function removeEnrollment(self $enrollment): void
    {
        DB::transaction(function () use ($enrollment): void {
            Student::withTrashed()->whereKey($enrollment->student_id)->lockForUpdate()->firstOrFail();
            $enrollment->delete();
        });
    }
}
