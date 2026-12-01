<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $notifications = $request->user()
            ->notifications()
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($notification): array => [
                'id' => $notification->id,
                'title' => $notification->data['title'] ?? Str::headline(class_basename($notification->type)),
                'body' => $this->notificationBody($notification->data),
                'createdAt' => $notification->created_at?->toIso8601String(),
                'readAt' => $notification->read_at?->toIso8601String(),
                'url' => $this->notificationUrl($notification->data),
            ]);

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function open(string $notificationId, Request $request): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notificationId);
        $notification->markAsRead();

        return redirect($this->notificationUrl($notification->data));
    }

    public function markRead(string $notificationId, Request $request): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notificationId)->markAsRead();

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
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
