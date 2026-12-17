<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('home').'#contact-form';
    }

    public function messages(): array
    {
        return [
            'name.*' => 'Isi nama Anda hingga 100 karakter.',
            'email.*' => 'Gunakan alamat email yang valid.',
            'message.*' => 'Isi pesan Anda hingga 2.000 karakter.',
        ];
    }
}
