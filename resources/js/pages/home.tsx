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

export default function Home() {
    return (
        <>
            <Head title="Live TV, Sports & Entertainment" />
            <SiteHeader />
            <main className="reveal-sections">
                <HeroSection />
                <LiveChannelsSection />
                <SportsEventsSection />
                <CategoriesSection />
                <WhySection />
                <QualitySection />
                <PartnersSection />
                <PackagesSection />
                <OffersSection />
                <AppSection />
                <ContactSection />
            </main>
            <SiteFooter />
        </>
    );
}
