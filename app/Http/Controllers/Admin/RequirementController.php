<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Enums\RequirementCondition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRequirementRequest;
use App\Models\ExamCategory;
use App\Models\PeriodRequirement;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
use App\Models\UpkpLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RequirementController extends Controller
{
    public function index(): View
    {
        return view('admin.requirements.index', [
            'requirements' => Requirement::query()->withCount('periodRequirements')->orderBy('code')->orderByDesc('version')->get(),
            'applicabilities' => PeriodRequirement::query()->with(['period', 'category', 'upkpLevel', 'requirement'])->latest()->get(),
            'periods' => RegistrationPeriod::query()->latest('opens_at')->get(),
            'categories' => ExamCategory::active()->orderBy('sort_order')->get(),
            'levels' => UpkpLevel::active()->orderBy('sort_order')->get(),
            'conditions' => RequirementCondition::cases(),
        ]);
    }

    public function store(StoreRequirementRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        Requirement::create([...$attributes, 'version' => 1, 'is_active' => true]);

        return $this->redirectWith('Persyaratan berhasil ditambahkan.');
    }

    public function revise(StoreRequirementRequest $request, Requirement $requirement): RedirectResponse
    {
        DB::transaction(function () use ($request, $requirement): void {
            $locked = Requirement::query()->lockForUpdate()->findOrFail($requirement->id);

            if (! $locked->is_active) {
                throw ValidationException::withMessages([
                    'requirement' => 'Persyaratan ini sudah tidak aktif. Muat ulang halaman untuk melihat versi terbaru.',
                ])->errorBag('requirement-'.$locked->id);
            }

            $nextVersion = Requirement::query()->where('code', $locked->code)->max('version') + 1;
            $now = now();

            $locked->update(['is_active' => false, 'deactivated_at' => $now, 'deactivated_by' => $request->user()->id]);

            $replacement = Requirement::create([
                ...$request->validated(),
                'code' => $locked->code,
                'version' => $nextVersion,
                'is_active' => true,
                'supersedes_id' => $locked->id,
            ]);

            $locked->periodRequirements()->where('is_active', true)->lockForUpdate()->get()
                ->each(function (PeriodRequirement $applicability) use ($replacement, $request, $now): void {
                    $applicability->update([
                        'is_active' => false,
                        'deactivated_at' => $now,
                        'deactivated_by' => $request->user()->id,
                    ]);
                    $copy = $applicability->replicate(['deactivated_at', 'deactivated_by']);
                    $copy->requirement_id = $replacement->id;
                    $copy->is_active = true;
                    $copy->save();
                });
        });

        return $this->redirectWith('Versi baru persyaratan berhasil dibuat tanpa mengubah versi lama.');
    }

    public function deactivate(StoreRequirementRequest $request, Requirement $requirement): RedirectResponse
    {
        DB::transaction(function () use ($request, $requirement): void {
            $requirement = Requirement::query()->lockForUpdate()->findOrFail($requirement->id);
            $now = now();
            $metadata = ['is_active' => false, 'deactivated_at' => $now, 'deactivated_by' => $request->user()->id];
            $requirement->periodRequirements()->where('is_active', true)->update($metadata);
            $requirement->update($metadata);
        });

        return $this->redirectWith('Persyaratan dinonaktifkan tanpa menghapus riwayat.');
    }

    public function activate(StoreRequirementRequest $request, Requirement $requirement): RedirectResponse
    {
        DB::transaction(function () use ($requirement): void {
            $versions = Requirement::query()
                ->where('code', $requirement->code)
                ->lockForUpdate()
                ->get();

            $locked = $versions->firstWhere('id', $requirement->id);

            if (! $locked instanceof Requirement) {
                abort(404);
            }

            if ($versions->contains(fn (Requirement $version): bool => $version->is_active && ! $version->is($locked))) {
                throw ValidationException::withMessages([
                    'requirement' => 'Versi aktif lain dengan kode yang sama sudah tersedia.',
                ])->errorBag('requirement-'.$locked->id);
            }

            $locked->update(['is_active' => true, 'deactivated_at' => null, 'deactivated_by' => null]);
        });

        return $this->redirectWith('Persyaratan diaktifkan. Atur kembali penerapannya pada periode yang diperlukan.');
    }

    public function storeApplicability(StoreRequirementRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated): void {
            $requirement = Requirement::query()->lockForUpdate()->findOrFail($validated['requirement_id']);

            if (! $requirement->is_active) {
                throw ValidationException::withMessages([
                    'requirement_id' => 'Persyaratan yang dipilih sudah tidak aktif.',
                ])->errorBag($request->getErrorBag());
            }

            $duplicate = PeriodRequirement::query()
                ->where([
                    'period_id' => $validated['period_id'],
                    'category_id' => $validated['category_id'],
                    'upkp_level_id' => $validated['upkp_level_id'],
                    'requirement_id' => $validated['requirement_id'],
                    'condition' => $validated['condition'],
                ])
                ->where('is_active', true)
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'requirement_id' => 'Penerapan persyaratan yang sama sudah aktif.',
                ])->errorBag($request->getErrorBag());
            }

            PeriodRequirement::create([...$validated, 'is_active' => true]);
        });

        return $this->redirectWith('Penerapan persyaratan berhasil ditambahkan.');
    }

    public function deactivateApplicability(StoreRequirementRequest $request, PeriodRequirement $periodRequirement): RedirectResponse
    {
        DB::transaction(function () use ($request, $periodRequirement): void {
            $locked = PeriodRequirement::query()->lockForUpdate()->findOrFail($periodRequirement->id);
            $locked->update([
                'is_active' => false,
                'deactivated_at' => now(),
                'deactivated_by' => $request->user()->id,
            ]);
        });

        return $this->redirectWith('Penerapan persyaratan dinonaktifkan tanpa menghapus riwayat.');
    }

    private function redirectWith(string $message): RedirectResponse
    {
        return redirect()->route('admin.requirements.index')->with('status', $message);
    }
}
