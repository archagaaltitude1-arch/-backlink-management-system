<?php

namespace Tests\Feature;

use App\Mail\TestConfigurationMail;
use App\Models\EmailSetting;
use App\Models\ErrorLog;
use App\Models\Role;
use App\Models\User;
use App\Support\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class EmailSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_customer_cannot_access_email_settings(): void
    {
        $this->get(route('admin.email-settings'))->assertRedirect(route('login'));
        $this->put(route('admin.email-settings.update'), [])->assertRedirect(route('login'));
        $this->post(route('admin.email-settings.test'), [])->assertRedirect(route('login'));

        $customer = $this->customer();
        $this->actingAs($customer)->get(route('admin.email-settings'))->assertRedirect(route('login'));
        $this->actingAs($customer)->put(route('admin.email-settings.update'), [])->assertRedirect(route('login'));
        $this->actingAs($customer)->post(route('admin.email-settings.test'), [])->assertRedirect(route('login'));
    }

    public function test_admin_can_save_encrypted_email_settings_and_apply_runtime_config(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.email-settings'))
            ->assertOk()
            ->assertSee('Email Settings')
            ->assertSee('Error Logs')
            ->assertSee('Customer email data storage');

        $this->actingAs($admin)
            ->put(route('admin.email-settings.update'), [
                'is_enabled' => '1',
                'mailer' => 'smtp',
                'host' => 'smtp.linksbee.test',
                'port' => 587,
                'encryption' => 'tls',
                'username' => 'no-reply@linksbee.test',
                'password' => 'super-secret-smtp-pass',
                'from_address' => 'No-Reply@LinksBee.Test',
                'from_name' => 'LinksBee Mailer',
                'ehlo_domain' => 'linksbee.test',
            ])
            ->assertRedirect(route('admin.email-settings'))
            ->assertSessionHas('success');

        $record = EmailSetting::query()->firstOrFail();
        $this->assertTrue($record->is_enabled);
        $this->assertSame('smtp', $record->mailer);
        $this->assertSame('smtp.linksbee.test', $record->host);
        $this->assertSame(587, $record->port);
        $this->assertSame('tls', $record->encryption);
        $this->assertSame('no-reply@linksbee.test', $record->from_address);
        $this->assertSame('super-secret-smtp-pass', $record->password);

        $rawPassword = DB::table('email_settings')->where('id', $record->id)->value('password');
        $this->assertIsString($rawPassword);
        $this->assertNotSame('super-secret-smtp-pass', $rawPassword);

        // Blank password keeps existing saved secret.
        $this->actingAs($admin)
            ->put(route('admin.email-settings.update'), [
                'is_enabled' => '1',
                'mailer' => 'smtp',
                'host' => 'smtp2.linksbee.test',
                'port' => 465,
                'encryption' => 'ssl',
                'username' => 'no-reply@linksbee.test',
                'password' => '',
                'from_address' => 'no-reply@linksbee.test',
                'from_name' => 'LinksBee Mailer',
                'ehlo_domain' => 'linksbee.test',
            ])
            ->assertRedirect(route('admin.email-settings'));

        $record->refresh();
        $this->assertSame('super-secret-smtp-pass', $record->password);
        $this->assertSame('smtp2.linksbee.test', $record->host);
        $this->assertSame(465, $record->port);

        app(MailSettings::class)->forget();
        app(MailSettings::class)->applyIfConfigured();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('smtp2.linksbee.test', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('super-secret-smtp-pass', config('mail.mailers.smtp.password'));
        $this->assertSame('no-reply@linksbee.test', config('mail.from.address'));
        $this->assertSame('LinksBee Mailer', config('mail.from.name'));

        // Clear password removes stored secret.
        $this->actingAs($admin)
            ->put(route('admin.email-settings.update'), [
                'is_enabled' => '1',
                'mailer' => 'smtp',
                'host' => 'smtp2.linksbee.test',
                'port' => 465,
                'encryption' => 'ssl',
                'username' => 'no-reply@linksbee.test',
                'clear_password' => '1',
                'from_address' => 'no-reply@linksbee.test',
                'from_name' => 'LinksBee Mailer',
            ])
            ->assertRedirect(route('admin.email-settings'));

        $this->assertFalse($record->fresh()->hasPassword());
    }

    public function test_admin_can_send_a_test_email_and_record_passed_status(): void
    {
        Mail::fake();
        $admin = $this->admin();

        EmailSetting::query()->create([
            'is_enabled' => true,
            'mailer' => 'smtp',
            'host' => 'smtp.linksbee.test',
            'port' => 587,
            'encryption' => 'tls',
            'from_address' => 'no-reply@linksbee.test',
            'from_name' => 'LinksBee',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.email-settings.test'), [
                'recipient_email' => 'QA.Check@Example.Test',
                'note' => 'Verifying production SMTP transport.',
            ])
            ->assertRedirect(route('admin.email-settings'))
            ->assertSessionHas('success');

        Mail::assertSent(TestConfigurationMail::class, function (TestConfigurationMail $mail): bool {
            return $mail->hasTo('qa.check@example.test')
                && $mail->note === 'Verifying production SMTP transport.';
        });

        $record = EmailSetting::query()->firstOrFail();
        $this->assertSame('passed', $record->last_test_status);
        $this->assertSame('qa.check@example.test', $record->last_test_recipient);
        $this->assertNotNull($record->last_tested_at);
    }

    public function test_failed_test_email_records_failure_and_captures_mail_error_log(): void
    {
        $admin = $this->admin();

        EmailSetting::query()->create([
            'is_enabled' => true,
            'mailer' => 'smtp',
            'host' => 'smtp.linksbee.test',
            'port' => 587,
            'encryption' => 'tls',
            'from_address' => 'no-reply@linksbee.test',
            'from_name' => 'LinksBee',
        ]);

        Mail::shouldReceive('getFacadeRoot')->andReturn(new \stdClass);
        Mail::shouldReceive('purge')->andReturnNull();
        Mail::shouldReceive('to')
            ->once()
            ->with('broken@example.test')
            ->andThrow(new RuntimeException('SMTP authentication failed: 535 Incorrect authentication data'));

        $this->actingAs($admin)
            ->post(route('admin.email-settings.test'), [
                'recipient_email' => 'broken@example.test',
            ])
            ->assertRedirect(route('admin.email-settings'))
            ->assertSessionHas('error');

        $record = EmailSetting::query()->firstOrFail();
        $this->assertSame('failed', $record->last_test_status);
        $this->assertStringContainsString('535 Incorrect authentication data', (string) $record->last_test_message);

        $errorLog = ErrorLog::query()->latest('id')->first();
        $this->assertNotNull($errorLog);
        $this->assertSame('mail', $errorLog->source);
        $this->assertStringContainsString('535 Incorrect authentication data', $errorLog->message);
    }

    public function test_customer_emails_are_normalized_and_email_status_is_visible_on_customer_show(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'name' => 'Jamie Buyer',
                'email' => '  Jamie.Buyer@Example.Test  ',
                'password' => 'StrongPass123!',
                'status' => 'active',
            ])
            ->assertRedirect();

        $customer = User::query()->where('email', 'jamie.buyer@example.test')->firstOrFail();
        $customer->forceFill([
            'email_verified_at' => now(),
            'welcome_email_sent_at' => now(),
        ])->save();

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('jamie.buyer@example.test')
            ->assertSee('Email verification')
            ->assertSee('Verified')
            ->assertSee('Welcome email')
            ->assertSee('Sent');

        $this->actingAs($customer)
            ->patch(route('customer.profile.update'), [
                'name' => 'Jamie Buyer',
                'email' => '  Updated.Jamie@Example.Test ',
                'phone' => '+1 555 0100',
            ])
            ->assertRedirect();

        $this->assertSame('updated.jamie@example.test', $customer->fresh()->email);
    }

    private function admin(): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Admin'], ['permissions' => []]);

        return User::query()->firstOrCreate(['email' => 'avery@example.test'], [
            'name' => 'Avery Admin',
            'password' => 'password-1',
            'role_id' => $role->id,
            'status' => 'active',
            'account_type' => 'admin',
        ]);
    }

    private function customer(): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Customer'], ['permissions' => []]);

        return User::query()->firstOrCreate(['email' => 'casey@example.test'], [
            'name' => 'Casey Customer',
            'password' => 'password-1',
            'role_id' => $role->id,
            'status' => 'active',
            'account_type' => 'customer',
        ]);
    }
}
