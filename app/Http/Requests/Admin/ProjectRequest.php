<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:120'],
            'field' => ['required', 'string', 'max:200'],
            'disciplines' => ['required', 'array', 'list', 'min:1'],
            'disciplines.*' => ['required', 'string', 'distinct', Rule::in(array_keys(config('portfolio.fields')))],
            'sections' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'sections.*' => ['array:heading,text'],
            'sections.*.heading' => ['required', 'string', 'max:160'],
            'sections.*.text' => ['required', 'string', 'max:5000'],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
            'is_published' => ['required', 'boolean'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Lengkapi bagian :attribute.',
            'disciplines.required' => 'Pilih minimal satu bidang.',
            'sections.required' => 'Tambahkan minimal satu bagian studi kasus.',
            'sections.*.heading.required' => 'Lengkapi judul setiap bagian.',
            'sections.*.text.required' => 'Lengkapi isi setiap bagian.',
            'cover.*' => 'Pilih gambar JPG, PNG atau WebP maksimal 2 MB.',
            'sort_order.*' => 'Nomor urut harus berupa angka 0 sampai 9999.',
        ];
    }
}
