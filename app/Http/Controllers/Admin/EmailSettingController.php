<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendTestEmailRequest;
use App\Http\Requests\Admin\UpdateEmailSettingRequest;
use App\Mail\TestConfigurationMail;
use App\Support\MailSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class EmailSettingController extends Controller
{
    public function edit(MailSettings $mailSettings): View
    {
        $record = $mailSettings->record();

        return view('admin.email-settings.edit', [
            'settings' => $record,
            'mailers' => MailSettings::mailers(),
            'encryptions' => MailSettings::encryptions(),
            'activeSummary' => $mailSettings->activeSummary($record->exists ? $record : null),
            'customerStats' => $mailSettings->customerEmailStats(),
        ]);
    }

    public function update(UpdateEmailSettingRequest $request, MailSettings $mailSettings): RedirectResponse
    {
        $record = $mailSettings->record();
        $data = $request->safe()->except(['password', 'clear_password']);
        $data['encryption'] = ($data['encryption'] ?? '') !== '' ? $data['encryption'] : null;

        $record->fill($data);

        if ($request->boolean('clear_password')) {
            $record->password = null;
        } elseif ($request->filled('password')) {
            $record->password = $request->string('password')->toString();
        }

        $record->save();
        $mailSettings->forget();

        if ($record->is_enabled) {
            $mailSettings->apply($record);
        }

        return redirect()
            ->route('admin.email-settings')
            ->with('success', $record->is_enabled
                ? 'Email settings saved and activated.'
                : 'Email settings saved. Application is currently using .env mail defaults.');
    }

    public function test(SendTestEmailRequest $request, MailSettings $mailSettings): RedirectResponse
    {
        $record = $mailSettings->record();

        if ($record->exists && $record->is_enabled) {
            $mailSettings->apply($record);
        }

        $recipient = $request->validated('recipient_email');
        $note = $request->validated('note');
        $mailer = (string) config('mail.default', 'log');
        $host = (string) (config('mail.mailers.smtp.host') ?? 'local');
        $port = config('mail.mailers.smtp.port');
        $hostLabel = $mailer === 'smtp' ? $host.($port ? ':'.$port : '') : $mailer;
        $triggeredBy = $request->user()?->name ?? 'Administrator';

        try {
            Mail::to($recipient)->send(new TestConfigurationMail(
                $recipient,
                $triggeredBy,
                $mailer,
                $hostLabel,
                filled($note) ? (string) $note : null,
            ));

            $message = 'Test email sent to '.$recipient.' via '.strtoupper($mailer).' ('.$hostLabel.').';

            if ($record->exists) {
                $record->forceFill([
                    'last_tested_at' => now(),
                    'last_test_status' => 'passed',
                    'last_test_recipient' => $recipient,
                    'last_test_message' => $message,
                ])->save();
                $mailSettings->forget();
            }

            return redirect()->route('admin.email-settings')->with('success', $message);
        } catch (Throwable $exception) {
            report($exception);

            $errorDetail = Str::limit(trim($exception->getMessage()) ?: 'Mail transport failed.', 500);

            if ($record->exists) {
                $record->forceFill([
                    'last_tested_at' => now(),
                    'last_test_status' => 'failed',
                    'last_test_recipient' => $recipient,
                    'last_test_message' => $errorDetail,
                ])->save();
                $mailSettings->forget();
            }

            return redirect()
                ->route('admin.email-settings')
                ->withInput($request->only(['recipient_email', 'note']))
                ->with('error', 'Test email failed: '.$errorDetail);
        }
    }
}
