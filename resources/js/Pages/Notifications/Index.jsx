import { Head, Link, router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

const dateFormat = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
});

export default function NotificationsIndex({ notifications, unreadCount }) {
    function markAllRead() {
        router.post('/notifications/read-all', {}, { preserveScroll: true });
    }

    return (
        <AppLayout title="Notifications" description="Updates from your school">
            <Head title="Notifications" />
            <div className="mx-auto max-w-5xl space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-slate-950">Notifications</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            {unreadCount === 0 ? 'You are all caught up.' : `${unreadCount} unread notification${unreadCount === 1 ? '' : 's'}.`}
                        </p>
                    </div>
                    {unreadCount > 0 && (
                        <button
                            type="button"
                            onClick={markAllRead}
                            className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                        >
                            <CheckCheck size={16} aria-hidden="true" />
                            Mark all as read
                        </button>
                    )}
                </div>

                <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    {notifications.data.length > 0 ? (
                        <ul className="divide-y divide-slate-100">
                            {notifications.data.map((notification) => (
                                <li key={notification.id}>
                                    <Link
                                        href={`/notifications/${notification.id}/open`}
                                        method="post"
                                        as="button"
                                        className={`block px-5 py-4 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal-700 ${
                                            notification.readAt ? '' : 'bg-teal-50/50'
                                        }`}
                                    >
                                        <div className="flex items-start gap-3">
                                            <span className={`mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl ${
                                                notification.readAt ? 'bg-slate-100 text-slate-500' : 'bg-teal-100 text-teal-800'
                                            }`}>
                                                <Bell size={17} aria-hidden="true" />
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="flex items-center gap-2">
                                                    <span className="font-semibold text-slate-900">{notification.title}</span>
                                                    {!notification.readAt && <span className="size-2 rounded-full bg-teal-600" aria-label="Unread" />}
                                                </span>
                                                {notification.body && (
                                                    <span className="mt-1 block text-sm leading-6 text-slate-600">{notification.body}</span>
                                                )}
                                                <time dateTime={notification.createdAt} className="mt-2 block text-xs text-slate-400">
                                                    {dateFormat.format(new Date(notification.createdAt))}
                                                </time>
                                            </span>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <div className="px-6 py-16 text-center">
                            <span className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <Bell size={21} aria-hidden="true" />
                            </span>
                            <p className="mt-4 font-semibold text-slate-900">No notifications yet</p>
                            <p className="mt-1 text-sm text-slate-500">Updates relevant to your account will appear here.</p>
                        </div>
                    )}
                </div>

                {notifications.links.length > 3 && (
                    <div className="flex flex-wrap justify-center gap-2">
                        {notifications.links.map((link, index) => (
                            link.url ? (
                                <Link
                                    key={`${link.label}-${index}`}
                                    href={link.url}
                                    className={`rounded-lg px-3 py-2 text-sm ${
                                        link.active ? 'bg-teal-700 text-white' : 'border border-slate-200 bg-white text-slate-700'
                                    }`}
                                >
                                    {link.label.replace(/<[^>]*>/g, '').replace(/&laquo;/g, '«').replace(/&raquo;/g, '»')}
                                </Link>
                            ) : (
                                <span key={`${link.label}-${index}`} className="rounded-lg px-3 py-2 text-sm text-slate-400">
                                    {link.label.replace(/<[^>]*>/g, '').replace(/&laquo;/g, '«').replace(/&raquo;/g, '»')}
                                </span>
                            )
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
