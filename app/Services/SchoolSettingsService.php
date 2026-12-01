<?php

namespace App\Services;

use App\Models\SchoolSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SchoolSettingsService
{
    /**
     * Images kept on the school record: upload field => its column, "remove" flag, folder and wording.
     *
     * @var array<string, array{column: string, remove: string, directory: string, label: string}>
     */
    private const IMAGES = [
        'logo' => [
            'column' => 'logo_path',
            'remove' => 'remove_logo',
            'directory' => 'school/logo',
            'label' => 'school logo',
        ],
        'login_background' => [
            'column' => 'login_background_path',
            'remove' => 'remove_login_background',
            'directory' => 'school/login-background',
            'label' => 'sign-in background image',
        ],
    ];

    /**
     * @return array{
     *     grade_settings: array{bands: list<array{label: string, minimum_percentage: int}>},
     *     fee_settings: array{currency_code: string, default_due_days: int},
     *     notification_settings: array{
     *         database_notices: bool,
     *         email_notices: bool,
     *         sms_notices: bool,
     *         notice_email_subject: string,
     *         notice_email_body: string,
     *         notice_sms_body: string
     *     }
     * }
     */
    public function defaults(): array
    {
        return [
            'grade_settings' => [
                'bands' => [
                    ['label' => 'A', 'minimum_percentage' => 80],
                    ['label' => 'B', 'minimum_percentage' => 70],
                    ['label' => 'C', 'minimum_percentage' => 60],
                    ['label' => 'D', 'minimum_percentage' => 50],
                    ['label' => 'F', 'minimum_percentage' => 0],
                ],
            ],
            'fee_settings' => [
                'currency_code' => 'USD',
                'default_due_days' => 30,
            ],
            'notification_settings' => [
                'database_notices' => true,
                'email_notices' => true,
                'sms_notices' => false,
                'notice_email_subject' => '{title}',
                'notice_email_body' => "{body}\n\nRead more: {url}",
                'notice_sms_body' => '{title}: {body} {url}',
            ],
        ];
    }

    /**
     * @return list<array{label: string, minimum_percentage: int|float}>
     */
    public function gradeBands(): array
    {
        $settings = SchoolSetting::query()
            ->where('singleton_key', 'primary')
            ->first()?->grade_settings ?? [];

        return array_replace(
            $this->defaults()['grade_settings'],
            $settings,
        )['bands'];
    }

    /**
     * @param  list<array{label: string, minimum_percentage: int|float}>  $bands
     */
    public function gradeForPercentage(?float $percentage, array $bands): ?string
    {
        if ($percentage === null) {
            return null;
        }

        foreach ($bands as $band) {
            if ($percentage >= $band['minimum_percentage']) {
                return $band['label'];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): SchoolSetting
    {
        // Pull the upload and "remove" fields out of the data; they are not columns.
        $uploads = [];
        foreach (self::IMAGES as $field => $image) {
            $file = $data[$field] ?? null;
            $remove = (bool) ($data[$image['remove']] ?? false);
            unset($data[$field], $data[$image['remove']]);

            if ($file !== null && ! $file instanceof UploadedFile) {
                throw new RuntimeException('The '.$image['label'].' upload is invalid.');
            }

            $uploads[$field] = ['file' => $file, 'remove' => $remove];
        }

        $settings = SchoolSetting::query()->where('singleton_key', 'primary')->first();
        $defaults = $this->defaults();

        foreach (['grade_settings', 'fee_settings', 'notification_settings'] as $settingsKey) {
            if (! array_key_exists($settingsKey, $data)) {
                $data[$settingsKey] = $settings?->{$settingsKey} ?? $defaults[$settingsKey];
            }
        }

        $previousPaths = [];
        $newPaths = [];

        try {
            foreach (self::IMAGES as $field => $image) {
                $previousPaths[$field] = $settings?->{$image['column']};

                if ($uploads[$field]['file'] instanceof UploadedFile) {
                    $storedPath = $uploads[$field]['file']->store($image['directory'], 'public');

                    if (! is_string($storedPath)) {
                        throw new RuntimeException('The '.$image['label'].' could not be stored.');
                    }

                    $newPaths[$field] = $storedPath;
                    $data[$image['column']] = $storedPath;
                } elseif ($uploads[$field]['remove']) {
                    $data[$image['column']] = null;
                }
            }

            $settings = DB::transaction(fn (): SchoolSetting => SchoolSetting::query()->updateOrCreate(
                ['singleton_key' => 'primary'],
                $data,
            ));
        } catch (Throwable $exception) {
            // Nothing was saved, so do not leave the files uploaded during this request behind.
            foreach ($newPaths as $field => $path) {
                $this->deleteFile(
                    $path,
                    'Unable to remove the uploaded '.self::IMAGES[$field]['label'].' after settings could not be saved.',
                );
            }

            throw $exception;
        }

        // Saved: now remove the files that were replaced or removed.
        foreach (self::IMAGES as $field => $image) {
            $replaced = isset($newPaths[$field]) || $uploads[$field]['remove'];

            if ($previousPaths[$field] !== null && $replaced) {
                $this->deleteFile($previousPaths[$field], 'Unable to remove the previous '.$image['label'].'.');
            }
        }

        return $settings;
    }

    private function deleteFile(string $path, string $message): void
    {
        try {
            if (Storage::disk('public')->exists($path) && ! Storage::disk('public')->delete($path)) {
                Log::warning($message, ['path' => $path]);
            }
        } catch (Throwable $exception) {
            Log::warning($message, [
                'path' => $path,
                'exception' => $exception,
            ]);
        }
    }
}
