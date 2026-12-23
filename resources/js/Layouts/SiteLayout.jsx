import { Head, usePage } from '@inertiajs/react';
import Footer from '@/Components/Site/Footer';
import Header from '@/Components/Site/Header';
import Toast from '@/Components/Toast';

export default function SiteLayout({ title, description, destinations, children }) {
    const general = usePage().props.site?.general ?? {};
    const metaDescription = description || general.meta_description || '';

    return (
        <div className="theme-site flex min-h-screen flex-col bg-white">
            <Head title={title}>
                <meta head-key="description" name="description" content={metaDescription} />
                <meta
                    head-key="og:title"
                    property="og:title"
                    content={title ? `${title} ${general.title_separator ?? '|'} ${general.site_name}` : general.site_name}
                />
                <meta head-key="og:description" property="og:description" content={metaDescription} />
            </Head>
            <Toast />
            <Header />
            <main className="flex-1">{children}</main>
            <Footer destinations={destinations} />
        </div>
    );
}
