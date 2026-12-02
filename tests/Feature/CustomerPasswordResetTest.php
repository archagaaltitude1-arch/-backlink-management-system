<?php

namespace Tests\Feature;

use App\Mail\PasswordResetCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_pages_use_the_public_reset_views(): void
    {
        $this->withHeader('X-Backlink-Spa', '1')
            ->get(route('password.request'))
            ->assertOk()
            ->assertJsonPath('view', 'auth.forgot-password');

        $this->withHeader('X-Backlink-Spa', '1')
            ->get(route('password.reset', ['token' => 'reset-token', 'email' => 'customer@example.test']))
            ->assertOk()
            ->assertJsonPath('view', 'auth.reset-password')
            ->assertJsonPath('data.token', 'reset-token')
            ->assertJsonPath('data.email', 'customer@example.test');
    }

    public function test_forgot_password_confirms_without_revealing_the_account(): void
    {
        Mail::fake();
        $headers = ['X-Backlink-Spa' => '1', 'Accept' => 'text/html, application/json'];
        $message = 'If an account matches that email, we sent a 6-digit code. Open that inbox, including spam.';

        $this->withHeaders($headers)
            ->from('/forgot-password')
            ->post(route('password.email'), ['email' => 'missing@example.test'])
            ->assertOk()
            ->assertJsonPath('redirect', '/forgot-password')
            ->assertJsonPath('flash.status', $message);

        Mail::assertNothingSent();

        $this->withHeaders($headers)
            ->get(route('password.request'))
            ->assertOk()
            ->assertJsonPath('data.reset.email', 'missing@example.test')
            ->assertJsonPath('data.reset.stage', 'code');

        $customer = User::factory()->create(['email' => 'customer@example.test', 'name' => 'Morgan Digital']);

        $this->withHeaders($headers)
            ->from('/forgot-password')
            ->post(route('password.email'), ['email' => $customer->email])
            ->assertOk()
            ->assertJsonPath('flash.status', $message);

        Mail::assertSent(PasswordResetCode::class, function (PasswordResetCode $mail) use ($customer): bool {
            $mail->assertSeeInHtml($mail->code);
            $mail->assertSeeInHtml('The BacklinkPro team');
            $mail->assertDontSeeInHtml('Laravel');
            $mail->assertDontSeeInHtml('localhost');
            $mail->assertSeeInText($mail->code);
            $mail->assertDontSeeInText('Laravel');

            return $mail->hasTo($customer->email) && $mail->name === $customer->name;
        });
    }

    public function test_customer_sets_a_new_password_after_the_reset_code_matches(): void
    {
        Mail::fake();
        $customer = User::factory()->create([
            'email' => 'customer@example.test',
            'password' => 'CustomerPass123!',
        ]);

        $this->from('/forgot-password')
            ->post(route('password.email'), ['email' => $customer->email])
            ->assertRedirect(route('password.request'));

        $code = $this->sentResetCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->from('/forgot-password')
            ->post(route('password.verify'), ['code' => $wrong])
            ->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('CustomerPass123!', $customer->fresh()->password));

        $this->from('/forgot-password')
            ->post(route('password.verify'), ['code' => $code])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Code confirmed. Choose a new password.');

        $this->from('/forgot-password')
            ->post(route('password.save'), [
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('auth.login'))
            ->assertSessionHas('status', 'Your password has been reset. You can sign in now.');

        $this->assertTrue(Hash::check('NewPassword123!', $customer->fresh()->password));
        $this->assertGuest();
    }

    public function test_resending_replaces_the_reset_code(): void
    {
        Mail::fake();
        $customer = User::factory()->create(['email' => 'customer@example.test']);

        $this->from('/forgot-password')->post(route('password.email'), ['email' => $customer->email]);
        $original = $this->sentResetCode();

        $this->from('/forgot-password')->post(route('password.resend'))->assertRedirect(route('password.request'));
        $replacement = $this->sentResetCode();

        $this->assertNotSame($original, $replacement);
        $this->from('/forgot-password')->post(route('password.verify'), ['code' => $original])->assertSessionHasErrors('code');
        $this->from('/forgot-password')->post(route('password.verify'), ['code' => $replacement])->assertRedirect(route('password.request'));
    }

    public function test_too_many_wrong_reset_codes_require_a_new_request(): void
    {
        Mail::fake();
        $customer = User::factory()->create([
            'email' => 'customer@example.test',
            'password' => 'CustomerPass123!',
        ]);

        $this->from('/forgot-password')->post(route('password.email'), ['email' => $customer->email]);
        $code = $this->sentResetCode();
        $wrong = $code === '999999' ? '888888' : '999999';

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->from('/forgot-password')->post(route('password.verify'), ['code' => $wrong])->assertSessionHasErrors('code');
        }

        $this->from('/forgot-password')
            ->post(route('password.verify'), ['code' => $wrong])
            ->assertSessionHasErrors(['code' => 'Too many incorrect codes. Request a new one.']);

        $this->withHeader('X-Backlink-Spa', '1')
            ->get(route('password.request'))
            ->assertOk()
            ->assertJsonPath('data.reset', null);
        $this->assertTrue(Hash::check('CustomerPass123!', $customer->fresh()->password));
    }

    public function test_an_admin_account_does_not_receive_a_customer_reset_code(): void
    {
        Mail::fake();
        $role = Role::query()->firstOrCreate(['role_name' => 'Admin'], ['permissions' => []]);
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'role_id' => $role->id,
            'account_type' => 'admin',
            'status' => 'active',
            'password' => 'CustomerPass123!',
        ]);

        $this->from('/forgot-password')
            ->post(route('password.email'), ['email' => $admin->email])
            ->assertRedirect(route('password.request'));

        Mail::assertNothingSent();
        $this->assertTrue(Hash::check('CustomerPass123!', $admin->fresh()->password));
    }

    private function sentResetCode(): string
    {
        $mail = Mail::sent(PasswordResetCode::class)->last();
        $this->assertInstanceOf(PasswordResetCode::class, $mail);

        return $mail->code;
    }

    public function test_reset_password_saves_the_new_password_and_returns_to_sign_in(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer@example.test',
            'password' => 'CustomerPass123!',
        ]);
        $token = Password::broker()->createToken($customer);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('auth.login'));

        $this->assertTrue(Hash::check('NewPassword123!', $customer->fresh()->password));
        $this->assertGuest();
    }

    public function test_public_reset_page_does_not_use_the_customer_workspace_shell(): void
    {
        config(['frontend.serve' => true]);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('id="root"', false)
            ->assertDontSee('Operations workspace', false)
            ->assertDontSee('>Guest<', false);
    }
}
