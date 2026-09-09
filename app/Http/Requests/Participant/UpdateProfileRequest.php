<?php

namespace App\Http\Requests\Participant;

use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ParticipantProfile;
use App\Models\RankGrade;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach ([
            'nama_lengkap', 'gelar', 'tempat_lahir', 'pendidikan_terakhir', 'pangkat', 'golongan',
            'nomor_sk_pangkat', 'penandatangan_sk_pangkat', 'jabatan', 'eselon',
            'nama_instansi_luar', 'nama_unit_kerja_luar', 'nomor_whatsapp',
        ] as $field) {
            if ($this->has($field)) {
                $trimmed[$field] = trim((string) $this->input($field));
            }
        }

        if ($this->has('nomor_whatsapp')) {
            $nomor_whatsapp = preg_replace('/^\+/', '', $trimmed['nomor_whatsapp'] ?? '') ?? '';
            $nomor_whatsapp = preg_replace('/[\s().-]+/u', '', $nomor_whatsapp) ?? '';

            if (preg_match('/^0[1-9]/', $nomor_whatsapp) === 1) {
                $nomor_whatsapp = '62'.substr($nomor_whatsapp, 1);
            }

            $trimmed['nomor_whatsapp'] = $nomor_whatsapp;
        }

        if (! $this->filled('jenjang_pendidikan_id') && filled($trimmed['pendidikan_terakhir'] ?? null)) {
            $trimmed['jenjang_pendidikan_id'] = EducationLevel::active()->where('nama', $trimmed['pendidikan_terakhir'])->value('id');
        }
        if (! $this->filled('pangkat_golongan_id') && filled($trimmed['pangkat'] ?? null)) {
            $trimmed['pangkat_golongan_id'] = RankGrade::active()->where('nama', $trimmed['pangkat'])->where('golongan', $trimmed['golongan'] ?? '')->value('id');
        }
        if ($this->boolean('menduduki_jabatan') && ! $this->filled('eselon_id') && filled($trimmed['eselon'] ?? null)) {
            $trimmed['eselon_id'] = Echelon::active()->where('kode', $trimmed['eselon'])->value('id');
        }

        $this->merge($trimmed);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $isSorong = $this->string('jenis_asal')->toString() === ParticipantProfile::ORIGIN_SORONG;
        $isOutside = $this->string('jenis_asal')->toString() === ParticipantProfile::ORIGIN_OUTSIDE;
        $holdsPosition = $this->boolean('menduduki_jabatan');
        $institutionId = $this->integer('instansi_id');

        return [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'gelar' => ['nullable', 'string', 'max:100'],
            'tempat_lahir' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:255'],
            'jenjang_pendidikan_id' => ['required', 'integer', Rule::exists('jenjang_pendidikan', 'id')->where('aktif', true)],
            'pangkat' => ['nullable', 'string', 'max:100'],
            'golongan' => ['nullable', 'string', 'max:30'],
            'pangkat_golongan_id' => ['required', 'integer', Rule::exists('pangkat_golongan', 'id')->where('aktif', true)],
            'nomor_sk_pangkat' => ['required', 'string', 'max:255'],
            'tanggal_sk_pangkat' => ['required', 'date'],
            'tmt_pangkat' => ['required', 'date'],
            'penandatangan_sk_pangkat' => ['required', 'string', 'max:255'],
            'jabatan' => ['required', 'string', 'max:255'],
            'menduduki_jabatan' => ['required', 'boolean'],
            'tmt_jabatan' => [Rule::excludeIf(! $holdsPosition), 'nullable', Rule::requiredIf($holdsPosition), 'date'],
            'eselon' => [Rule::excludeIf(! $holdsPosition), 'nullable', 'string', 'max:50'],
            'eselon_id' => [Rule::excludeIf(! $holdsPosition), 'nullable', Rule::requiredIf($holdsPosition), 'integer', Rule::exists('eselon', 'id')->where('aktif', true)],
            'jenis_asal' => ['required', Rule::in([
                ParticipantProfile::ORIGIN_SORONG,
                ParticipantProfile::ORIGIN_OUTSIDE,
            ])],
            'instansi_id' => [
                Rule::excludeIf(! $isSorong),
                'nullable',
                Rule::requiredIf($isSorong),
                'integer',
                Rule::exists('instansi', 'id')->where(fn (Builder $query) => $query->where('aktif', true)),
            ],
            'unit_kerja_id' => [
                Rule::excludeIf(! $isSorong),
                'nullable',
                Rule::requiredIf($isSorong),
                'integer',
                Rule::exists('unit_kerja', 'id')->where(fn (Builder $query) => $query
                    ->where('aktif', true)
                    ->where('instansi_id', $institutionId)
                    ->whereExists(fn (Builder $instansi) => $instansi
                        ->selectRaw('1')
                        ->from('instansi')
                        ->whereColumn('instansi.id', 'unit_kerja.instansi_id')
                        ->where('instansi.aktif', true))),
            ],
            'nama_instansi_luar' => [Rule::excludeIf(! $isOutside), 'nullable', Rule::requiredIf($isOutside), 'string', 'max:255'],
            'nama_unit_kerja_luar' => [Rule::excludeIf(! $isOutside), 'nullable', Rule::requiredIf($isOutside), 'string', 'max:255'],
            'nomor_whatsapp' => ['required', 'string', 'regex:/^[1-9][0-9]{7,14}$/'],
            'pegawai_baru_mutasi' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date' => ':attribute harus berupa tanggal yang sah.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
            'boolean' => ':attribute harus dipilih.',
            'instansi_id.exists' => 'Instansi yang dipilih tidak aktif atau tidak tersedia.',
            'unit_kerja_id.exists' => 'Unit kerja harus aktif dan berasal dari instansi yang dipilih.',
            'jenis_asal.in' => 'Asal instansi harus dipilih.',
            'nomor_whatsapp.regex' => 'Nomor WhatsApp harus terdiri dari 8 sampai 15 digit dan diawali angka selain nol.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nama_lengkap' => 'Nama lengkap',
            'gelar' => 'Gelar',
            'tempat_lahir' => 'Tempat lahir',
            'tanggal_lahir' => 'Tanggal lahir',
            'pendidikan_terakhir' => 'Pendidikan terakhir',
            'jenjang_pendidikan_id' => 'Pendidikan terakhir',
            'pangkat' => 'Pangkat',
            'golongan' => 'Golongan',
            'pangkat_golongan_id' => 'Pangkat dan golongan',
            'nomor_sk_pangkat' => 'Nomor SK pangkat',
            'tanggal_sk_pangkat' => 'Tanggal SK pangkat',
            'tmt_pangkat' => 'TMT pangkat',
            'penandatangan_sk_pangkat' => 'Pejabat penandatangan SK pangkat',
            'jabatan' => 'Jabatan',
            'menduduki_jabatan' => 'Status jabatan',
            'tmt_jabatan' => 'TMT jabatan',
            'eselon' => 'Eselon',
            'eselon_id' => 'Eselon',
            'jenis_asal' => 'Asal instansi',
            'instansi_id' => 'Instansi',
            'unit_kerja_id' => 'Unit kerja',
            'nama_instansi_luar' => 'Nama instansi luar',
            'nama_unit_kerja_luar' => 'Nama unit kerja luar',
            'nomor_whatsapp' => 'Nomor WhatsApp',
            'pegawai_baru_mutasi' => 'Status mutasi',
        ];
    }

    /** @return array<string, mixed> */
    public function normalized(): array
    {
        $data = $this->validated();
        $data['menduduki_jabatan'] = $this->boolean('menduduki_jabatan');
        $data['pegawai_baru_mutasi'] = $this->boolean('pegawai_baru_mutasi');
        $education = EducationLevel::query()->findOrFail($data['jenjang_pendidikan_id']);
        $rankGrade = RankGrade::query()->findOrFail($data['pangkat_golongan_id']);
        $data['pendidikan_terakhir'] = $education->nama;
        $data['pangkat'] = $rankGrade->nama;
        $data['golongan'] = $rankGrade->golongan;

        foreach (['gelar', 'tmt_jabatan', 'eselon', 'nama_instansi_luar', 'nama_unit_kerja_luar'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? $data[$field] : null;
        }

        if (! $data['menduduki_jabatan']) {
            $data['tmt_jabatan'] = null;
            $data['eselon'] = null;
            $data['eselon_id'] = null;
        } else {
            $data['eselon'] = Echelon::query()->findOrFail($data['eselon_id'])->kode;
        }

        if ($data['jenis_asal'] === ParticipantProfile::ORIGIN_SORONG) {
            $data['nama_instansi_luar'] = null;
            $data['nama_unit_kerja_luar'] = null;
        } else {
            $data['instansi_id'] = null;
            $data['unit_kerja_id'] = null;
        }

        return $data;
    }
}
