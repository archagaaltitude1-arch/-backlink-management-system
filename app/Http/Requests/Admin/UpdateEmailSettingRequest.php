<?php

namespace App\Http\Requests\Admin;

use App\Support\MailSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmailSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActiveAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_enabled' => $this->boolean('is_enabled'),
            'clear_password' => $this->boolean('clear_password'),
            'mailer' => strtolower(trim((string) $this->input('mailer', 'smtp'))),
            'host' => trim((string) $this->input('host', '')),
            'encryption' => strtolower(trim((string) $this->input('encryption', ''))),
            'username' => trim((string) $this->input('username', '')),
            'from_address' => mb_strtolower(trim((string) $this->input('from_address', ''))),
            'from_name' => trim((string) $this->input('from_name', '')),
            'ehlo_domain' => trim((string) $this->input('ehlo_domain', '')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $smtpRequired = $this->boolean('is_enabled') && $this->input('mailer') === 'smtp';

        return [
            'is_enabled' => ['required', 'boolean'],
            'mailer' => ['required', 'string', Rule::in(array_keys(MailSettings::mailers()))],
            'host' => [$smtpRequired ? 'required' : 'nullable', 'string', 'max:255'],
            'port' => [$smtpRequired ? 'required' : 'nullable', 'integer', 'between:1,65535'],
            'encryption' => ['nullable', 'string', Rule::in(array_keys(MailSettings::encryptions()))],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'clear_password' => ['nullable', 'boolean'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
            'ehlo_domain' => ['nullable', 'string', 'max:255'],
        ];
    }
}
