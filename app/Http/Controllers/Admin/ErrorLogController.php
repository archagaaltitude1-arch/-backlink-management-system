<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ErrorLog;
use App\Support\ErrorLogCollector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ErrorLogController extends Controller
{
    public function index(Request $request, ErrorLogCollector $collector): View
    {
        $tab = $request->string('tab')->toString() === 'files' ? 'files' : 'collected';
        $search = trim($request->string('q')->toString());
        $level = strtolower(trim($request->string('level')->toString()));
        $source = strtolower(trim($request->string('source')->toString()));
        $status = strtolower(trim($request->string('status')->toString()));

        $collectedLogs = ErrorLog::query()
            ->with('user:id,name,email')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($rows) use ($search): void {
                    $rows->where('message', 'like', "%{$search}%")
                        ->orWhere('exception_class', 'like', "%{$search}%")
                        ->orWhere('url', 'like', "%{$search}%")
                        ->orWhere('file', 'like', "%{$search}%");
                });
            })
            ->when(in_array($level, ['error', 'critical', 'warning', 'info'], true), fn ($query) => $query->where('level', $level))
            ->when(in_array($source, ['mail', 'http', 'console', 'application'], true), fn ($query) => $query->where('source', $source))
            ->when($status === 'unresolved', fn ($query) => $query->whereNull('resolved_at'))
            ->when($status === 'resolved', fn ($query) => $query->whereNotNull('resolved_at'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $logFiles = $collector->logFiles();
        $selectedFile = $request->string('file')->toString();

        if ($selectedFile === '' || $collector->resolveLogFile($selectedFile) === null) {
            $selectedFile = $logFiles[0]['name'] ?? '';
        }

        $fileResult = $selectedFile !== ''
            ? $collector->readLogEntries($selectedFile, $level, $search, 100)
            : ['entries' => [], 'truncated' => false, 'totalMatched' => 0];

        return view('admin.error-logs.index', [
            'tab' => $tab,
            'search' => $search,
            'level' => $level,
            'source' => $source,
            'status' => $status,
            'collectedLogs' => $collectedLogs,
            'stats' => [
                'total' => ErrorLog::query()->count(),
                'unresolved' => ErrorLog::query()->whereNull('resolved_at')->count(),
                'last24h' => ErrorLog::query()->where('created_at', '>=', now()->subDay())->count(),
                'mailErrors' => ErrorLog::query()->where('source', 'mail')->whereNull('resolved_at')->count(),
                'logFiles' => count($logFiles),
            ],
            'logFiles' => $logFiles,
            'selectedFile' => $selectedFile,
            'fileEntries' => $fileResult['entries'],
            'fileTruncated' => $fileResult['truncated'],
            'fileTotalMatched' => $fileResult['totalMatched'],
        ]);
    }

    public function resolve(ErrorLog $errorLog): RedirectResponse
    {
        $errorLog->update(['resolved_at' => now()]);

        return back()->with('success', 'Error log #'.$errorLog->id.' marked as resolved.');
    }

    public function reopen(ErrorLog $errorLog): RedirectResponse
    {
        $errorLog->update(['resolved_at' => null]);

        return back()->with('success', 'Error log #'.$errorLog->id.' reopened.');
    }

    public function destroy(ErrorLog $errorLog): RedirectResponse
    {
        $errorLog->delete();

        return back()->with('success', 'Error log entry deleted.');
    }

    public function clearResolved(): RedirectResponse
    {
        $deleted = ErrorLog::query()->whereNotNull('resolved_at')->delete();

        return back()->with('success', $deleted.' resolved error log'.($deleted === 1 ? '' : 's').' cleared.');
    }

    public function clearAll(): RedirectResponse
    {
        $deleted = ErrorLog::query()->delete();

        return back()->with('success', $deleted.' collected error log'.($deleted === 1 ? '' : 's').' cleared.');
    }

    public function downloadFile(Request $request, ErrorLogCollector $collector): BinaryFileResponse
    {
        $filename = $request->string('file')->toString();
        $path = $collector->resolveLogFile($filename);

        abort_unless($path !== null, 404);

        return response()->download($path, basename($path), ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function clearFile(Request $request, ErrorLogCollector $collector): RedirectResponse
    {
        $filename = $request->string('file')->toString();
        abort_unless($collector->resolveLogFile($filename) !== null, 404);

        $cleared = $collector->clearLogFile($filename);

        return redirect()
            ->route('admin.error-logs', ['tab' => 'files', 'file' => $filename])
            ->with($cleared ? 'success' : 'error', $cleared
                ? 'Cleared log file '.$filename.'.'
                : 'Could not clear log file '.$filename.'. Check storage/logs permissions.');
    }
}
