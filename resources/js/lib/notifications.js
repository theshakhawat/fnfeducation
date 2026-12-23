import { Bell, CalendarCheck2, Mail } from 'lucide-react';

/** How each kind of admin notification is shown: its icon, colours and filter label. */
export const notificationTypes = {
    consultation: { icon: CalendarCheck2, label: 'Bookings', className: 'bg-brand-50 text-brand-700' },
    message: { icon: Mail, label: 'Messages', className: 'bg-sky-50 text-sky-700' },
    general: { icon: Bell, label: 'Other', className: 'bg-slate-100 text-slate-600' },
};

export function notificationType(type) {
    return notificationTypes[type] ?? notificationTypes.general;
}
