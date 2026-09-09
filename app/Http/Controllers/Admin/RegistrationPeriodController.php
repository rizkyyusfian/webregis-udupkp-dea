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
        $periods = RegistrationPeriod::query()->latest('dibuka_pada')->get();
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
            'aktif' => false,
            'dinonaktifkan_pada' => now(),
            'dinonaktifkan_oleh' => request()->user()->id,
        ]);

        return redirect()->route('admin.periods.index')->with('status', 'Periode registrasi dinonaktifkan tanpa menghapus riwayat.');
    }

    private function persist(RegistrationPeriod $period, StoreRegistrationPeriodRequest $request): void
    {
        $attributes = $request->validated();

        try {
            DB::transaction(function () use ($period, $attributes, $request): void {
                if ($attributes['aktif']) {
                    $activePeriodQuery = RegistrationPeriod::query()
                        ->where('slot_aktif', 'registration');

                    if ($period->exists) {
                        $activePeriodQuery->whereKeyNot($period->getKey());
                    }

                    $anotherIsActive = $activePeriodQuery->lockForUpdate()->exists();

                    if ($anotherIsActive) {
                        throw ValidationException::withMessages([
                            'aktif' => 'Hanya satu periode registrasi yang dapat aktif dalam satu waktu.',
                        ])->errorBag($request->getErrorBag());
                    }

                    $attributes['dinonaktifkan_pada'] = null;
                    $attributes['dinonaktifkan_oleh'] = null;
                } elseif ($period->exists && $period->aktif) {
                    $attributes['dinonaktifkan_pada'] = now();
                    $attributes['dinonaktifkan_oleh'] = $request->user()->id;
                }

                $period->fill($attributes)->save();
                $this->requirementProvisioner->provision($period);
            });
        } catch (QueryException $exception) {
            if (! $this->isActiveSlotUniqueViolation($exception)) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'aktif' => 'Hanya satu periode registrasi yang dapat aktif dalam satu waktu.',
            ])->errorBag($request->getErrorBag());
        }
    }

    private function isActiveSlotUniqueViolation(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'periode_pendaftaran_slot_aktif_unique')
            || str_contains($message, 'periode_pendaftaran.slot_aktif');
    }
}
