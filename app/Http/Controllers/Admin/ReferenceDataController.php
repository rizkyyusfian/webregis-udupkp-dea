<?php

namespace App\Http\Controllers\Admin;

use App\Domain\References\Services\ReferenceUsageCounter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReferenceDataRequest;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\UpkpLevel;
use App\Models\WorkUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReferenceDataController extends Controller
{
    public function index(ReferenceUsageCounter $usageCounter): View
    {
        $categories = ExamCategory::query()->orderBy('sort_order')->get();
        $levels = UpkpLevel::query()->orderBy('sort_order')->get();
        $institutions = Institution::query()->orderBy('name')->get();
        $workUnits = WorkUnit::query()->with('institution')->orderBy('name')->get();

        collect([$categories, $levels, $institutions, $workUnits])
            ->each(fn ($references) => $usageCounter->attachCounts($references));

        return view('admin.references.index', [
            'categories' => $categories,
            'levels' => $levels,
            'institutions' => $institutions,
            'activeInstitutions' => Institution::active()->orderBy('name')->get(),
            'workUnits' => $workUnits,
        ]);
    }

    public function storeCategory(StoreReferenceDataRequest $request): RedirectResponse
    {
        $code = $request->validateWithBag($request->getErrorBag(), [
            'code' => ['required', Rule::in(array_keys(ExamCategory::DEFINITIONS)), Rule::unique('exam_categories')],
        ])['code'];

        ExamCategory::create([
            'code' => $code,
            'name' => ExamCategory::DEFINITIONS[$code],
            'sort_order' => array_search($code, array_keys(ExamCategory::DEFINITIONS), true) + 1,
        ]);

        return $this->stored('Kategori ujian');
    }

    public function storeLevel(StoreReferenceDataRequest $request): RedirectResponse
    {
        $code = $request->validateWithBag($request->getErrorBag(), [
            'code' => ['required', Rule::in(array_keys(UpkpLevel::DEFINITIONS)), Rule::unique('upkp_levels')],
        ])['code'];

        UpkpLevel::create([
            'code' => $code,
            'name' => UpkpLevel::DEFINITIONS[$code],
            'sort_order' => array_search($code, array_keys(UpkpLevel::DEFINITIONS), true) + 1,
        ]);

        return $this->stored('Jenjang UPKP');
    }

    public function storeInstitution(StoreReferenceDataRequest $request): RedirectResponse
    {
        $validated = $request->validateWithBag($request->getErrorBag(), ['name' => ['required', 'string', 'max:255', Rule::unique('institutions')]]);
        Institution::create($validated);

        return $this->stored('Instansi');
    }

    public function updateInstitution(StoreReferenceDataRequest $request, Institution $institution): RedirectResponse
    {
        $validated = $request->validateWithBag($request->getErrorBag(), [
            'name' => ['required', 'string', 'max:255', Rule::unique('institutions')->ignore($institution)],
        ]);
        $institution->update($validated);

        return redirect()->route('admin.references.index')->with('status', 'Instansi berhasil diperbarui.');
    }

    public function storeWorkUnit(StoreReferenceDataRequest $request): RedirectResponse
    {
        $validated = $request->validateWithBag($request->getErrorBag(), [
            'institution_id' => [
                'required',
                Rule::exists('institutions', 'id')->where('is_active', true),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('work_units')->where(fn ($query) => $query->where('institution_id', $request->integer('institution_id'))),
            ],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $institution = Institution::query()
                ->lockForUpdate()
                ->findOrFail($validated['institution_id']);

            if (! $institution->is_active) {
                throw ValidationException::withMessages([
                    'institution_id' => 'Instansi yang dipilih harus aktif.',
                ])->errorBag($request->getErrorBag());
            }

            WorkUnit::create($validated);
        });

        return $this->stored('Unit kerja');
    }

    public function updateWorkUnit(StoreReferenceDataRequest $request, WorkUnit $workUnit): RedirectResponse
    {
        $validated = $request->validateWithBag($request->getErrorBag(), [
            'institution_id' => [
                'required',
                Rule::exists('institutions', 'id'),
                function (string $attribute, mixed $value, \Closure $fail) use ($workUnit): void {
                    if ((int) $value === $workUnit->institution_id) {
                        return;
                    }

                    if (! Institution::active()->whereKey($value)->exists()) {
                        $fail('Instansi tujuan harus aktif.');
                    }
                },
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('work_units')->where(fn ($query) => $query->where('institution_id', $request->integer('institution_id')))->ignore($workUnit),
            ],
        ]);
        DB::transaction(function () use ($validated, $request, $workUnit): void {
            $targetInstitution = Institution::query()
                ->lockForUpdate()
                ->findOrFail($validated['institution_id']);
            $lockedWorkUnit = WorkUnit::query()->lockForUpdate()->findOrFail($workUnit->getKey());

            if ($targetInstitution->getKey() !== $lockedWorkUnit->institution_id && ! $targetInstitution->is_active) {
                throw ValidationException::withMessages([
                    'institution_id' => 'Instansi tujuan harus aktif.',
                ])->errorBag($request->getErrorBag());
            }

            $lockedWorkUnit->update($validated);
        });

        return redirect()->route('admin.references.index')->with('status', 'Unit kerja berhasil diperbarui.');
    }

    public function deactivateCategory(ExamCategory $examCategory): RedirectResponse
    {
        return $this->deactivate($examCategory, 'Kategori ujian');
    }

    public function activateCategory(ExamCategory $examCategory): RedirectResponse
    {
        return $this->activate($examCategory, 'Kategori ujian');
    }

    public function deactivateLevel(UpkpLevel $upkpLevel): RedirectResponse
    {
        return $this->deactivate($upkpLevel, 'Jenjang UPKP');
    }

    public function activateLevel(UpkpLevel $upkpLevel): RedirectResponse
    {
        return $this->activate($upkpLevel, 'Jenjang UPKP');
    }

    public function deactivateInstitution(Institution $institution): RedirectResponse
    {
        DB::transaction(function () use ($institution): void {
            $lockedInstitution = Institution::query()->lockForUpdate()->findOrFail($institution->getKey());
            $metadata = [
                'is_active' => false,
                'deactivated_at' => now(),
                'deactivated_by' => request()->user()->id,
            ];

            $lockedInstitution->workUnits()->where('is_active', true)->update($metadata);
            $lockedInstitution->update($metadata);
        });

        return redirect()->route('admin.references.index')
            ->with('status', 'Instansi dan unit kerja aktif di bawahnya dinonaktifkan tanpa menghapus riwayat.');
    }

    public function activateInstitution(Institution $institution): RedirectResponse
    {
        return $this->activate($institution, 'Instansi');
    }

    public function deactivateWorkUnit(WorkUnit $workUnit): RedirectResponse
    {
        return $this->deactivate($workUnit, 'Unit kerja');
    }

    public function activateWorkUnit(WorkUnit $workUnit): RedirectResponse
    {
        DB::transaction(function () use ($workUnit): void {
            $institution = Institution::query()
                ->lockForUpdate()
                ->findOrFail($workUnit->institution_id);

            if (! $institution->is_active) {
                throw ValidationException::withMessages([
                    'work_unit' => 'Unit kerja tidak dapat diaktifkan karena instansinya tidak aktif.',
                ])->errorBag('work-unit-'.$workUnit->getKey());
            }

            $lockedWorkUnit = WorkUnit::query()->lockForUpdate()->findOrFail($workUnit->getKey());
            $lockedWorkUnit->update(['is_active' => true, 'deactivated_at' => null, 'deactivated_by' => null]);
        });

        return redirect()->route('admin.references.index')->with('status', 'Unit kerja diaktifkan.');
    }

    private function deactivate(Model $model, string $label): RedirectResponse
    {
        $model->update([
            'is_active' => false,
            'deactivated_at' => now(),
            'deactivated_by' => request()->user()->id,
        ]);

        return redirect()->route('admin.references.index')
            ->with('status', $label.' dinonaktifkan tanpa menghapus riwayat.');
    }

    private function activate(Model $model, string $label): RedirectResponse
    {
        $model->update(['is_active' => true, 'deactivated_at' => null, 'deactivated_by' => null]);

        return redirect()->route('admin.references.index')->with('status', $label.' diaktifkan.');
    }

    private function stored(string $label): RedirectResponse
    {
        return redirect()->route('admin.references.index')->with('status', $label.' berhasil ditambahkan.');
    }
}
