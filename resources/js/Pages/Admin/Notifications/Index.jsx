import { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { Bell, CheckCheck, Circle, CircleDot, Trash2 } from 'lucide-react';
import Button from '@/Components/Button';
import Card from '@/Components/Card';
import EmptyState from '@/Components/EmptyState';
import { ConfirmDialog } from '@/Components/Modal';
import PageHeader from '@/Components/PageHeader';
import Pagination from '@/Components/Pagination';
import AdminLayout from '@/Layouts/AdminLayout';
import { notificationType, notificationTypes } from '@/lib/notifications';
import { cn, formatDate } from '@/lib/utils';

const statusTabs = [
    { value: '', label: 'All' },
    { value: 'unread', label: 'Unread' },
    { value: 'read', label: 'Read' },
];

export default function NotificationsIndex({ notifications, filters, counts }) {
    const [confirming, setConfirming] = useState(null);
    const [processing, setProcessing] = useState(false);

    const filter = (changes) => {
        const query = Object.fromEntries(Object.entries({ ...filters, ...changes }).filter(([, value]) => value));
        router.get('/admin/notifications', query, { preserveState: true, preserveScroll: true, replace: true });
    };

    const action = (method, url, options = {}) => router.visit(url, { method, preserveScroll: true, ...options });

    const deleteMany = () =>
        action('delete', confirming === 'read' ? '/admin/notifications?only=read' : '/admin/notifications', {
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setConfirming(null);
            },
        });

    const readCount = counts.all - counts.unread;

    return (
        <AdminLayout title="Notifications">
            <PageHeader
                title="Notifications"
                description="New bookings and contact messages from the website."
                actions={
                    <>
                        <Button variant="secondary" disabled={!counts.unread} onClick={() => action('post', '/admin/notifications/read-all')}>
                            <CheckCheck className="h-4 w-4" /> Mark all as read
                        </Button>
                        <Button variant="secondary" disabled={!readCount} onClick={() => setConfirming('read')}>
                            <Trash2 className="h-4 w-4" /> Delete read
                        </Button>
                        <Button variant="danger" disabled={!counts.all} onClick={() => setConfirming('all')}>
                            <Trash2 className="h-4 w-4" /> Delete all
                        </Button>
                    </>
                }
            />

            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex gap-1 rounded-lg bg-slate-100 p-1">
                        {statusTabs.map((tab) => (
                            <button
                                key={tab.value}
                                type="button"
                                onClick={() => filter({ status: tab.value })}
                                className={cn(
                                    'flex-1 rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap sm:flex-none',
                                    (filters.status ?? '') === tab.value ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-800',
                                )}
                            >
                                {tab.label}
                                {tab.value === 'unread' && counts.unread > 0 && (
                                    <span className="ml-1.5 rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-bold text-white">{counts.unread}</span>
                                )}
                                {tab.value === '' && <span className="ml-1.5 text-xs text-slate-400">{counts.all}</span>}
                            </button>
                        ))}
                    </div>
                    <select
                        value={filters.type ?? ''}
                        onChange={(e) => filter({ type: e.target.value })}
                        className="h-10 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 focus:outline-none"
                        aria-label="Filter by type"
                    >
                        <option value="">All types</option>
                        <option value="consultation">{notificationTypes.consultation.label}</option>
                        <option value="message">{notificationTypes.message.label}</option>
                    </select>
                </div>

                {notifications.data.length ? (
                    <ul className="divide-y divide-slate-100">
                        {notifications.data.map((notification) => {
                            const { icon: Icon, className } = notificationType(notification.type);

                            return (
                                <li key={notification.id} className={cn('flex gap-3 px-4 py-4 sm:gap-4 sm:px-6', !notification.read && 'bg-brand-50/40')}>
                                    <span className={cn('flex h-10 w-10 shrink-0 items-center justify-center rounded-full', className)}>
                                        <Icon className="h-5 w-5" />
                                    </span>
                                    <Link href={`/admin/notifications/${notification.id}/open`} className="min-w-0 flex-1">
                                        <p
                                            className={cn(
                                                'flex items-center gap-2 text-sm',
                                                notification.read ? 'text-slate-600' : 'font-semibold text-slate-800',
                                            )}
                                        >
                                            {!notification.read && <span className="h-2 w-2 shrink-0 rounded-full bg-brand-600" aria-label="Unread" />}
                                            <span className="truncate">{notification.title}</span>
                                        </p>
                                        {notification.body && <p className="mt-0.5 truncate text-sm text-slate-500">{notification.body}</p>}
                                        <p className="mt-1 text-xs text-slate-400" title={formatDate(notification.created_at)}>
                                            {notification.time}
                                        </p>
                                    </Link>
                                    <div className="flex shrink-0 items-start gap-1">
                                        {notification.read ? (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="Mark as unread"
                                                aria-label="Mark as unread"
                                                onClick={() => action('patch', `/admin/notifications/${notification.id}/unread`)}
                                            >
                                                <CircleDot className="h-4 w-4" />
                                            </Button>
                                        ) : (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="Mark as read"
                                                aria-label="Mark as read"
                                                onClick={() => action('patch', `/admin/notifications/${notification.id}/read`)}
                                            >
                                                <Circle className="h-4 w-4" />
                                            </Button>
                                        )}
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title="Delete"
                                            aria-label="Delete notification"
                                            className="hover:bg-red-50! hover:text-red-600!"
                                            onClick={() => action('delete', `/admin/notifications/${notification.id}`)}
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </Button>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                ) : (
                    <EmptyState icon={Bell} title="No notifications" description="New bookings and contact messages will appear here." />
                )}

                <Pagination meta={notifications} />
            </Card>

            <ConfirmDialog
                show={confirming !== null}
                onClose={() => setConfirming(null)}
                onConfirm={deleteMany}
                processing={processing}
                title={confirming === 'read' ? 'Delete read notifications?' : 'Delete all notifications?'}
                message={
                    confirming === 'read'
                        ? `${readCount} read notification(s) will be deleted. Bookings and messages are not affected.`
                        : `All ${counts.all} notification(s) will be deleted. Bookings and messages are not affected.`
                }
                confirmText={confirming === 'read' ? 'Delete read' : 'Delete all'}
            />
        </AdminLayout>
    );
}
