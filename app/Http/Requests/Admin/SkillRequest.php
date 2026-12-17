<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SkillRequest extends FormRequest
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
        $skill = $this->route('skill');
        $icons = [...array_keys(config('portfolio.tools')), 'upload'];
        if ($skill?->hasUpload()) {
            $icons[] = 'keep';
        }

        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('skills')->ignore($skill)],
            'description' => ['required', 'string', 'max:350'],
            'icon' => ['required', 'string', Rule::in($icons)],
            'upload' => ['required_if:icon,upload', 'prohibited_unless:icon,upload', 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
            'is_visible' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.*' => 'Gunakan nama unik sepanjang 1 sampai 60 karakter.',
            'description.*' => 'Tulis deskripsi maksimal 350 karakter.',
            'icon.*' => 'Pilih salah satu logo.',
            'upload.prohibited_unless' => 'Pilih opsi unggah untuk memakai file baru.',
            'upload.*' => 'Pilih file PNG, JPG atau WebP hingga 1 MB.',
            'sort_order.*' => 'Gunakan nomor urut 0 sampai 9999.',
            'is_visible.*' => 'Pilih status tampilan.',
        ];
    }
}
