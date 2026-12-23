export const consultationStatusTone = {
    pending: 'amber',
    confirmed: 'blue',
    completed: 'green',
    cancelled: 'gray',
};

/** "14:30" -> "2:30 PM" */
export function formatTime(value) {
    if (!value) return '—';
    const [h, m] = value.split(':').map(Number);
    return `${((h + 11) % 12) + 1}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`;
}

/** wa.me link; local Bangladeshi numbers (01XXXXXXXXX) get the 880 country code. */
export function whatsappUrl(phone = '') {
    let digits = phone.replace(/\D/g, '');
    if (digits.startsWith('0')) digits = `88${digits}`;
    return `https://wa.me/${digits}`;
}
