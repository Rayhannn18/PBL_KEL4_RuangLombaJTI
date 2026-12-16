<?php

namespace App\Http\Requests\Admin;

use App\Enums\ModePelaksanaan;
use App\Enums\TingkatLomba;
use App\Enums\TipePeserta;
use App\Http\Requests\Admin\Concerns\FormatsUploadErrors;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLombaRequest extends FormRequest
{
    use FormatsUploadErrors;
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return session('auth_user.role') === 'admin' || auth()->user()?->isAdmin();
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('biaya')) {
            $raw = preg_replace('/[^0-9]/', '', (string) $this->input('biaya'));
            $this->merge([
                'biaya' => $raw === '' ? 0 : (int) $raw,
            ]);
        }

        if (! $this->hasFile('poster') && $this->hasFile('pamflet')) {
            $this->files->set('poster', $this->file('pamflet'));
        }

        if (! $this->hasFile('buku_pedoman') && $this->hasFile('guidebook')) {
            $this->files->set('buku_pedoman', $this->file('guidebook'));
        }

        if ($this->has('hapus_pamflet') && ! $this->has('hapus_poster')) {
            $this->merge(['hapus_poster' => $this->input('hapus_pamflet')]);
        }

        if ($this->has('hapus_guidebook') && ! $this->has('hapus_buku_pedoman')) {
            $this->merge(['hapus_buku_pedoman' => $this->input('hapus_guidebook')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_lomba' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'tingkat' => ['required', 'string', Rule::enum(TingkatLomba::class)],
            'tipe_peserta' => ['required', 'string', Rule::enum(TipePeserta::class)],
            'mode_pelaksanaan' => ['required', 'string', Rule::enum(ModePelaksanaan::class)],
            'penyelenggara' => ['required', 'string', 'max:150'],
            'tenggat' => ['required', 'date'],
            'biaya' => ['required', 'integer', 'min:0'],
            'tautan_daftar' => ['required', 'url', 'max:255'],
            'status_verifikasi' => ['required', 'string', 'in:terverifikasi,menunggu,ditolak'],
            'deskripsi' => ['required', 'string'],
            'persyaratan' => ['required', 'string'],
            'benefit' => ['required', 'string'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'buku_pedoman' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'hapus_poster' => ['nullable', 'boolean'],
            'hapus_buku_pedoman' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_lomba.required' => 'Nama lomba wajib diisi.',
            'kategori.required' => 'Kategori minat wajib dipilih.',
            'tingkat.required' => 'Tingkat lomba wajib dipilih.',
            'tipe_peserta.required' => 'Tipe peserta wajib dipilih (Individu atau Kelompok).',
            'mode_pelaksanaan.required' => 'Mode pelaksanaan wajib dipilih (Online, Offline, atau Hybrid).',
            'penyelenggara.required' => 'Penyelenggara lomba wajib diisi.',
            'tenggat.required' => 'Tenggat pendaftaran wajib diisi.',
            'biaya.required' => 'Biaya pendaftaran wajib diisi (isi 0 jika gratis).',
            'biaya.min' => 'Biaya pendaftaran tidak boleh bernilai negatif.',
            'tautan_daftar.required' => 'Tautan pendaftaran resmi wajib diisi.',
            'tautan_daftar.url' => 'Format tautan pendaftaran tidak valid.',
            'status_verifikasi.required' => 'Status verifikasi wajib ditentukan.',
            'deskripsi.required' => 'Deskripsi kompetisi wajib diisi.',
            'persyaratan.required' => 'Persyaratan & ketentuan delegasi wajib diisi.',
            'benefit.required' => 'Benefit & penghargaan wajib diisi.',
            'poster.image' => 'Pamflet lomba harus berupa file gambar.',
            'poster.mimes' => 'Format file pamflet harus berupa JPG, JPEG, atau PNG.',
            'poster.max' => 'Ukuran file pamflet maksimal 2 MB.',
            'poster.uploaded' => $this->uploadFailureMessage('poster', 'Pamflet lomba', 'maksimal 2 MB'),
            'buku_pedoman.file' => 'Buku panduan harus berupa file dokumen yang valid.',
            'buku_pedoman.mimes' => 'Format file buku panduan harus berupa PDF.',
            'buku_pedoman.max' => 'Ukuran file buku panduan maksimal 10 MB.',
            'buku_pedoman.uploaded' => $this->uploadFailureMessage('buku_pedoman', 'Buku panduan', 'maksimal 10 MB'),
        ];
    }
}
