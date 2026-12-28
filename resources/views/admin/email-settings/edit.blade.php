@extends('layouts.admin')

@section('title', 'Email Settings')

@section('content')
    @php
        $input = 'mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-3 text-sm text-navy outline-none placeholder:text-navy/40 focus:border-brand focus:ring-2 focus:ring-brand/30';
        $isEnabled = old('is_enabled', $settings->is_enabled ? '1' : '0');
        $selectedMailer = old('mailer', $settings->mailer ?: 'smtp');
        $selectedEncryption = old('encryption', $settings->encryption ?? '');
    @endphp

    <div class="w-full space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold tracking-wider text-brand uppercase">Settings</p>
                <h1 class="mt-2 text-2xl font-semibold">Email Settings</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-navy/70">Configure SMTP delivery, sender identity, and run live test emails. Passwords are stored encrypted in the database.</p>
            </div>
            <a href="{{ route('admin.error-logs', ['source' => 'mail']) }}" class="btn-outline">View mail error logs</a>
        </section>

        @include('admin.niches.partials.alerts')

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Active source</p>
                <p class="mt-3 text-base font-semibold">{{ $activeSummary['source'] }}</p>
                <p class="mt-1 text-xs text-navy/55">Mailer: {{ strtoupper($activeSummary['mailer']) }}</p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">SMTP endpoint</p>
                <p class="mt-3 truncate text-base font-semibold" title="{{ $activeSummary['host'] }}:{{ $activeSummary['port'] }}">{{ $activeSummary['host'] }}:{{ $activeSummary['port'] }}</p>
                <p class="mt-1 text-xs text-navy/55">Scheme: {{ $activeSummary['scheme'] ?: 'none' }} · Password: {{ $activeSummary['hasPassword'] ? 'Configured' : 'Not set' }}</p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Last test</p>
                <p class="mt-3">
                    @if ($settings->last_test_status === 'passed')
                        <span class="badge bg-emerald-50 text-emerald-700">Passed</span>
                    @elseif ($settings->last_test_status === 'failed')
                        <span class="badge bg-red-50 text-red-700">Failed</span>
                    @else
                        <span class="badge bg-canvas text-navy/70">Not tested yet</span>
                    @endif
                </p>
                <p class="mt-1.5 text-xs text-navy/55">
                    {{ $settings->last_tested_at ? $settings->last_tested_at->format('M j, Y g:i A') : 'Send a test below' }}
                </p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Customer emails</p>
                <p class="mt-3 font-display text-2xl font-semibold tabular-nums">{{ $customerStats['verifiedEmails'] }} / {{ $customerStats['totalCustomers'] }}</p>
                <p class="mt-1 text-xs text-navy/55">Verified · {{ $customerStats['welcomeSent'] }} welcome sent</p>
            </article>
        </section>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)]">
            <form method="POST" action="{{ route('admin.email-settings.update') }}" class="panel space-y-5 p-6 sm:p-8">
                @csrf
                @method('PUT')

                <div>
                    <h2 class="text-lg font-semibold">Mail transport configuration</h2>
                    <p class="mt-1 text-sm text-navy/60">Enable database configuration to override your <code class="rounded bg-canvas px-1.5 py-0.5 text-xs">.env</code> mail settings at runtime without editing server files.</p>
                </div>

                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-navy/10 bg-canvas/60 p-4">
                    <input type="hidden" name="is_enabled" value="0">
                    <input
                        id="is_enabled"
                        name="is_enabled"
                        type="checkbox"
                        value="1"
                        @checked((string) $isEnabled === '1')
                        class="mt-0.5 h-4 w-4 rounded border-navy/30 text-brand focus:ring-brand"
                    >
                    <span class="min-w-0 text-sm">
                        <span class="block font-semibold text-navy">Use database email configuration</span>
                        <span class="mt-0.5 block text-navy/65">When unchecked, Laravel uses the mail credentials defined in <code class="text-xs">.env</code>.</span>
                    </span>
                </label>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="mailer" class="text-sm font-medium">Mailer driver</label>
                        <select id="mailer" name="mailer" class="{{ $input }}">
                            @foreach ($mailers as $value => $label)
                                <option value="{{ $value }}" @selected($selectedMailer === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('mailer') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="encryption" class="text-sm font-medium">Encryption</label>
                        <select id="encryption" name="encryption" class="{{ $input }}">
                            @foreach ($encryptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) $selectedEncryption === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('encryption') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="host" class="text-sm font-medium">SMTP host</label>
                        <input id="host" name="host" type="text" value="{{ old('host', $settings->host) }}" maxlength="255" placeholder="mail.yourdomain.com" class="{{ $input }}">
                        @error('host') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="port" class="text-sm font-medium">SMTP port</label>
                        <input id="port" name="port" type="number" min="1" max="65535" value="{{ old('port', $settings->port ?: 587) }}" placeholder="587" class="{{ $input }}">
                        @error('port') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="username" class="text-sm font-medium">SMTP username</label>
                        <input id="username" name="username" type="text" value="{{ old('username', $settings->username) }}" maxlength="255" autocomplete="off" placeholder="no-reply@linksbee.io" class="{{ $input }}">
                        @error('username') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label for="password" class="text-sm font-medium">SMTP password</label>
                            @if ($settings->hasPassword())
                                <span class="badge bg-emerald-50 text-emerald-700">Saved (encrypted)</span>
                            @endif
                        </div>
                        <input id="password" name="password" type="password" value="" maxlength="255" autocomplete="new-password" placeholder="{{ $settings->hasPassword() ? 'Leave blank to keep saved password' : 'Enter SMTP password' }}" class="{{ $input }}">
                        @error('password') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                        @if ($settings->hasPassword())
                            <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-navy/70">
                                <input type="checkbox" name="clear_password" value="1" class="h-3.5 w-3.5 rounded border-navy/30 text-brand focus:ring-brand">
                                <span>Clear saved password</span>
                            </label>
                        @endif
                    </div>

                    <div>
                        <label for="from_address" class="text-sm font-medium">From email address</label>
                        <input id="from_address" name="from_address" type="email" value="{{ old('from_address', $settings->from_address) }}" required maxlength="255" placeholder="no-reply@linksbee.io" class="{{ $input }}">
                        @error('from_address') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="from_name" class="text-sm font-medium">From name</label>
                        <input id="from_name" name="from_name" type="text" value="{{ old('from_name', $settings->from_name) }}" required maxlength="255" placeholder="LinksBee" class="{{ $input }}">
                        @error('from_name') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="ehlo_domain" class="text-sm font-medium">EHLO / Local domain <span class="font-normal text-navy/50">(optional)</span></label>
                        <input id="ehlo_domain" name="ehlo_domain" type="text" value="{{ old('ehlo_domain', $settings->ehlo_domain) }}" maxlength="255" placeholder="linksbee.io" class="{{ $input }}">
                        @error('ehlo_domain') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button type="submit" class="btn-primary">Save email settings</button>
                    <p class="text-xs text-navy/60">Common cPanel ports: 587 (TLS) or 465 (SSL).</p>
                </div>
            </form>

            <div class="space-y-6">
                <form method="POST" action="{{ route('admin.email-settings.test') }}" class="panel space-y-5 p-6 sm:p-8">
                    @csrf

                    <div>
                        <h2 class="text-lg font-semibold">Send test email</h2>
                        <p class="mt-1 text-sm text-navy/60">Verify delivery using the currently active configuration ({{ $activeSummary['source'] }}). Save your settings first if you changed them.</p>
                    </div>

                    <div>
                        <label for="recipient_email" class="text-sm font-medium">Recipient email</label>
                        <input id="recipient_email" name="recipient_email" type="email" value="{{ old('recipient_email', auth()->user()?->email) }}" required maxlength="255" placeholder="you@example.com" class="{{ $input }}">
                        @error('recipient_email') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="note" class="text-sm font-medium">Custom test message <span class="font-normal text-navy/50">(optional)</span></label>
                        <textarea id="note" name="note" rows="3" maxlength="500" placeholder="Optional note included in the test email body" class="{{ $input }}">{{ old('note') }}</textarea>
                        @error('note') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn-navy w-full sm:w-auto">Send test email</button>

                    @if ($settings->last_tested_at)
                        <div class="rounded-xl border border-navy/10 bg-canvas/70 p-4 text-xs leading-5 text-navy/75">
                            <p class="font-semibold text-navy">Last test result</p>
                            <p class="mt-1">Recipient: <span class="font-medium">{{ $settings->last_test_recipient }}</span></p>
                            <p>Time: {{ $settings->last_tested_at->format('M j, Y g:i:s A') }}</p>
                            @if ($settings->last_test_message)
                                <p class="mt-1 break-words text-navy/70">{{ $settings->last_test_message }}</p>
                            @endif
                        </div>
                    @endif
                </form>

                <section class="panel space-y-4 p-6">
                    <div>
                        <h2 class="text-base font-semibold">Customer email data storage</h2>
                        <p class="mt-1 text-xs leading-5 text-navy/65">All customer emails are normalized (trimmed &amp; lowercased) and stored uniquely on <code class="rounded bg-canvas px-1 py-0.5">users.email</code> with verification and welcome delivery timestamps.</p>
                    </div>

                    <dl class="divide-y divide-navy/10 text-sm">
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-navy/65">Registered customers</dt>
                            <dd class="font-semibold tabular-nums">{{ $customerStats['totalCustomers'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-navy/65">Verified emails (<code class="text-xs">email_verified_at</code>)</dt>
                            <dd class="font-semibold text-emerald-700 tabular-nums">{{ $customerStats['verifiedEmails'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-navy/65">Unverified emails</dt>
                            <dd class="font-semibold text-amber-700 tabular-nums">{{ $customerStats['unverifiedEmails'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-navy/65">Welcome emails sent (<code class="text-xs">welcome_email_sent_at</code>)</dt>
                            <dd class="font-semibold tabular-nums">{{ $customerStats['welcomeSent'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-navy/65">Coupon email log rows</dt>
                            <dd class="font-semibold tabular-nums">{{ $customerStats['couponEmailLogs'] }}</dd>
                        </div>
                    </dl>
                </section>
            </div>
        </div>
    </div>
@endsection
