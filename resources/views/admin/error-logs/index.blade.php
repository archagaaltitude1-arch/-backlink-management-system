@extends('layouts.admin')

@section('title', 'Error Logs')

@section('content')
    @php
        $levelStyles = [
            'critical' => 'bg-red-100 text-red-800',
            'emergency' => 'bg-red-100 text-red-800',
            'alert' => 'bg-red-100 text-red-800',
            'error' => 'bg-red-50 text-red-700',
            'warning' => 'bg-amber-50 text-amber-800',
            'notice' => 'bg-sky-50 text-sky-700',
            'info' => 'bg-sky-50 text-sky-700',
            'debug' => 'bg-canvas text-navy/70',
        ];
        $sourceStyles = [
            'mail' => 'bg-orange-50 text-orange-800',
            'http' => 'bg-indigo-50 text-indigo-700',
            'console' => 'bg-purple-50 text-purple-700',
            'application' => 'bg-canvas text-navy/75',
        ];
    @endphp

    <div class="w-full space-y-6">
        <section class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold tracking-wider text-brand uppercase">Settings</p>
                <h1 class="mt-2 text-2xl font-semibold">Error Log Collection</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-navy/70">Inspect application exceptions collected automatically in the database and browse raw Laravel log files in <code class="rounded bg-canvas px-1.5 py-0.5 text-xs">storage/logs</code>.</p>
            </div>
            @if ($tab === 'collected' && $stats['total'] > 0)
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.error-logs.clear-resolved') }}" onsubmit="return confirm('Clear all resolved error logs?')">
                        @csrf
                        <button type="submit" class="btn-outline">Clear resolved</button>
                    </form>
                    <form method="POST" action="{{ route('admin.error-logs.clear-all') }}" onsubmit="return confirm('Delete all collected error logs?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700 hover:bg-red-100">Clear all</button>
                    </form>
                </div>
            @endif
        </section>

        @include('admin.niches.partials.alerts')

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Total collected</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums">{{ $stats['total'] }}</p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Unresolved</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums text-red-700">{{ $stats['unresolved'] }}</p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Last 24 hours</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums">{{ $stats['last24h'] }}</p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Unresolved mail errors</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums text-brand">{{ $stats['mailErrors'] }}</p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Log files</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums">{{ $stats['logFiles'] }}</p>
            </article>
        </section>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Error log views">
            <a
                href="{{ route('admin.error-logs', ['tab' => 'collected']) }}"
                @class([
                    'rounded-xl px-4 py-2 text-sm font-medium transition',
                    'bg-brand text-white' => $tab === 'collected',
                    'bg-white text-navy ring-1 ring-navy/10 hover:bg-canvas' => $tab !== 'collected',
                ])
            >Collected Errors ({{ $stats['total'] }})</a>
            <a
                href="{{ route('admin.error-logs', ['tab' => 'files']) }}"
                @class([
                    'rounded-xl px-4 py-2 text-sm font-medium transition',
                    'bg-brand text-white' => $tab === 'files',
                    'bg-white text-navy ring-1 ring-navy/10 hover:bg-canvas' => $tab !== 'files',
                ])
            >Laravel Log Files ({{ $stats['logFiles'] }})</a>
        </div>

        @if ($tab === 'collected')
            <section class="panel overflow-hidden">
                <form method="GET" action="{{ route('admin.error-logs') }}" class="grid gap-3 border-b border-navy/10 px-5 py-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_10rem_10rem_10rem_auto] lg:items-end sm:px-6">
                    <input type="hidden" name="tab" value="collected">
                    <div>
                        <label for="q" class="text-sm font-medium">Search</label>
                        <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Message, exception, file, or URL" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                    </div>
                    <div>
                        <label for="source" class="text-sm font-medium">Source</label>
                        <select id="source" name="source" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                            <option value="" @selected($source === '')>All sources</option>
                            <option value="mail" @selected($source === 'mail')>Mail</option>
                            <option value="http" @selected($source === 'http')>HTTP</option>
                            <option value="console" @selected($source === 'console')>Console</option>
                            <option value="application" @selected($source === 'application')>Application</option>
                        </select>
                    </div>
                    <div>
                        <label for="level" class="text-sm font-medium">Level</label>
                        <select id="level" name="level" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                            <option value="" @selected($level === '')>All levels</option>
                            <option value="error" @selected($level === 'error')>Error</option>
                            <option value="critical" @selected($level === 'critical')>Critical</option>
                            <option value="warning" @selected($level === 'warning')>Warning</option>
                            <option value="info" @selected($level === 'info')>Info</option>
                        </select>
                    </div>
                    <div>
                        <label for="status" class="text-sm font-medium">Status</label>
                        <select id="status" name="status" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                            <option value="" @selected($status === '')>All</option>
                            <option value="unresolved" @selected($status === 'unresolved')>Unresolved</option>
                            <option value="resolved" @selected($status === 'resolved')>Resolved</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-navy">Filter</button>
                </form>

                <div class="divide-y divide-navy/10">
                    @forelse ($collectedLogs as $log)
                        <article class="space-y-3 px-5 py-4 sm:px-6">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="badge {{ $levelStyles[strtolower($log->level)] ?? 'bg-canvas text-navy' }}">{{ strtoupper($log->level) }}</span>
                                        <span class="badge {{ $sourceStyles[strtolower($log->source)] ?? 'bg-canvas text-navy/75' }}">{{ ucfirst($log->source) }}</span>
                                        @if ($log->isResolved())
                                            <span class="badge bg-emerald-50 text-emerald-700">Resolved</span>
                                        @else
                                            <span class="badge bg-amber-50 text-amber-800">Unresolved</span>
                                        @endif
                                        @if ($log->exception_class)
                                            <span class="truncate font-mono text-xs text-navy/60">{{ $log->exception_class }}</span>
                                        @endif
                                    </div>
                                    <p class="break-words text-sm font-semibold text-navy">{{ $log->message }}</p>
                                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-navy/60">
                                        <span>{{ $log->created_at?->format('Y-m-d H:i:s') ?? '—' }}</span>
                                        @if ($log->file)
                                            <span class="font-mono">{{ $log->file }}@if ($log->line):{{ $log->line }}@endif</span>
                                        @endif
                                        @if ($log->method || $log->url)
                                            <span class="break-all">{{ $log->method }} {{ $log->url }}</span>
                                        @endif
                                        @if ($log->user)
                                            <span>User: {{ $log->user->email }}</span>
                                        @endif
                                        @if ($log->ip_address)
                                            <span>IP: {{ $log->ip_address }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    @if ($log->isResolved())
                                        <form method="POST" action="{{ route('admin.error-logs.reopen', $log) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-outline px-3 py-1.5 text-xs">Reopen</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.error-logs.resolve', $log) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Mark resolved</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.error-logs.destroy', $log) }}" onsubmit="return confirm('Delete this error log entry?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-xl bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Delete</button>
                                    </form>
                                </div>
                            </div>

                            @if ($log->stack_trace || ! empty($log->context))
                                <details class="rounded-xl border border-navy/10 bg-canvas/70 px-4 py-2.5 text-xs">
                                    <summary class="cursor-pointer font-medium text-navy/80 select-none">Inspect details &amp; stack trace</summary>
                                    @if (! empty($log->context))
                                        <pre class="mt-3 overflow-x-auto rounded-lg bg-white p-3 font-mono text-[11px] leading-5 text-navy/80">{{ json_encode($log->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    @endif
                                    @if ($log->stack_trace)
                                        <pre class="mt-3 max-h-80 overflow-auto rounded-lg bg-[#0E1014] p-3 font-mono text-[11px] leading-5 text-white/85">{{ $log->stack_trace }}</pre>
                                    @endif
                                </details>
                            @endif
                        </article>
                    @empty
                        <div class="px-5 py-10 text-center text-sm text-navy/60 sm:px-6">
                            No collected error logs match the current filters.
                        </div>
                    @endforelse
                </div>

                @include('admin.partials.pagination', ['records' => $collectedLogs])
            </section>
        @else
            <section class="panel overflow-hidden">
                <form method="GET" action="{{ route('admin.error-logs') }}" class="grid gap-3 border-b border-navy/10 px-5 py-4 sm:grid-cols-2 lg:grid-cols-[15rem_minmax(0,1fr)_10rem_auto] lg:items-end sm:px-6">
                    <input type="hidden" name="tab" value="files">
                    <div>
                        <label for="file" class="text-sm font-medium">Log file</label>
                        <select id="file" name="file" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                            @forelse ($logFiles as $file)
                                <option value="{{ $file['name'] }}" @selected($selectedFile === $file['name'])>{{ $file['name'] }} ({{ $file['sizeHuman'] }})</option>
                            @empty
                                <option value="">No .log files found</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label for="file-search" class="text-sm font-medium">Search</label>
                        <input id="file-search" name="q" type="search" value="{{ $search }}" placeholder="Filter log entries" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                    </div>
                    <div>
                        <label for="file-level" class="text-sm font-medium">Level</label>
                        <select id="file-level" name="level" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                            <option value="" @selected($level === '')>All levels</option>
                            @foreach (['error', 'critical', 'warning', 'notice', 'info', 'debug'] as $opt)
                                <option value="{{ $opt }}" @selected($level === $opt)>{{ strtoupper($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-navy">Apply</button>
                </form>

                @if ($selectedFile !== '')
                    <div class="flex flex-col gap-3 border-b border-navy/10 bg-canvas/60 px-5 py-3 text-xs text-navy/70 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <p>
                            Showing {{ count($fileEntries) }} of {{ $fileTotalMatched }} matched entries in <code class="font-mono font-semibold">{{ $selectedFile }}</code>
                            @if ($fileTruncated)
                                <span class="text-amber-700">· Large file: reading latest 2 MB</span>
                            @endif
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('admin.error-logs.files.download', ['file' => $selectedFile]) }}" class="btn-outline px-3 py-1.5 text-xs">Download file</a>
                            <form method="POST" action="{{ route('admin.error-logs.files.clear') }}" onsubmit="return confirm(@js('Clear contents of '.$selectedFile.'?'))">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="file" value="{{ $selectedFile }}">
                                <button type="submit" class="rounded-xl bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Clear file</button>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="divide-y divide-navy/10">
                    @forelse ($fileEntries as $entry)
                        <article class="space-y-2.5 px-5 py-4 sm:px-6">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="badge {{ $levelStyles[strtolower($entry['level'])] ?? 'bg-canvas text-navy' }}">{{ $entry['level'] }}</span>
                                <span class="font-mono text-navy/60">{{ $entry['timestamp'] }}</span>
                                <span class="rounded bg-canvas px-2 py-0.5 text-navy/65">{{ $entry['environment'] }}</span>
                            </div>
                            <p class="break-words text-sm font-medium text-navy">{{ $entry['message'] }}</p>
                            @if ($entry['details'] !== '')
                                <details class="rounded-xl border border-navy/10 bg-canvas/70 px-4 py-2.5 text-xs">
                                    <summary class="cursor-pointer font-medium text-navy/80 select-none">Show trace / payload</summary>
                                    <pre class="mt-3 max-h-80 overflow-auto rounded-lg bg-[#0E1014] p-3 font-mono text-[11px] leading-5 text-white/85">{{ $entry['details'] }}</pre>
                                </details>
                            @endif
                        </article>
                    @empty
                        <div class="px-5 py-10 text-center text-sm text-navy/60 sm:px-6">
                            @if ($selectedFile === '')
                                No log files exist in <code class="font-mono text-xs">storage/logs</code> yet.
                            @else
                                No log entries in <code class="font-mono text-xs">{{ $selectedFile }}</code> match the current filters.
                            @endif
                        </div>
                    @endforelse
                </div>
            </section>
        @endif
    </div>
@endsection
