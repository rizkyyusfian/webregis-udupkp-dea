<?php

namespace App\Http\Requests\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\RevisionScope;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\RankGrade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SubmitRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registration = $this->route('registration');

        return $registration?->peserta_id === $this->user()?->id
            && $registration?->status === ApplicationStatus::RevisionRequired;
    }

    protected function getRedirectUrl(): string
    {
        if ($this->route()->getActionMethod() === 'uploadDocument') {
            return route('participant.revisions.edit', $this->route('registration')).'#revision-upload-'.rawurlencode($this->route('snapshotKey'));
        }

        return parent::getRedirectUrl();
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        if ($this->route()->getActionMethod() === 'uploadDocument' && ! $this->expectsJson()) {
            $this->session()->flash('upload_error_snapshot', $this->route('snapshotKey'));
        }
        parent::failedValidation($validator);
    }

    protected function prepareForValidation(): void
    {
        $values = [];

        foreach ($this->allowedProfileFields() as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $values[$field] = trim($this->input($field));
            }
        }

        if (array_key_exists('nomor_whatsapp', $values)) {
            $nomor_whatsapp = preg_replace('/^\+/', '', $values['nomor_whatsapp']) ?? '';
            $nomor_whatsapp = preg_replace('/[\s().-]+/u', '', $nomor_whatsapp) ?? '';
            $values['nomor_whatsapp'] = preg_match('/^0[1-9]/', $nomor_whatsapp) === 1 ? '62'.substr($nomor_whatsapp, 1) : $nomor_whatsapp;
        }

        $this->merge($values);
    }

    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {
            'update' => collect($this->allowedProfileFields())->mapWithKeys(fn (string $field): array => [$field => $this->fieldRules($field)])->all(),
            'uploadDocument' => ['document' => ['required', 'file']],
            default => [],
        };
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->route()->getActionMethod() !== 'update') {
                return;
            }

            $allowed = $this->allowedProfileFields();
            $submitted = collect(array_keys($this->except(['_token', '_method'])));

            $submitted->diff($allowed)->each(fn (string $field) => $validator->errors()->add($field, 'Bagian ini tidak dapat diperbarui melalui formulir perbaikan.'));

            if ($submitted->intersect($allowed)->isEmpty()) {
                $validator->errors()->add('revision', 'Minimal satu data profil harus diperbarui.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function revisionData(): array
    {
        $data = collect($this->validated())->only($this->allowedProfileFields())->all();

        if (array_key_exists('pendidikan_terakhir', $data)) {
            $education = EducationLevel::active()->where('nama', $data['pendidikan_terakhir'])->firstOrFail();
            $data['jenjang_pendidikan_id'] = $education->id;
            $data['pendidikan_terakhir'] = $education->nama;
        }
        if (array_key_exists('pangkat', $data)) {
            $rankGrade = RankGrade::active()->where('nama', $data['pangkat'])->firstOrFail();
            $data['pangkat_golongan_id'] = $rankGrade->id;
            $data['pangkat'] = $rankGrade->nama;
            $data['golongan'] = $rankGrade->golongan;
        }
        if (array_key_exists('eselon', $data) && filled($data['eselon'])) {
            $echelon = Echelon::active()->where('kode', $data['eselon'])->firstOrFail();
            $data['eselon_id'] = $echelon->id;
            $data['eselon'] = $echelon->kode;
        }
        if (array_key_exists('menduduki_jabatan', $data) && ! $this->boolean('menduduki_jabatan')) {
            $data['tmt_jabatan'] = null;
            $data['eselon'] = null;
            $data['eselon_id'] = null;
        }

        return $data;
    }

    /** @return list<string> */
    private function allowedProfileFields(): array
    {
        $registration = $this->route('registration');

        return $registration ? app(RevisionScope::class)->for($registration)['profile']->keys()->all() : [];
    }

    /** @return list<mixed> */
    private function fieldRules(string $field): array
    {
        return match ($field) {
            'gelar', 'nama_instansi_luar', 'nama_unit_kerja_luar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'pendidikan_terakhir' => ['sometimes', 'required', 'string', Rule::exists('jenjang_pendidikan', 'nama')->where('aktif', true)],
            'pangkat' => ['sometimes', 'required', 'string', Rule::exists('pangkat_golongan', 'nama')->where('aktif', true)],
            'golongan' => ['sometimes', 'required', 'string', Rule::exists('pangkat_golongan', 'golongan')->where('aktif', true)],
            'eselon' => ['sometimes', 'nullable', 'string', Rule::exists('eselon', 'kode')->where('aktif', true)],
            'tanggal_lahir' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'tanggal_sk_pangkat', 'tmt_pangkat' => ['sometimes', 'required', 'date'],
            'tmt_jabatan' => ['sometimes', 'nullable', 'date'],
            'menduduki_jabatan', 'pegawai_baru_mutasi' => ['sometimes', 'required', 'boolean'],
            'instansi_id' => ['sometimes', 'required', 'integer', Rule::exists('instansi', 'id')->where('aktif', true)],
            'unit_kerja_id' => ['sometimes', 'required', 'integer', Rule::exists('unit_kerja', 'id')->where('aktif', true)],
            'jenis_asal' => ['sometimes', 'required', Rule::in(['sorong', 'outside'])],
            'nomor_whatsapp' => ['sometimes', 'required', 'string', 'regex:/^[1-9][0-9]{7,14}$/'],
            'nama_lengkap' => ['sometimes', 'required', 'string', 'max:255'],
            default => ['sometimes', 'required', 'string', 'max:255'],
        };
    }
}
