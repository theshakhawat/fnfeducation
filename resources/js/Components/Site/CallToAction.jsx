import { usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import Button from '@/Components/Button';
import { isExternalUrl } from '@/lib/utils';

/** The red call-to-action banner (Admin → Page Blocks → Call-to-action banner). */
export default function CallToAction() {
    const { cta } = usePage().props.site.blocks;

    return (
        <section className="px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
            <div className="relative mx-auto max-w-7xl overflow-hidden rounded-3xl">
                {cta.image_url && <img src={cta.image_url} alt="" loading="lazy" className="absolute inset-0 h-full w-full object-cover" />}
                <div className="absolute inset-0 bg-linear-to-r from-brand-700 via-brand-600/95 to-brand-600/80" />
                <div className="relative px-6 py-14 sm:px-12 sm:py-16 lg:max-w-2xl lg:py-20">
                    <h2 className="text-3xl font-bold tracking-tight text-white sm:text-4xl">{cta.title}</h2>
                    {cta.text && <p className="mt-4 text-white/90">{cta.text}</p>}
                    <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                        {cta.primary_label && cta.primary_url && (
                            <Button
                                href={cta.primary_url}
                                external={isExternalUrl(cta.primary_url)}
                                size="lg"
                                pill
                                className="bg-white! text-brand-700! hover:bg-brand-50!"
                            >
                                {cta.primary_label} <ArrowRight className="h-4 w-4" />
                            </Button>
                        )}
                        {cta.secondary_label && cta.secondary_url && (
                            <Button
                                href={cta.secondary_url}
                                external={isExternalUrl(cta.secondary_url)}
                                size="lg"
                                variant="ghost"
                                pill
                                className="text-white! ring-1 ring-white/60 hover:bg-white/10!"
                            >
                                {cta.secondary_label}
                            </Button>
                        )}
                    </div>
                </div>
            </div>
        </section>
    );
}
