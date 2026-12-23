import {
    BookOpenCheck,
    Briefcase,
    FileCheck,
    Globe,
    GraduationCap,
    HandCoins,
    House,
    Landmark,
    Languages,
    MessagesSquare,
    PlaneTakeoff,
    ShieldCheck,
    Sparkles,
    Stamp,
} from 'lucide-react';

/** Must match App\Models\Service::ICONS. */
export const serviceIcons = {
    'messages-square': MessagesSquare,
    'book-open-check': BookOpenCheck,
    'file-check': FileCheck,
    'hand-coins': HandCoins,
    stamp: Stamp,
    'plane-takeoff': PlaneTakeoff,
    'graduation-cap': GraduationCap,
    languages: Languages,
    house: House,
    briefcase: Briefcase,
    'shield-check': ShieldCheck,
    landmark: Landmark,
    globe: Globe,
    sparkles: Sparkles,
};

export function ServiceIcon({ name, className }) {
    const Icon = serviceIcons[name] ?? Sparkles;
    return <Icon className={className} />;
}
