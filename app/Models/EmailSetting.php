<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'is_enabled',
    'mailer',
    'host',
    'port',
    'encryption',
    'username',
    'password',
    'from_address',
    'from_name',
    'ehlo_domain',
    'last_tested_at',
    'last_test_status',
    'last_test_recipient',
    'last_test_message',
])]
#[Hidden(['password'])]
class EmailSetting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'port' => 'integer',
            'password' => 'encrypted',
            'last_tested_at' => 'datetime',
        ];
    }

    public function hasPassword(): bool
    {
        return filled($this->getRawOriginal('password'));
    }
}
