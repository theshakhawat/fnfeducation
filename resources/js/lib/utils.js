/** Join class names, skipping falsy values. */
export function cn(...classes) {
    return classes.filter(Boolean).join(' ');
}

export function formatDate(value, options = { day: '2-digit', month: 'short', year: 'numeric' }) {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-GB', options);
}

export function formatMoney(amount, currency = 'USD') {
    if (amount === null || amount === undefined || amount === '') return '—';
    try {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency, maximumFractionDigits: 0 }).format(amount);
    } catch {
        return `${currency} ${Number(amount).toLocaleString()}`;
    }
}

const minorWords = ['of', 'the', 'and', 'for', 'at', 'in', '&'];

export function initials(name = '') {
    return name
        .split(' ')
        .filter((word) => word && !minorWords.includes(word.toLowerCase()))
        .slice(0, 2)
        .map((part) => part[0].toUpperCase())
        .join('');
}

const monthOrder = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

/** Sort intake month names in calendar order. */
export function sortMonths(months = []) {
    return [...months].sort((a, b) => monthOrder.indexOf(a) - monthOrder.indexOf(b));
}

/** True for full web addresses (they open with a plain link, not an Inertia visit). */
export function isExternalUrl(url = '') {
    return /^https?:\/\//i.test(url);
}
