import { Monitor, Smartphone, Tablet } from 'lucide-react';

export const deviceIcons = { mobile: Smartphone, desktop: Monitor, tablet: Tablet };

/** "Windows · Chrome", or the device type when neither is known. */
export function deviceSummary(visitor) {
    return [visitor.os, visitor.browser].filter(Boolean).join(' · ') || visitor.device_label;
}
