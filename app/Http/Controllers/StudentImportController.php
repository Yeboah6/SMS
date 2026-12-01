<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\StudentImportService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController extends Controller
{
    /** Uploaded files wait here (storage/app/private/student-imports/{user}) until confirmed or cancelled. */
    private const DIRECTORY = 'student-imports';

    private const EXPIRES_AFTER_MINUTES = 60;

    public function create(Request $request): Response
    {
        $this->authorizeImport($request);

        return Inertia::render('Students/Import', [
            'columns' => StudentImportService::COLUMNS,
            'report' => session('import_report'),
            'notice' => session('import_notice'),
            'preview' => null,
        ]);
    }

    public function template(Request $request): StreamedResponse
    {
        $this->authorizeImport($request);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, StudentImportService::COLUMNS);
            fputcsv($out, ['', 'Ama', '', 'Mensah', '2015-04-12', 'female', '2026-09-01', 'active', '', '', '', 'Kofi Mensah', 'Father', '0241234567', '', '', '', 'yes']);
            fclose($out);
        }, 'students-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    /** Checks the file and keeps it for preview. Nothing is saved to the database here. */
    public function store(Request $request, StudentImportService $importer): RedirectResponse
    {
        $this->authorizeImport($request);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $this->pruneExpired();

        $parsed = $importer->read($request->file('file'));
        $errors = $parsed['errors'] ?: $importer->validate($parsed['rows']);

        if ($errors !== []) {
            return $this->reportErrors($parsed['rows'], $errors);
        }

        $token = (string) Str::uuid();
        $request->file('file')->storeAs($this->directory($request), $token.'.csv', 'local');

        return to_route('students.import.preview', $token);
    }

    public function preview(Request $request, string $token, StudentImportService $importer): Response|RedirectResponse
    {
        $this->authorizeImport($request);

        $path = $this->storedPath($request, $token);
        if ($path === null) {
            return $this->expired();
        }

        $parsed = $importer->read(Storage::disk('local')->path($path));
        $errors = $parsed['errors'] ?: $importer->validate($parsed['rows']);

        if ($errors !== []) {
            Storage::disk('local')->delete($path);

            return $this->reportErrors($parsed['rows'], $errors);
        }

        return Inertia::render('Students/Import', [
            'columns' => StudentImportService::COLUMNS,
            'report' => null,
            'notice' => session('import_notice'),
            'preview' => ['token' => $token] + $importer->preview($parsed['rows']),
        ]);
    }

    /** Re-reads and re-checks the stored file (the data may have changed since the preview), then imports it. */
    public function confirm(Request $request, string $token, StudentImportService $importer): RedirectResponse
    {
        $this->authorizeImport($request);

        $path = $this->storedPath($request, $token);
        if ($path === null) {
            return $this->expired();
        }

        $parsed = $importer->read(Storage::disk('local')->path($path));
        $errors = $parsed['errors'] ?: $importer->validate($parsed['rows']);

        if ($errors !== []) {
            Storage::disk('local')->delete($path);

            return $this->reportErrors($parsed['rows'], $errors);
        }

        try {
            $count = $importer->import($parsed['rows'], $request->user());
        } catch (UniqueConstraintViolationException) {
            return to_route('students.import.preview', $token)
                ->with('import_notice', 'An admission number was taken while importing. Nothing was imported; please try again.');
        }

        Storage::disk('local')->delete($path);

        return to_route('students.index')->with('status', "Imported {$count} students.");
    }

    public function cancel(Request $request, string $token): RedirectResponse
    {
        $this->authorizeImport($request);

        if (Str::isUuid($token)) {
            Storage::disk('local')->delete($this->directory($request).'/'.$token.'.csv');
        }

        return to_route('students.import.create');
    }

    private function authorizeImport(Request $request): void
    {
        $this->authorize('create', Student::class);
        abort_unless($request->user()->can('guardians.create'), 403);
    }

    private function directory(Request $request): string
    {
        return self::DIRECTORY.'/'.$request->user()->id;
    }

    /** Relative path of this user's stored upload, or null if the token is invalid, missing or expired. */
    private function storedPath(Request $request, string $token): ?string
    {
        if (! Str::isUuid($token)) {
            return null;
        }

        $disk = Storage::disk('local');
        $path = $this->directory($request).'/'.$token.'.csv';

        if (! $disk->exists($path)) {
            return null;
        }

        if ($disk->lastModified($path) < now()->subMinutes(self::EXPIRES_AFTER_MINUTES)->getTimestamp()) {
            $disk->delete($path);

            return null;
        }

        return $path;
    }

    private function pruneExpired(): void
    {
        $disk = Storage::disk('local');
        $cutoff = now()->subMinutes(self::EXPIRES_AFTER_MINUTES)->getTimestamp();

        foreach ($disk->allFiles(self::DIRECTORY) as $file) {
            if ($disk->lastModified($file) < $cutoff) {
                $disk->delete($file);
            }
        }
    }

    private function expired(): RedirectResponse
    {
        return to_route('students.import.create')
            ->with('import_notice', 'That import has expired or was already processed. Upload the file again.');
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function reportErrors(array $rows, array $errors): RedirectResponse
    {
        return to_route('students.import.create')->with('import_report', [
            'imported' => 0,
            'rowCount' => count($rows),
            'errors' => $errors,
        ]);
    }
}
