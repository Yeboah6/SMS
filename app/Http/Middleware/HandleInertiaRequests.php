<?php

namespace App\Http\Middleware;

use App\Models\AcademicYear;
use App\Models\Notice;
use App\Models\SchoolSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        $schoolSettings = SchoolSetting::query()
            ->where('singleton_key', 'primary')
            ->first(['school_name', 'logo_path', 'login_background_path', 'fee_settings']);
        $recentNotices = null;
        $notificationSummary = null;

        if ($user) {
            $notificationSummary = fn (): array => [
                'unreadCount' => $user->unreadNotifications()->count(),
                'items' => $user->notifications()
                    ->latest('created_at')
                    ->latest('id')
                    ->limit(5)
                    ->get(['id', 'type', 'data', 'created_at', 'read_at'])
                    ->map(fn ($notification): array => [
                        'id' => $notification->id,
                        'title' => $notification->data['title'] ?? Str::headline(class_basename($notification->type)),
                        'body' => $this->notificationBody($notification->data),
                        'createdAt' => $notification->created_at?->toIso8601String(),
                        'readAt' => $notification->read_at?->toIso8601String(),
                        'url' => $this->notificationUrl($notification->data),
                    ])
                    ->all(),
            ];
        }

        if ($user && (
            $user->can('notices.publish')
            || $user->can('notices.create')
            || $user->can('notices.view')
            || $user->can('portal.notices.view')
        )) {
            $recentNotices = fn (): array => Notice::query()
                ->visibleTo($user)
                ->where('status', 'published')
                ->where(fn (Builder $query) => $query
                    ->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', today()->toDateString()))
                ->latest('published_at')
                ->latest('id')
                ->limit(5)
                ->get(['id', 'title', 'body', 'published_at'])
                ->map(fn (Notice $notice): array => [
                    'id' => $notice->id,
                    'title' => $notice->title,
                    'excerpt' => Str::limit($notice->body, 160),
                    'publishedAt' => $notice->published_at?->toIso8601String(),
                ])
                ->all();
        }

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'activeAcademicYear' => AcademicYear::active()->first(['id', 'name'])?->only(['id', 'name']),
            'schoolSettings' => $schoolSettings?->only(['school_name', 'logo_path', 'login_background_path']),
            'schoolLogoUrl' => $schoolSettings?->logo_path
                ? Storage::disk('public')->url($schoolSettings->logo_path)
                : null,
            'loginBackgroundUrl' => $schoolSettings?->login_background_path
                ? Storage::disk('public')->url($schoolSettings->login_background_path)
                : null,
            'feeSettings' => array_replace(
                ['currency_code' => 'GHS', 'default_due_days' => 30],
                $schoolSettings?->fee_settings ?? [],
            ),
            'recentNotices' => $recentNotices,
            'notificationSummary' => $notificationSummary,
            'auth' => [
                'user' => $user
                    ? [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'roles' => $user->getRoleNames(),
                        'permissions' => $user->getAllPermissions()->pluck('name'),
                    ]
                    : null,
            ],
            'status' => $request->session()->get('status'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function notificationUrl(array $data): string
    {
        $url = $data['url'] ?? null;

        if (
            is_string($url)
            && str_starts_with($url, '/')
            && ! str_starts_with($url, '//')
            && ! str_contains($url, '\\')
            && parse_url($url, PHP_URL_HOST) === null
            && parse_url($url, PHP_URL_SCHEME) === null
        ) {
            return $url;
        }

        if (isset($data['notice_id']) && is_numeric($data['notice_id'])) {
            return route('notices.show', (int) $data['notice_id'], false);
        }

        return route('dashboard', [], false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function notificationBody(array $data): string
    {
        $body = $data['body'] ?? $data['message'] ?? '';

        if (! is_string($body)) {
            $body = '';
        }

        if (isset($data['internal_email']) && is_string($data['internal_email'])) {
            $body .= ' Internal address: '.$data['internal_email'];
        }

        return $body;
    }
}
