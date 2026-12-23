import { useEffect, useRef, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { Bell, CheckCheck, Circle, Trash2 } from 'lucide-react';
import { notificationType } from '@/lib/notifications';
import { cn } from '@/lib/utils';

/**
 * The admin top bar bell: unread count plus a panel with the latest notifications.
 */
export default function NotificationBell({ unread = 0, latest = [] }) {
    const [open, setOpen] = useState(false);
    const ref = useRef(null);

    useEffect(() => {
        if (!open) return undefined;

        const onClick = (e) => ref.current && !ref.current.contains(e.target) && setOpen(false);
        const onKey = (e) => e.key === 'Escape' && setOpen(false);
        document.addEventListener('mousedown', onClick);
        document.addEventListener('keydown', onKey);

        return () => {
            document.removeEventListener('mousedown', onClick);
            document.removeEventListener('keydown', onKey);
        };
    }, [open]);

    const action = (method, url) =>
        router.visit(url, { method, preserveScroll: true, preserveState: true, only: ['admin', 'flash', 'notifications', 'counts'] });

    return (
        <div className="relative" ref={ref}>
            <button
                type="button"
                onClick={() => setOpen((value) => !value)}
                className={cn('relative rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand-700', open && 'bg-brand-50 text-brand-700')}
                aria-label={unread ? `${unread} unread notifications` : 'Notifications'}
                aria-expanded={open}
            >
                <Bell className="h-5 w-5" />
                {unread > 0 && (
                    <span className="absolute top-1 right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                        {unread > 99 ? '99+' : unread}
                    </span>
                )}
            </button>

            {open && (
                <div className="animate-toast-in fixed inset-x-3 top-16 z-50 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-96">
                    <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                        <div>
                            <p className="text-sm font-semibold text-slate-800">Notifications</p>
                            <p className="text-xs text-slate-500">{unread ? `${unread} unread` : 'You are all caught up'}</p>
                        </div>
                        {unread > 0 && (
                            <button
                                type="button"
                                onClick={() => action('post', '/admin/notifications/read-all')}
                                className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-50"
                            >
                                <CheckCheck className="h-4 w-4" /> Mark all as read
                            </button>
                        )}
                    </div>

                    {latest.length ? (
                        <ul className="max-h-[60vh] divide-y divide-slate-100 overflow-y-auto">
                            {latest.map((notification) => {
                                const { icon: Icon, className } = notificationType(notification.type);

                                return (
                                    <li
                                        key={notification.id}
                                        className={cn('group relative flex gap-3 px-4 py-3 hover:bg-slate-50', !notification.read && 'bg-brand-50/40')}
                                    >
                                        <span className={cn('flex h-9 w-9 shrink-0 items-center justify-center rounded-full', className)}>
                                            <Icon className="h-4 w-4" />
                                        </span>
                                        <Link
                                            href={`/admin/notifications/${notification.id}/open`}
                                            onClick={() => setOpen(false)}
                                            className="min-w-0 flex-1 after:absolute after:inset-0"
                                        >
                                            <p className={cn('truncate text-sm', notification.read ? 'text-slate-600' : 'font-semibold text-slate-800')}>
                                                {notification.title}
                                            </p>
                                            {notification.body && <p className="truncate text-xs text-slate-500">{notification.body}</p>}
                                            <p className="mt-0.5 text-[11px] text-slate-400">{notification.time}</p>
                                        </Link>
                                        <div className="relative z-10 flex shrink-0 items-start gap-0.5">
                                            {!notification.read && (
                                                <button
                                                    type="button"
                                                    onClick={() => action('patch', `/admin/notifications/${notification.id}/read`)}
                                                    className="rounded p-1 text-brand-600 hover:bg-brand-100"
                                                    title="Mark as read"
                                                    aria-label="Mark as read"
                                                >
                                                    <Circle className="h-2.5 w-2.5 fill-current" />
                                                </button>
                                            )}
                                            <button
                                                type="button"
                                                onClick={() => action('delete', `/admin/notifications/${notification.id}`)}
                                                className="rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-600 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100"
                                                title="Delete"
                                                aria-label="Delete notification"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    ) : (
                        <div className="px-4 py-10 text-center">
                            <Bell className="mx-auto h-8 w-8 text-slate-300" />
                            <p className="mt-2 text-sm text-slate-500">No notifications yet.</p>
                            <p className="text-xs text-slate-400">New bookings and contact messages will show up here.</p>
                        </div>
                    )}

                    <Link
                        href="/admin/notifications"
                        onClick={() => setOpen(false)}
                        className="block border-t border-slate-100 px-4 py-2.5 text-center text-sm font-semibold text-brand-700 hover:bg-brand-50"
                    >
                        See all notifications
                    </Link>
                </div>
            )}
        </div>
    );
}
