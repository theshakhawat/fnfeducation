import { Link, usePage } from '@inertiajs/react';
import { Clock, Mail, MapPin, Phone } from 'lucide-react';
import Logo from '@/Components/Logo';
import SocialIcons from '@/Components/Site/SocialIcons';
import { isExternalUrl } from '@/lib/utils';

export default function Footer({ destinations = [] }) {
    const { site } = usePage().props;
    const footer = site.blocks.footer;
    const columns = 1 + [footer.destinations_enabled, footer.links_enabled && footer.links.length > 0, footer.contact_enabled].filter(Boolean).length;
    const gridColumns = { 1: '', 2: 'lg:grid-cols-2', 3: 'lg:grid-cols-3' }[columns] ?? 'lg:grid-cols-4';

    return (
        <footer id="contact" className="scroll-mt-24 bg-navy-950 text-navy-100">
            <div className={`mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:grid-cols-2 sm:px-6 lg:px-8 ${gridColumns}`}>
                <div>
                    <Logo light />
                    {footer.about && <p className="mt-4 text-sm leading-relaxed text-navy-300">{footer.about}</p>}
                    {footer.show_social && <SocialIcons links={site.social} className="mt-5" />}
                </div>

                {footer.destinations_enabled && (
                    <FooterColumn title={footer.destinations_title}>
                        {destinations.length ? (
                            destinations.slice(0, 6).map((country) => (
                                <FooterLink key={country.id} href={`/courses?country=${country.id}`}>
                                    Study in {country.name}
                                </FooterLink>
                            ))
                        ) : (
                            <FooterLink href="/courses">Browse all courses</FooterLink>
                        )}
                    </FooterColumn>
                )}

                {footer.links_enabled && footer.links.length > 0 && (
                    <FooterColumn title={footer.links_title}>
                        {footer.links.map((link, index) => (
                            <FooterLink key={index} href={link.url} plain={isExternalUrl(link.url) || link.url.includes('#')}>
                                {link.label}
                            </FooterLink>
                        ))}
                    </FooterColumn>
                )}

                {footer.contact_enabled && (
                    <FooterColumn title={footer.contact_title}>
                        <li className="flex gap-3 text-sm">
                            <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-brand-400" />
                            <span className="text-navy-200">{site.address}</span>
                        </li>
                        <li className="flex gap-3 text-sm">
                            <Phone className="mt-0.5 h-4 w-4 shrink-0 text-brand-400" />
                            <div className="space-y-2">
                                {[site.phone, ...(site.extra_phones ?? [])].map((phone) => (
                                    <a key={phone} href={`tel:${phone.replace(/\s|-/g, '')}`} className="block text-navy-200 hover:text-white">
                                        {phone}
                                    </a>
                                ))}
                            </div>
                        </li>
                        <li>
                            <a href={`mailto:${site.email}`} className="flex gap-3 text-sm break-all text-navy-200 hover:text-white">
                                <Mail className="mt-0.5 h-4 w-4 shrink-0 text-brand-400" /> {site.email}
                            </a>
                        </li>
                        <li className="flex gap-3 text-sm">
                            <Clock className="mt-0.5 h-4 w-4 shrink-0 text-brand-400" />
                            <span className="text-navy-200">{site.office_hours}</span>
                        </li>
                    </FooterColumn>
                )}
            </div>
            <div className="border-t border-white/10">
                <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-navy-400 sm:flex-row sm:px-6 lg:px-8">
                    {footer.copyright && <p>{footer.copyright.replaceAll('{year}', new Date().getFullYear())}</p>}
                    {footer.tagline && <p>{footer.tagline}</p>}
                </div>
            </div>
        </footer>
    );
}

function FooterColumn({ title, children }) {
    return (
        <div>
            <h3 className="text-sm font-semibold tracking-wide text-white uppercase">{title}</h3>
            <ul className="mt-4 space-y-3">{children}</ul>
        </div>
    );
}

function FooterLink({ href, plain, children }) {
    const classes = 'text-sm text-navy-200 transition hover:text-white';
    const external = isExternalUrl(href);
    return (
        <li>
            {plain ? (
                <a href={href} className={classes} target={external ? '_blank' : undefined} rel={external ? 'noopener noreferrer' : undefined}>
                    {children}
                </a>
            ) : (
                <Link href={href} className={classes}>
                    {children}
                </Link>
            )}
        </li>
    );
}
