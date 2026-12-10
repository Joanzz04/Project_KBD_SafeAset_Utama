<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSellerApplicationRequest extends FormRequest
{
    protected $dontFlash = ['password', 'password_confirmation', 'nik', 'bank_account_number'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nik'                 => ['required', 'digits:16'],
            'ktp_photo'           => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
            'bank_name'           => [
                'required', 
                'string', 
                'max:100',
                // Aturan ketat: Hanya bank ini yang boleh masuk
                'in:BRI (Bank Rakyat Indonesia),Bank Mandiri,BNI (Bank Negara Indonesia),BTN (Bank Tabungan Negara),BCA (Bank Central Asia),Bank CIMB Niaga,Bank Danamon,Bank Permata,Bank Mega,Allo Bank'
            ],
            'bank_account_number' => ['required', 'digits_between:6,20'],
            'bank_account_holder' => ['required', 'string', 'max:100', "regex:/^[\\pL\\s.,'\\-]+$/u"],
                        // Wajib mencentang persetujuan Syarat & Ketentuan Penjual.
            'terms_accepted'      => ['accepted'],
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
            'bank_name.in'                    => 'Nama bank tidak valid. Silakan pilih dari daftar yang tersedia.',
            'bank_account_number.required'    => 'Nomor rekening wajib diisi.',
            'bank_account_number.digits_between' => 'Nomor rekening harus 6-20 digit angka.',
            'bank_account_holder.required'    => 'Nama pemilik rekening wajib diisi.',
            'bank_account_holder.regex'       => 'Nama pemilik rekening hanya boleh berisi huruf dan tanda baca nama.',
            'terms_accepted.accepted'         => 'Anda harus menyetujui Syarat & Ketentuan Penjual untuk melanjutkan.',
        ];
    }
}