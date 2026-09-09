<?php

namespace App\Http\Controllers\Admin;

use App\Domain\References\Services\ReferenceUsageCounter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReferenceDataRequest;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\RankGrade;
use App\Models\WorkUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReferenceDataController extends Controller
{
    public function index(ReferenceUsageCounter $usageCounter): View
    {
        $opds = WorkUnit::query()->whereBelongsTo($this->sorongInstitution())->orderBy('nama')->get();
        $rankGrades = RankGrade::query()->orderBy('urutan')->get();
        $eselon = Echelon::query()->orderBy('urutan')->get();
        $educationLevels = EducationLevel::query()->orderBy('urutan')->get();

        collect([$opds, $rankGrades, $eselon, $educationLevels])
            ->each(fn ($references) => $usageCounter->attachCounts($references));

        return view('admin.references.index', compact('opds', 'rankGrades', 'eselon', 'educationLevels'));
    }

    public function storeOpd(StoreReferenceDataRequest $request): RedirectResponse
    {
        $institution = $this->sorongInstitution();
        $validated = $request->validateWithBag($request->getErrorBag(), [
            'nama' => ['required', 'string', 'max:255', Rule::unique('unit_kerja')->where('instansi_id', $institution->id)],
        ]);
        $institution->workUnits()->create($validated);

        return $this->stored('OPD');
    }

    public function updateOpd(StoreReferenceDataRequest $request, WorkUnit $workUnit): RedirectResponse
    {
        $this->ensureSorongOpd($workUnit);
        $validated = $request->validateWithBag($request->getErrorBag(), [
            'nama' => ['required', 'string', 'max:255', Rule::unique('unit_kerja')->where('instansi_id', $workUnit->instansi_id)->ignore($workUnit)],
        ]);
        $workUnit->update($validated);

        return $this->updated('OPD');
    }

    public function storeRankGrade(StoreReferenceDataRequest $request): RedirectResponse
    {
        RankGrade::create($this->rankGradeData($request));

        return $this->stored('Pangkat dan golongan');
    }

    public function updateRankGrade(StoreReferenceDataRequest $request, RankGrade $rankGrade): RedirectResponse
    {
        $rankGrade->update($this->rankGradeData($request, $rankGrade));

        return $this->updated('Pangkat dan golongan');
    }

    public function storeEchelon(StoreReferenceDataRequest $request): RedirectResponse
    {
        Echelon::create($this->echelonData($request));

        return $this->stored('Eselon');
    }

    public function updateEchelon(StoreReferenceDataRequest $request, Echelon $echelon): RedirectResponse
    {
        $echelon->update($this->echelonData($request, $echelon));

        return $this->updated('Eselon');
    }

    public function storeEducation(StoreReferenceDataRequest $request): RedirectResponse
    {
        EducationLevel::create($this->educationData($request));

        return $this->stored('Pendidikan');
    }

    public function updateEducation(StoreReferenceDataRequest $request, EducationLevel $educationLevel): RedirectResponse
    {
        $educationLevel->update($this->educationData($request, $educationLevel));

        return $this->updated('Pendidikan');
    }

    public function activateOpd(WorkUnit $workUnit): RedirectResponse
    {
        $this->ensureSorongOpd($workUnit);

        return $this->activate($workUnit, 'OPD');
    }

    public function deactivateOpd(WorkUnit $workUnit): RedirectResponse
    {
        $this->ensureSorongOpd($workUnit);

        return $this->deactivate($workUnit, 'OPD');
    }

    public function activateRankGrade(RankGrade $rankGrade): RedirectResponse
    {
        return $this->activate($rankGrade, 'Pangkat dan golongan');
    }

    public function deactivateRankGrade(RankGrade $rankGrade): RedirectResponse
    {
        return $this->deactivate($rankGrade, 'Pangkat dan golongan');
    }

    public function activateEchelon(Echelon $echelon): RedirectResponse
    {
        return $this->activate($echelon, 'Eselon');
    }

    public function deactivateEchelon(Echelon $echelon): RedirectResponse
    {
        return $this->deactivate($echelon, 'Eselon');
    }

    public function activateEducation(EducationLevel $educationLevel): RedirectResponse
    {
        return $this->activate($educationLevel, 'Pendidikan');
    }

    public function deactivateEducation(EducationLevel $educationLevel): RedirectResponse
    {
        return $this->deactivate($educationLevel, 'Pendidikan');
    }

    private function rankGradeData(StoreReferenceDataRequest $request, ?RankGrade $rankGrade = null): array
    {
        return $request->validateWithBag($request->getErrorBag(), [
            'kode' => ['required', 'string', 'max:30', Rule::unique('pangkat_golongan')->ignore($rankGrade)],
            'nama' => ['required', 'string', 'max:255', Rule::unique('pangkat_golongan')->ignore($rankGrade)],
            'golongan' => ['required', 'string', 'max:30', Rule::unique('pangkat_golongan')->ignore($rankGrade)],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }

    private function echelonData(StoreReferenceDataRequest $request, ?Echelon $echelon = null): array
    {
        return $request->validateWithBag($request->getErrorBag(), [
            'kode' => ['required', 'string', 'max:30', Rule::unique('eselon')->ignore($echelon)],
            'golongan_minimum' => ['required', 'string', 'max:30'],
            'golongan_maksimum' => ['required', 'string', 'max:30'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }

    private function educationData(StoreReferenceDataRequest $request, ?EducationLevel $educationLevel = null): array
    {
        return $request->validateWithBag($request->getErrorBag(), [
            'kode' => ['required', 'string', 'max:30', Rule::unique('jenjang_pendidikan')->ignore($educationLevel)],
            'nama' => ['required', 'string', 'max:255', Rule::unique('jenjang_pendidikan')->ignore($educationLevel)],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }

    private function activate(Model $model, string $label): RedirectResponse
    {
        $model->update(['aktif' => true, 'dinonaktifkan_pada' => null, 'dinonaktifkan_oleh' => null]);

        return redirect()->route('admin.references.index')->with('status', $label.' diaktifkan.');
    }

    private function deactivate(Model $model, string $label): RedirectResponse
    {
        $model->update(['aktif' => false, 'dinonaktifkan_pada' => now(), 'dinonaktifkan_oleh' => request()->user()->id]);

        return redirect()->route('admin.references.index')->with('status', $label.' dinonaktifkan tanpa menghapus riwayat.');
    }

    private function sorongInstitution(): Institution
    {
        return Institution::query()->where('nama', 'Pemerintah Kabupaten Sorong')->firstOrFail();
    }

    private function ensureSorongOpd(WorkUnit $workUnit): void
    {
        abort_unless($workUnit->instansi_id === $this->sorongInstitution()->id, 404);
    }

    private function stored(string $label): RedirectResponse
    {
        return redirect()->route('admin.references.index')->with('status', $label.' berhasil ditambahkan.');
    }

    private function updated(string $label): RedirectResponse
    {
        return redirect()->route('admin.references.index')->with('status', $label.' berhasil diperbarui.');
    }
}
