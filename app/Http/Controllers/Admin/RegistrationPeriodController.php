<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Services\RequirementProvisioner;
use App\Domain\References\Services\ReferenceUsageCounter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRegistrationPeriodRequest;
use App\Models\RegistrationPeriod;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationPeriodController extends Controller
{
    public function __construct(private readonly RequirementProvisioner $requirementProvisioner) {}

    public function index(ReferenceUsageCounter $usageCounter): View
    {
        $periods = RegistrationPeriod::query()->latest('opens_at')->get();
        $usageCounter->attachCounts($periods);

        return view('admin.periods.index', [
            'periods' => $periods,
        ]);
    }

    public function store(StoreRegistrationPeriodRequest $request): RedirectResponse
    {
        $this->persist(new RegistrationPeriod, $request);

        return redirect()->route('admin.periods.index')->with('status', 'Periode registrasi berhasil ditambahkan.');
    }

    public function update(StoreRegistrationPeriodRequest $request, RegistrationPeriod $registrationPeriod): RedirectResponse
    {
        $this->persist($registrationPeriod, $request);

        return redirect()->route('admin.periods.index')->with('status', 'Periode registrasi berhasil diperbarui.');
    }

    public function deactivate(RegistrationPeriod $registrationPeriod): RedirectResponse
    {
        $registrationPeriod->update([
            'is_active' => false,
            'deactivated_at' => now(),
            'deactivated_by' => request()->user()->id,
        ]);

        return redirect()->route('admin.periods.index')->with('status', 'Periode registrasi dinonaktifkan tanpa menghapus riwayat.');
    }

    private function persist(RegistrationPeriod $period, StoreRegistrationPeriodRequest $request): void
    {
        $attributes = $request->validated();

        try {
            DB::transaction(function () use ($period, $attributes, $request): void {
                if ($attributes['is_active']) {
                    $activePeriodQuery = RegistrationPeriod::query()
                        ->where('active_slot', 'registration');

                    if ($period->exists) {
                        $activePeriodQuery->whereKeyNot($period->getKey());
                    }

                    $anotherIsActive = $activePeriodQuery->lockForUpdate()->exists();

                    if ($anotherIsActive) {
                        throw ValidationException::withMessages([
                            'is_active' => 'Hanya satu periode registrasi yang dapat aktif dalam satu waktu.',
                        ])->errorBag($request->getErrorBag());
                    }

                    $attributes['deactivated_at'] = null;
                    $attributes['deactivated_by'] = null;
                } elseif ($period->exists && $period->is_active) {
                    $attributes['deactivated_at'] = now();
                    $attributes['deactivated_by'] = $request->user()->id;
                }

                $period->fill($attributes)->save();
                $this->requirementProvisioner->provision($period);
            });
        } catch (QueryException $exception) {
            if (! $this->isActiveSlotUniqueViolation($exception)) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'is_active' => 'Hanya satu periode registrasi yang dapat aktif dalam satu waktu.',
            ])->errorBag($request->getErrorBag());
        }
    }

    private function isActiveSlotUniqueViolation(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'registration_periods_active_slot_unique')
            || str_contains($message, 'registration_periods.active_slot');
    }
}
