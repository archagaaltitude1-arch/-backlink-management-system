<?php

namespace Tests\Feature;

use App\Models\ErrorLog;
use App\Models\Role;
use App\Models\User;
use App\Support\ErrorLogCollector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ErrorLogCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_customer_cannot_access_error_logs(): void
    {
        $this->get(route('admin.error-logs'))->assertRedirect(route('login'));

        $this->actingAs($this->customer())
            ->get(route('admin.error-logs'))
            ->assertRedirect(route('login'));
    }

    public function test_reported_exceptions_are_collected_with_sensitive_context_redacted(): void
    {
        report(new RuntimeException('Order fulfillment gateway timeout'));

        $reported = ErrorLog::query()->latest('id')->first();
        $this->assertNotNull($reported);
        $this->assertSame('error', $reported->level);
        $this->assertSame(RuntimeException::class, $reported->exception_class);
        $this->assertSame('Order fulfillment gateway timeout', $reported->message);

        $manual = app(ErrorLogCollector::class)->capture(
            new RuntimeException('SMTP connection refused on port 587'),
            context: [
                'recipient' => 'customer@example.test',
                'password' => 'do-not-store',
                'api_key' => 'sk-secret-123',
            ],
        );

        $this->assertNotNull($manual);
        $this->assertSame('mail', $manual->source);
        $this->assertSame('customer@example.test', $manual->context['recipient'] ?? null);
        $this->assertSame('[REDACTED]', $manual->context['password'] ?? null);
        $this->assertSame('[REDACTED]', $manual->context['api_key'] ?? null);
    }

    public function test_admin_can_filter_resolve_reopen_and_clear_collected_error_logs(): void
    {
        $admin = $this->admin();

        $mailLog = ErrorLog::query()->create([
            'level' => 'error',
            'source' => 'mail',
            'exception_class' => RuntimeException::class,
            'message' => 'SMTP handshake timeout',
        ]);

        $httpLog = ErrorLog::query()->create([
            'level' => 'critical',
            'source' => 'http',
            'exception_class' => RuntimeException::class,
            'message' => 'Checkout controller crashed',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.error-logs', ['source' => 'mail']))
            ->assertOk()
            ->assertSee('SMTP handshake timeout')
            ->assertDontSee('Checkout controller crashed');

        $this->actingAs($admin)
            ->patch(route('admin.error-logs.resolve', $mailLog))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($mailLog->fresh()->isResolved());

        $this->actingAs($admin)
            ->patch(route('admin.error-logs.reopen', $mailLog))
            ->assertRedirect();

        $this->assertFalse($mailLog->fresh()->isResolved());

        $this->actingAs($admin)->patch(route('admin.error-logs.resolve', $mailLog));

        $this->actingAs($admin)
            ->post(route('admin.error-logs.clear-resolved'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('error_logs', ['id' => $mailLog->id]);
        $this->assertDatabaseHas('error_logs', ['id' => $httpLog->id]);

        $this->actingAs($admin)
            ->delete(route('admin.error-logs.destroy', $httpLog))
            ->assertRedirect();

        $this->assertDatabaseCount('error_logs', 0);

        ErrorLog::query()->create([
            'level' => 'error',
            'source' => 'application',
            'message' => 'Transient error',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.error-logs.clear-all'))
            ->assertRedirect();

        $this->assertDatabaseCount('error_logs', 0);
    }

    public function test_admin_can_browse_download_and_clear_laravel_log_files_safely(): void
    {
        $admin = $this->admin();
        $filename = 'phpunit-error-log-test.log';
        $path = storage_path('logs'.DIRECTORY_SEPARATOR.$filename);

        file_put_contents($path, implode("\n", [
            '[2026-12-28 10:00:00] production.INFO: Boot completed',
            '[2026-12-28 10:05:12] production.ERROR: SMTP connection failed {"host":"mail.example.test"}',
            '#0 /var/www/app/Mail/Test.php(12): send()',
        ])."\n");

        try {
            $this->actingAs($admin)
                ->get(route('admin.error-logs', ['tab' => 'files', 'file' => $filename, 'level' => 'error']))
                ->assertOk()
                ->assertSee('SMTP connection failed')
                ->assertDontSee('Boot completed');

            $this->actingAs($admin)
                ->get(route('admin.error-logs.files.download', ['file' => $filename]))
                ->assertOk()
                ->assertHeader('content-disposition', 'attachment; filename='.$filename);

            // Prevent path traversal outside storage/logs.
            $this->actingAs($admin)
                ->get(route('admin.error-logs.files.download', ['file' => '../../.env']))
                ->assertNotFound();

            $this->actingAs($admin)
                ->delete(route('admin.error-logs.files.clear'), ['file' => $filename])
                ->assertRedirect(route('admin.error-logs', ['tab' => 'files', 'file' => $filename]))
                ->assertSessionHas('success');

            $this->assertSame('', file_get_contents($path));
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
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
