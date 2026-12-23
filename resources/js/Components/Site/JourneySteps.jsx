import { usePage } from '@inertiajs/react';

/** "Study abroad in N steps" section (Admin → Page Blocks → Study abroad steps). */
export default function JourneySteps({ className = '' }) {
    const { journey } = usePage().props.site.blocks;
    if (!journey.steps.length) return null;

    const columns = { 1: 'lg:grid-cols-1', 2: 'lg:grid-cols-2', 3: 'lg:grid-cols-3' }[journey.steps.length] ?? 'lg:grid-cols-4';

    return (
        <section className={`py-16 sm:py-20 ${className}`}>
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="mb-10 text-center">
                    {journey.eyebrow && <p className="text-sm font-semibold tracking-wide text-brand-600 uppercase">{journey.eyebrow}</p>}
                    <h2 className="mt-2 text-3xl font-bold tracking-tight text-navy-900 sm:text-4xl">{journey.title}</h2>
                </div>
                <ol className={`grid gap-6 sm:grid-cols-2 ${columns}`}>
                    {journey.steps.map((step, index) => (
                        <li key={index} className="relative rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
                            <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-brand-600 text-lg font-bold text-white ring-8 ring-brand-50">
                                {index + 1}
                            </span>
                            <h3 className="mt-5 font-semibold text-navy-900">{step.title}</h3>
                            {step.text && <p className="mt-2 text-sm text-navy-600">{step.text}</p>}
                        </li>
                    ))}
                </ol>
            </div>
        </section>
    );
}
