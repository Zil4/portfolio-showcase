<?php

namespace App\Http\Requests\Admin;

use App\Models\Profile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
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
            'site_title' => ['nullable', 'string', 'max:100'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'social_links' => ['sometimes', 'array:'.implode(',', array_keys(Profile::SOCIALS))],
            'social_links.*' => ['nullable', 'url:https', 'max:500'],
            'favicon' => ['nullable', 'prohibited_if:remove_favicon,1', 'image', 'mimes:png', 'dimensions:ratio=1/1,min_width=32', 'max:512'],
            'share_image' => ['nullable', 'prohibited_if:remove_share_image,1', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'remove_favicon' => ['sometimes', 'boolean'],
            'remove_share_image' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'site_title.*' => 'Judul situs maksimal 100 karakter.',
            'meta_description.*' => 'Deskripsi maksimal 255 karakter.',
            'social_links.*.url' => 'Gunakan URL media sosial lengkap dengan https://.',
            'favicon.prohibited_if' => 'Pilih unggah favicon atau pulihkan ikon awal.',
            'favicon.*' => 'Gunakan PNG persegi minimal 32 × 32 piksel, hingga 512 KB.',
            'share_image.prohibited_if' => 'Pilih unggah gambar atau pulihkan gambar awal.',
            'share_image.*' => 'Gunakan JPG atau PNG maksimal 2 MB.',
        ];
    }
}
