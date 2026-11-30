<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use App\Models\PromotionItem;
use App\Models\Section;
use App\Models\StudentSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PromotionController extends Controller
{
    private const ACTION_PROMOTE = 'naik';

    private const ACTION_REPEAT = 'tinggal kelas';

    private const ACTION_GRADUATE = 'lulus';

    private const ACTION_TRANSFER_OUT = 'mutasi keluar';

    private const ACTIONS = [
        self::ACTION_PROMOTE,
        self::ACTION_REPEAT,
        self::ACTION_GRADUATE,
        self::ACTION_TRANSFER_OUT,
    ];

    private const FINAL_GRADE = 6;

    /**
     * Status baris student_sections sumber setelah kenaikan diproses.
     * Baris lama tidak lagi 'aktif' sebelum baris baru dibuat.
     */
    private const SOURCE_STATUS_AFTER_ACTION = [
        self::ACTION_PROMOTE => 'naik kelas',
        self::ACTION_REPEAT => 'tinggal kelas',
        self::ACTION_GRADUATE => 'lulus',
        self::ACTION_TRANSFER_OUT => 'mutasi keluar',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json(['message' => 'Success', 'data' => []]);
    }

    /**
     * Eksekusi kenaikan kelas massal untuk satu rombel sumber.
     *
     * Jika `items` tidak dikirim, seluruh siswa aktif di rombel sumber diproses:
     * kelas 1-5 naik ke `target_section_id`, kelas 6 lulus.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'source_academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'target_academic_year_id' => ['required', 'integer', 'exists:academic_years,id', 'different:source_academic_year_id'],
            'source_section_id' => ['required', 'integer', 'exists:sections,id'],
            'target_section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.student_id' => ['required', 'integer', 'distinct'],
            'items.*.action' => ['required', Rule::in(self::ACTIONS)],
            'items.*.target_section_id' => ['nullable', 'integer', 'exists:sections,id'],
        ]);

        $sourceSection = Section::query()->findOrFail($data['source_section_id']);

        if ((int) $sourceSection->academic_year_id !== (int) $data['source_academic_year_id']) {
            throw ValidationException::withMessages([
                'source_section_id' => ['Rombel sumber bukan bagian dari tahun ajaran sumber.'],
            ]);
        }

        $promotion = DB::transaction(function () use ($request, $data, $sourceSection): Promotion {
            // Kunci baris siswa aktif agar dua proses kenaikan tidak berjalan bersamaan.
            $activeRows = StudentSection::query()
                ->where('section_id', $sourceSection->id)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->get()
                ->keyBy('student_id');

            if ($activeRows->isEmpty()) {
                throw ValidationException::withMessages([
                    'source_section_id' => ['Tidak ada siswa aktif pada rombel sumber.'],
                ]);
            }

            $plans = $this->buildPlans($data, $sourceSection, $activeRows);

            $promotion = Promotion::query()->create([
                'source_academic_year_id' => $data['source_academic_year_id'],
                'target_academic_year_id' => $data['target_academic_year_id'],
                'source_section_id' => $sourceSection->id,
                'target_section_id' => $data['target_section_id'] ?? null,
                'employee_id' => $request->user()?->employee?->id,
                'status' => 'processed',
                'notes' => $data['notes'] ?? null,
                'processed_at' => now(),
            ]);

            foreach ($plans as $plan) {
                /** @var StudentSection $sourceRow */
                $sourceRow = $plan['source_row'];
                $previousStatus = $sourceRow->status;

                // 1. Nonaktifkan status lama lebih dulu.
                $sourceRow->update(['status' => self::SOURCE_STATUS_AFTER_ACTION[$plan['action']]]);

                // 2. Buat relasi siswa ke rombel tujuan (hanya naik / tinggal kelas).
                $newRow = $plan['target_section'] === null
                    ? null
                    : StudentSection::query()->create([
                        'student_id' => $sourceRow->student_id,
                        'section_id' => $plan['target_section']->id,
                        'status' => 'aktif',
                    ]);

                // 3. Simpan detail perubahan agar bisa dibatalkan.
                PromotionItem::query()->create([
                    'promotion_id' => $promotion->id,
                    'student_id' => $sourceRow->student_id,
                    'source_student_section_id' => $sourceRow->id,
                    'created_student_section_id' => $newRow?->id,
                    'target_section_id' => $plan['target_section']?->id,
                    'action' => $plan['action'],
                    'status' => 'processed',
                    'previous_status' => $previousStatus,
                ]);
            }

            return $promotion;
        });

        $promotion->load('items');

        return response()->json([
            'message' => 'Kenaikan kelas berhasil diproses',
            'data' => array_merge($promotion->toArray(), [
                'summary' => $promotion->items->countBy('action'),
            ]),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return response()->json(['message' => 'Success', 'data' => null]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        return response()->json(['message' => 'Success', 'data' => null]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return response()->json(['message' => 'Success', 'data' => null]);
    }

    public function preview(Request $request)
    {
        return response()->json(['message' => 'Success', 'data' => []]);
    }

    /**
     * Batalkan kenaikan kelas: hapus relasi rombel tujuan dan kembalikan status siswa.
     */
    public function undo(Request $request, Promotion $promotion): JsonResponse
    {
        DB::transaction(function () use ($promotion): void {
            $locked = Promotion::query()->lockForUpdate()->findOrFail($promotion->id);

            if ($locked->status !== 'processed') {
                throw ValidationException::withMessages([
                    'promotion' => ['Kenaikan kelas ini tidak dapat dibatalkan karena statusnya '.$locked->status.'.'],
                ]);
            }

            $items = $locked->items()->where('status', 'processed')->lockForUpdate()->get();

            $createdRows = StudentSection::query()
                ->whereIn('id', $items->pluck('created_student_section_id')->filter())
                ->get()
                ->keyBy('id');

            // Batalkan hanya jika siswa belum diproses lebih lanjut di rombel tujuan.
            $conflicts = [];
            foreach ($items as $item) {
                if ($item->created_student_section_id === null) {
                    continue;
                }

                $createdRow = $createdRows->get($item->created_student_section_id);

                if ($createdRow === null || $createdRow->status !== 'aktif') {
                    $conflicts[] = $item->student_id;
                }
            }

            if ($conflicts !== []) {
                throw ValidationException::withMessages([
                    'promotion' => [
                        'Tidak dapat dibatalkan karena status rombel tujuan siswa berikut sudah berubah (student_id): '
                        .implode(', ', $conflicts).'.',
                    ],
                ]);
            }

            // Hapus relasi baru, lalu kembalikan status & relasi lama.
            StudentSection::query()->whereIn('id', $createdRows->keys())->delete();

            foreach ($items as $item) {
                StudentSection::query()
                    ->whereKey($item->source_student_section_id)
                    ->update(['status' => $item->previous_status ?? 'aktif']);

                $item->update(['status' => 'undone']);
            }

            $locked->update([
                'status' => 'undone',
                'undone_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Kenaikan kelas berhasil dibatalkan',
            'data' => $promotion->refresh()->load('items'),
        ]);
    }

    /**
     * Susun rencana per siswa dan validasi seluruhnya sebelum ada data yang ditulis.
     *
     * @param  array<string, mixed>  $data
     * @param  \Illuminate\Support\Collection<int, StudentSection>  $activeRows
     * @return list<array{source_row: StudentSection, action: string, target_section: Section|null}>
     */
    private function buildPlans(array $data, Section $sourceSection, $activeRows): array
    {
        $sourceGrade = (int) $sourceSection->grade;
        $isFinalGrade = $sourceGrade >= self::FINAL_GRADE;
        $defaultAction = $isFinalGrade ? self::ACTION_GRADUATE : self::ACTION_PROMOTE;

        // Kalau items tidak dikirim: semua siswa aktif diproses dengan aksi default.
        $requested = $data['items'] ?? $activeRows->keys()
            ->map(fn (int $studentId): array => ['student_id' => $studentId, 'action' => $defaultAction])
            ->all();

        $targetIds = collect($requested)
            ->pluck('target_section_id')
            ->push($data['target_section_id'] ?? null)
            ->filter()
            ->unique();
        $targetSections = Section::query()->whereIn('id', $targetIds)->get()->keyBy('id');

        $errors = [];
        $plans = [];

        foreach (array_values($requested) as $index => $item) {
            $field = isset($data['items']) ? "items.{$index}" : 'source_section_id';
            $action = $item['action'];
            $sourceRow = $activeRows->get((int) $item['student_id']);

            if ($sourceRow === null) {
                $errors["{$field}.student_id"][] = 'Siswa tidak aktif pada rombel sumber.';

                continue;
            }

            $needsTarget = in_array($action, [self::ACTION_PROMOTE, self::ACTION_REPEAT], true);
            $target = null;

            if ($action === self::ACTION_GRADUATE && ! $isFinalGrade) {
                $errors["{$field}.action"][] = 'Hanya siswa kelas '.self::FINAL_GRADE.' yang dapat lulus.';
            } elseif ($action === self::ACTION_PROMOTE && $isFinalGrade) {
                $errors["{$field}.action"][] = 'Siswa kelas '.self::FINAL_GRADE.' tidak dapat naik kelas, gunakan lulus.';
            } elseif ($needsTarget) {
                $target = $targetSections->get((int) ($item['target_section_id'] ?? $data['target_section_id'] ?? 0));
                $expectedGrade = $action === self::ACTION_PROMOTE ? $sourceGrade + 1 : $sourceGrade;

                if ($target === null) {
                    $errors["{$field}.target_section_id"][] = 'Rombel tujuan wajib diisi.';
                } elseif ((int) $target->academic_year_id !== (int) $data['target_academic_year_id']) {
                    $errors["{$field}.target_section_id"][] = 'Rombel tujuan bukan bagian dari tahun ajaran tujuan.';
                } elseif ((int) $target->grade !== $expectedGrade) {
                    $errors["{$field}.target_section_id"][] = "Rombel tujuan harus tingkat kelas {$expectedGrade}.";
                }
            }

            $plans[] = ['source_row' => $sourceRow, 'action' => $action, 'target_section' => $target];
        }

        // Siswa tidak boleh punya dua rombel aktif di tahun ajaran tujuan.
        $needTargetStudentIds = collect($plans)
            ->filter(fn (array $plan): bool => $plan['target_section'] !== null)
            ->map(fn (array $plan): int => $plan['source_row']->student_id);

        $alreadyActive = StudentSection::query()
            ->whereIn('student_id', $needTargetStudentIds)
            ->where('status', 'aktif')
            ->whereHas('section', fn ($query) => $query->where('academic_year_id', $data['target_academic_year_id']))
            ->pluck('student_id');

        foreach ($alreadyActive as $studentId) {
            $errors['items'][] = "Siswa {$studentId} sudah memiliki rombel aktif di tahun ajaran tujuan.";
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $plans;
    }
}