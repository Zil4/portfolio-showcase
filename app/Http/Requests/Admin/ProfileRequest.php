<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:64'],
            'headline' => ['required', 'string', 'max:80'],
            'subtitle' => ['required', 'string', 'max:48'],
            'bio_data' => ['required', 'string', 'max:300'],
            'bio_web' => ['required', 'string', 'max:300'],
            'bio_design' => ['required', 'string', 'max:300'],
            'about_title' => ['required', 'string', 'max:120'],
            'about' => ['required', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:100'],
            'location_short' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'whatsapp' => ['required', 'string', 'regex:/^[1-9][0-9]{7,14}$/', 'max:15'],
            'availability' => ['required', 'string', 'max:250'],
            'photo' => ['nullable', 'prohibited_if:remove_photo,1', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'cv' => ['nullable', 'prohibited_if:remove_cv,1', 'file', 'mimes:pdf', 'max:5120'],
            'remove_photo' => ['sometimes', 'boolean'],
            'remove_cv' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom ini wajib diisi.',
            'email.email' => 'Gunakan alamat email yang valid.',
            'whatsapp.regex' => 'Masukkan 8 sampai 15 digit termasuk kode negara, misalnya 628123456789.',
            'photo.prohibited_if' => 'Pilih unggah foto atau kembalikan foto awal.',
            'cv.prohibited_if' => 'Pilih unggah atau hapus CV.',
            'photo.*' => 'Gunakan foto JPG, PNG atau WebP maksimal 2 MB.',
            'cv.*' => 'Gunakan dokumen PDF maksimal 5 MB.',
        ];
    }
}
