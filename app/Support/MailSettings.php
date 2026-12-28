<?php

namespace App\Support;

use App\Models\CouponEmailLog;
use App\Models\EmailSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Testing\Fakes\MailFake;
use Throwable;

class MailSettings
{
    private const CACHE_KEY = 'email-settings.runtime.v1';

    /**
     * @return array<string, string>
     */
    public static function mailers(): array
    {
        return [
            'smtp' => 'SMTP',
            'sendmail' => 'Sendmail',
            'log' => 'Log (storage/logs)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function encryptions(): array
    {
        return [
            'tls' => 'TLS (STARTTLS)',
            'ssl' => 'SSL (SMTPS)',
            '' => 'None',
        ];
    }

    public function stored(): ?EmailSetting
    {
        try {
            if (! Schema::hasTable('email_settings')) {
                return null;
            }

            return EmailSetting::query()->first();
        } catch (Throwable) {
            return null;
        }
    }

    public function record(): EmailSetting
    {
        $stored = $this->stored();

        if ($stored !== null) {
            return $stored;
        }

        $scheme = config('mail.mailers.smtp.scheme');
        $encryption = match ($scheme) {
            'smtps' => 'ssl',
            'smtp' => 'tls',
            default => '',
        };

        return new EmailSetting([
            'is_enabled' => false,
            'mailer' => in_array((string) config('mail.default'), array_keys(self::mailers()), true)
                ? (string) config('mail.default')
                : 'smtp',
            'host' => (string) (config('mail.mailers.smtp.host') ?? ''),
            'port' => is_numeric(config('mail.mailers.smtp.port')) ? (int) config('mail.mailers.smtp.port') : 587,
            'encryption' => $encryption,
            'username' => (string) (config('mail.mailers.smtp.username') ?? ''),
            'from_address' => (string) (config('mail.from.address') ?? ''),
            'from_name' => (string) (config('mail.from.name') ?? config('app.name', 'LinksBee')),
            'ehlo_domain' => (string) (config('mail.mailers.smtp.local_domain') ?? ''),
        ]);
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function applyIfConfigured(): void
    {
        try {
            $raw = $this->cachedRawAttributes();

            if ($raw === null || ! (bool) ($raw['is_enabled'] ?? false)) {
                return;
            }

            $setting = new EmailSetting;
            $setting->setRawAttributes($raw, true);
            $setting->exists = true;

            $this->apply($setting);
        } catch (Throwable) {
            // Leave environment configuration untouched if database or cache is unavailable during boot.
        }
    }

    public function apply(EmailSetting $setting): void
    {
        $mailer = in_array((string) $setting->mailer, array_keys(self::mailers()), true)
            ? (string) $setting->mailer
            : 'smtp';

        $scheme = match ($setting->encryption) {
            'tls' => 'smtp',
            'ssl' => 'smtps',
            default => null,
        };

        $updates = [
            'mail.default' => $mailer,
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.host' => $setting->host ?: config('mail.mailers.smtp.host'),
            'mail.mailers.smtp.port' => $setting->port ?: config('mail.mailers.smtp.port'),
            'mail.mailers.smtp.username' => $setting->username !== '' ? $setting->username : null,
            'mail.mailers.smtp.local_domain' => $setting->ehlo_domain ?: parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST),
        ];

        if ($setting->hasPassword()) {
            $updates['mail.mailers.smtp.password'] = $setting->password;
        } elseif ($setting->exists) {
            $updates['mail.mailers.smtp.password'] = null;
        }

        if (filled($setting->from_address)) {
            $updates['mail.from.address'] = $setting->from_address;
        }

        if (filled($setting->from_name)) {
            $updates['mail.from.name'] = $setting->from_name;
        }

        config($updates);

        if (! Mail::getFacadeRoot() instanceof MailFake) {
            Mail::purge($mailer);
            if ($mailer !== 'smtp') {
                Mail::purge('smtp');
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function activeSummary(?EmailSetting $stored = null): array
    {
        $stored ??= $this->stored();
        $usingDatabase = $stored !== null && $stored->is_enabled;

        return [
            'source' => $usingDatabase ? 'Database settings' : 'Environment (.env)',
            'usingDatabase' => $usingDatabase,
            'mailer' => (string) config('mail.default', 'log'),
            'host' => (string) (config('mail.mailers.smtp.host') ?? '—'),
            'port' => config('mail.mailers.smtp.port') ?? '—',
            'scheme' => (string) (config('mail.mailers.smtp.scheme') ?? 'none'),
            'username' => (string) (config('mail.mailers.smtp.username') ?? '—'),
            'hasPassword' => $usingDatabase ? $stored->hasPassword() : filled(config('mail.mailers.smtp.password')),
            'fromAddress' => (string) (config('mail.from.address') ?? '—'),
            'fromName' => (string) (config('mail.from.name') ?? '—'),
        ];
    }

    /**
     * @return array{totalCustomers: int, verifiedEmails: int, unverifiedEmails: int, welcomeSent: int, welcomePending: int, couponEmailLogs: int}
     */
    public function customerEmailStats(): array
    {
        $customers = User::query()->whereHas('role', fn ($query) => $query->where('role_name', 'Customer'));
        $total = (clone $customers)->count();
        $verified = (clone $customers)->whereNotNull('email_verified_at')->count();
        $welcomeSent = (clone $customers)->whereNotNull('welcome_email_sent_at')->count();

        return [
            'totalCustomers' => $total,
            'verifiedEmails' => $verified,
            'unverifiedEmails' => max(0, $total - $verified),
            'welcomeSent' => $welcomeSent,
            'welcomePending' => max(0, $total - $welcomeSent),
            'couponEmailLogs' => Schema::hasTable('coupon_email_logs') ? CouponEmailLog::query()->count() : 0,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function cachedRawAttributes(): ?array
    {
        $cached = Cache::remember(self::CACHE_KEY, 3600, function (): array {
            if (! Schema::hasTable('email_settings')) {
                return ['__empty' => true];
            }

            $record = EmailSetting::query()->first();

            if ($record === null) {
                return ['__empty' => true];
            }

            return $record->getAttributes();
        });

        if (! is_array($cached) || ($cached['__empty'] ?? false) === true) {
            return null;
        }

        return $cached;
    }
}
