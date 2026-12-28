<?php

namespace App\Support;

use App\Models\ErrorLog;
use Error;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ErrorLogCollector
{
    private static bool $recording = false;

    private const MAX_READ_BYTES = 2097152;

    /**
     * @var list<string>
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'id_token',
        'secret',
        'api_key',
        'authorization',
        'cookie',
        'stripe',
        'credit_card',
        'cvv',
    ];

    /**
     * @param  array<string, mixed>  $context
     */
    public function capture(Throwable $exception, ?string $source = null, string $level = 'error', array $context = []): ?ErrorLog
    {
        if (self::$recording) {
            return null;
        }

        self::$recording = true;

        try {
            if (! Schema::hasTable('error_logs')) {
                return null;
            }

            $request = $this->currentRequest();
            $detectedSource = $source ?? $this->detectSource($exception, $request);
            $detectedLevel = $exception instanceof Error ? 'critical' : strtolower($level);
            $relativeFile = $this->relativePath($exception->getFile());

            $sanitizedContext = $this->sanitizeContext($context);
            if ($request !== null && $request->route()?->getName() !== null) {
                $sanitizedContext['route'] = $request->route()->getName();
            }

            return ErrorLog::query()->create([
                'level' => Str::limit($detectedLevel, 32, ''),
                'source' => Str::limit($detectedSource, 32, ''),
                'exception_class' => Str::limit($exception::class, 255, ''),
                'message' => Str::limit(trim($exception->getMessage()) ?: $exception::class, 5000, '...'),
                'file' => $relativeFile !== '' ? Str::limit($relativeFile, 255, '') : null,
                'line' => $exception->getLine() > 0 ? $exception->getLine() : null,
                'url' => $request !== null ? Str::limit($this->sanitizeUrl($request->fullUrl()), 2000, '...') : null,
                'method' => $request !== null ? Str::limit(strtoupper($request->method()), 16, '') : null,
                'ip_address' => $request?->ip(),
                'user_id' => $this->currentUserId(),
                'context' => $sanitizedContext !== [] ? $sanitizedContext : null,
                'stack_trace' => Str::limit($exception->getTraceAsString(), 16000, "\n... [truncated]"),
            ]);
        } catch (Throwable) {
            return null;
        } finally {
            self::$recording = false;
        }
    }

    /**
     * @return list<array{name: string, size: int, sizeHuman: string, modifiedAt: string}>
     */
    public function logFiles(): array
    {
        $directory = storage_path('logs');

        if (! is_dir($directory)) {
            return [];
        }

        $files = [];

        foreach (scandir($directory) ?: [] as $entry) {
            if (! str_ends_with($entry, '.log')) {
                continue;
            }

            $path = $directory.DIRECTORY_SEPARATOR.$entry;

            if (! is_file($path)) {
                continue;
            }

            $size = (int) (filesize($path) ?: 0);
            $modified = (int) (filemtime($path) ?: time());

            $files[] = [
                'name' => $entry,
                'size' => $size,
                'sizeHuman' => $this->formatBytes($size),
                'modifiedAt' => date('Y-m-d H:i:s', $modified),
                '_mtime' => $modified,
            ];
        }

        usort($files, fn (array $left, array $right): int => $right['_mtime'] <=> $left['_mtime']);

        return array_map(function (array $file): array {
            unset($file['_mtime']);

            return $file;
        }, $files);
    }

    public function resolveLogFile(string $filename): ?string
    {
        $filename = trim($filename);

        if ($filename === '' || basename($filename) !== $filename || ! str_ends_with($filename, '.log')) {
            return null;
        }

        $logsRoot = realpath(storage_path('logs'));
        $target = realpath(storage_path('logs'.DIRECTORY_SEPARATOR.$filename));

        if ($logsRoot === false || $target === false || ! is_file($target)) {
            return null;
        }

        $prefix = rtrim($logsRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        if (! str_starts_with($target, $prefix)) {
            return null;
        }

        return $target;
    }

    /**
     * @return array{entries: list<array{timestamp: string, environment: string, level: string, message: string, details: string}>, truncated: bool, totalMatched: int}
     */
    public function readLogEntries(string $filename, string $level = '', string $search = '', int $limit = 100): array
    {
        $path = $this->resolveLogFile($filename);

        if ($path === null || ! is_readable($path)) {
            return ['entries' => [], 'truncated' => false, 'totalMatched' => 0];
        }

        $size = (int) (filesize($path) ?: 0);
        $truncated = $size > self::MAX_READ_BYTES;
        $content = $this->readTail($path, $size, self::MAX_READ_BYTES);

        if ($content === '') {
            return ['entries' => [], 'truncated' => $truncated, 'totalMatched' => 0];
        }

        $pattern = '/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] ([A-Za-z0-9._-]+)\.([A-Z]+): (.*)$/m';
        preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);

        $entries = [];
        $count = count($matches[0]);

        for ($index = 0; $index < $count; $index++) {
            $matchStart = (int) $matches[0][$index][1];
            $headerLength = strlen($matches[0][$index][0]);
            $nextStart = ($index + 1 < $count) ? (int) $matches[0][$index + 1][1] : strlen($content);
            $details = trim(substr($content, $matchStart + $headerLength, $nextStart - ($matchStart + $headerLength)));

            $entries[] = [
                'timestamp' => $matches[1][$index][0],
                'environment' => $matches[2][$index][0],
                'level' => strtoupper($matches[3][$index][0]),
                'message' => trim($matches[4][$index][0]),
                'details' => Str::limit($details, 8000, "\n... [truncated]"),
            ];
        }

        $entries = array_reverse($entries);
        $levelFilter = strtoupper(trim($level));
        $searchFilter = mb_strtolower(trim($search));

        $filtered = array_values(array_filter($entries, function (array $entry) use ($levelFilter, $searchFilter): bool {
            if ($levelFilter !== '' && $entry['level'] !== $levelFilter) {
                return false;
            }

            if ($searchFilter !== '') {
                $haystack = mb_strtolower($entry['message'].' '.$entry['details'].' '.$entry['timestamp']);

                return str_contains($haystack, $searchFilter);
            }

            return true;
        }));

        return [
            'entries' => array_slice($filtered, 0, max(1, $limit)),
            'truncated' => $truncated,
            'totalMatched' => count($filtered),
        ];
    }

    public function clearLogFile(string $filename): bool
    {
        $path = $this->resolveLogFile($filename);

        if ($path === null || ! is_writable($path)) {
            return false;
        }

        return file_put_contents($path, '') !== false;
    }

    private function detectSource(Throwable $exception, ?Request $request): string
    {
        $haystack = strtolower(
            $exception::class.' '.$exception->getMessage().' '.$exception->getFile().' '.$exception->getTraceAsString()
        );

        if (
            str_contains($haystack, 'symfony\\component\\mailer')
            || str_contains($haystack, 'illuminate\\mail')
            || str_contains($haystack, 'smtp')
            || str_contains($haystack, 'emailsettingcontroller')
        ) {
            return 'mail';
        }

        if ($request !== null) {
            return 'http';
        }

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return 'console';
        }

        return 'application';
    }

    private function currentRequest(): ?Request
    {
        if (! app()->bound('request')) {
            return null;
        }

        $request = app('request');

        if (! $request instanceof Request) {
            return null;
        }

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return null;
        }

        return $request;
    }

    private function currentUserId(): ?int
    {
        try {
            $id = Auth::id();

            return is_numeric($id) ? (int) $id : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function relativePath(string $path): string
    {
        $base = rtrim(str_replace('\\', '/', base_path()), '/').'/';
        $normalized = str_replace('\\', '/', $path);

        if (str_starts_with($normalized, $base)) {
            return substr($normalized, strlen($base));
        }

        return $normalized;
    }

    private function sanitizeUrl(string $url): string
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['query'])) {
            return $url;
        }

        parse_str($parts['query'], $query);
        $clean = $this->sanitizeContext($query);
        $base = ($parts['scheme'] ?? 'http').'://'.($parts['host'] ?? '')
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .($parts['path'] ?? '');

        return $clean !== [] ? $base.'?'.http_build_query($clean) : $base;
    }

    /**
     * @param  array<mixed, mixed>  $context
     * @return array<string, mixed>
     */
    private function sanitizeContext(array $context): array
    {
        $clean = [];

        foreach ($context as $key => $value) {
            $stringKey = (string) $key;
            $lowerKey = strtolower($stringKey);
            $isSensitive = false;

            foreach (self::REDACTED_KEYS as $sensitive) {
                if (str_contains($lowerKey, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $clean[$stringKey] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $clean[$stringKey] = $this->sanitizeContext($value);
            } elseif (is_scalar($value) || $value === null) {
                $clean[$stringKey] = is_string($value) ? Str::limit($value, 500, '...') : $value;
            }
        }

        return $clean;
    }

    private function readTail(string $path, int $size, int $maxBytes): string
    {
        if ($size <= 0) {
            return '';
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return '';
        }

        try {
            if ($size > $maxBytes) {
                fseek($handle, -$maxBytes, SEEK_END);
                fgets($handle);
            }

            $data = stream_get_contents($handle);

            return is_string($data) ? $data : '';
        } finally {
            fclose($handle);
        }
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / 1048576, 2).' MB';
    }
}
