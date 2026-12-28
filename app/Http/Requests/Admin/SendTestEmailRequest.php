<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendTestEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActiveAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'recipient_email' => mb_strtolower(trim((string) $this->input('recipient_email', ''))),
            'note' => trim((string) $this->input('note', '')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient_email' => ['required', 'email', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
