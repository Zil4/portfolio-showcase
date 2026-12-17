<?php

namespace App\Http\Requests\Admin;

use App\Models\HistoryEntry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HistoryRequest extends FormRequest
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
            'kind' => ['required', 'string', Rule::in(array_keys(HistoryEntry::KINDS))],
            'organization' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:150'],
            'period' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:2000'],
            'gpa' => ['nullable', 'numeric', 'between:0,4', 'decimal:0,2'],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
            'is_visible' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $gpa = $this->input('gpa');
        if ($this->input('kind') !== 'education') {
            $this->merge(['gpa' => null]);
        } elseif (is_string($gpa)) {
            $this->merge(['gpa' => str_replace(',', '.', $gpa)]);
        }
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom ini wajib diisi.',
            'gpa.*' => 'Masukkan IPK antara 0 dan 4 dengan maksimal dua angka desimal.',
            'sort_order.*' => 'Gunakan angka bulat dari 0 sampai 9999.',
            'max.string' => 'Gunakan maksimal :max karakter.',
        ];
    }
}
