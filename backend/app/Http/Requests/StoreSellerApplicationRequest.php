<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSellerApplicationRequest extends FormRequest
{
    /** Saat validasi gagal, input ini TIDAK ikut disimpan ke session (old input). */
    protected $dontFlash = ['password', 'password_confirmation', 'nik', 'bank_account_number'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nik'                 => ['required', 'digits:16'],
            // 'image' + 'mimes' memeriksa isi file, bukan hanya ekstensi. Maks 4 MB (batas DB 5 MB).
            'ktp_photo'           => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
            'bank_name'           => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'digits_between:6,20'],
            'bank_account_holder' => ['required', 'string', 'max:100', "regex:/^[\\pL\\s.,'\\-]+$/u"],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.required'                    => 'NIK wajib diisi.',
            'nik.digits'                      => 'NIK harus 16 digit angka.',
            'ktp_photo.required'              => 'Foto KTP wajib diunggah.',
            'ktp_photo.image'                 => 'File harus berupa gambar.',
            'ktp_photo.mimes'                 => 'Foto KTP harus berformat JPG atau PNG.',
            'ktp_photo.max'                   => 'Ukuran foto KTP maksimal 4 MB.',
            'bank_name.required'              => 'Nama bank wajib diisi.',
            'bank_account_number.required'    => 'Nomor rekening wajib diisi.',
            'bank_account_number.digits_between' => 'Nomor rekening harus 6-20 digit angka.',
            'bank_account_holder.required'    => 'Nama pemilik rekening wajib diisi.',
            'bank_account_holder.regex'       => 'Nama pemilik rekening hanya boleh berisi huruf dan tanda baca nama.',
        ];
    }
}
