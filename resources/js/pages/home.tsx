import { Head } from '@inertiajs/react';
import { AppSection } from '@/components/home/app-section';
import { CategoriesSection, LiveChannelsSection, SportsEventsSection } from '@/components/home/browse-sections';
import { ContactSection } from '@/components/home/contact-section';
import { HeroSection } from '@/components/home/hero-section';
import { OffersSection } from '@/components/home/offers-section';
import { PackagesSection } from '@/components/home/packages-section';
import { PartnersSection } from '@/components/home/partners-section';
import { QualitySection } from '@/components/home/quality-section';
import { WhySection } from '@/components/home/why-section';
import { SiteFooter } from '@/components/site-footer';
import { SiteHeader } from '@/components/site-header';
import type { PublicCategory, PublicChannel, PublicPackage } from '@/types';

interface HomeProps {
    channels: PublicChannel[];
    categories: PublicCategory[];
    packages: PublicPackage[];
}

export default function Home({ channels, categories, packages }: HomeProps) {
    return (
        <>
            <Head title="Live TV, Sports & Entertainment" />
            <SiteHeader />
            <main className="reveal-sections">
                <HeroSection />
                <LiveChannelsSection channels={channels} />
                <SportsEventsSection />
                <CategoriesSection categories={categories} />
                <WhySection />
                <QualitySection />
                <PartnersSection />
                <PackagesSection packages={packages} />
                <OffersSection />
                <AppSection />
                <ContactSection />
            </main>
            <SiteFooter />
        </>
    );
}
