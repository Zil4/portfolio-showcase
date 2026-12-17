<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CertificateRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:180'],
            'issuer' => ['required', 'string', 'max:120'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'verification_url' => ['nullable', 'url:https', 'max:2048'],
            'is_visible' => ['required', 'boolean'],
            'document' => ['nullable', 'prohibited_if:remove_document,1', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'remove_document' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.*' => 'Isi judul hingga 180 karakter.',
            'issuer.*' => 'Isi nama penerbit hingga 120 karakter.',
            'year.*' => 'Gunakan tahun antara 1900 dan 2100.',
            'verification_url.*' => 'Gunakan tautan verifikasi HTTPS yang valid.',
            'document.prohibited_if' => 'Pilih unggah dokumen baru atau hapus dokumen lama.',
            'document.*' => 'Pilih PDF, JPG, PNG atau WebP hingga 5 MB.',
            'is_visible.*' => 'Pilih status publikasi.',
        ];
    }
}
