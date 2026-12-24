import {
    Film,
    Layers,
    type LucideIcon,
    Monitor,
    MonitorSmartphone,
    Newspaper,
    Palette,
    ShieldCheck,
    Trophy,
    Tv,
    Users,
    Volume2,
    Zap,
} from 'lucide-react';

const image = (name: string) => `/images/home/${name}`;

export const PLAY_STORE_URL = 'https://play.google.com/store/apps/details?id=com.mybdtv.app';

export interface Channel {
    name: string;
    /** Shown instead of the TV icon when set. */
    logo?: string;
    iconColor: string;
    tint: string;
}

export const channels: Channel[] = [
    { name: 'News 24 HD', iconColor: '#0a4da8', tint: '#eefbfc' },
    { name: 'Sports+', iconColor: '#1a7431', tint: '#f0f6f1' },
    { name: 'NTV', iconColor: '#14b8a6', tint: '#fff4f4' },
    { name: 'Somoy TV', iconColor: '#f97316', tint: '#fff6f0' },
    { name: 'Zee Bangla', iconColor: '#3b82f6', tint: '#f2f6fe' },
    { name: 'Sony Sports Ten 1 HD', iconColor: '#8b5cf6', tint: '#f7f6ff' },
    { name: 'Movie Time', iconColor: '#701043', tint: '#f6f1f3' },
    { name: 'Channel i', iconColor: '#1a7431', tint: '#fef3f5' },
];

export interface SportsEvent {
    title: string;
    league: string;
    image: string;
    isLive: boolean;
}

export const sportsEvents: SportsEvent[] = [
    { title: 'Bangladesh vs India — Live', league: 'T20 International Series', image: image('event-cricket.webp'), isLive: true },
    { title: 'Real Madrid vs Barcelona', league: 'La Liga El Clasico', image: image('event-football.webp'), isLive: true },
    { title: 'Premier League Night', league: 'English Premier League', image: image('event-premier-league.webp'), isLive: false },
    { title: 'BPL T20 Qualifier', league: 'Bangladesh Premier League', image: image('event-bpl.webp'), isLive: false },
    { title: 'Champions League Clash', league: 'UEFA Champions League', image: image('event-champions-league.webp'), isLive: false },
];

export interface Category {
    name: string;
    icon: LucideIcon;
    from: string;
    to: string;
}

export const categories: Category[] = [
    { name: 'Bangladesh Channels', icon: Tv, from: '#1f9050', to: '#064e26' },
    { name: 'Premium Sports Live Coverage', icon: Trophy, from: '#1c7030', to: '#05330e' },
    { name: 'Movies & Entertainment', icon: Film, from: '#d62f35', to: '#7a0d12' },
    { name: 'Entertainment', icon: Film, from: '#1a57aa', to: '#052355' },
    { name: 'Kids Channels', icon: Tv, from: '#9f2bab', to: '#4d0d59' },
    { name: 'News Channels', icon: Newspaper, from: '#1d7433', to: '#063610' },
];

export const benefits: { title: string; description: string; icon: LucideIcon }[] = [
    { title: 'HD Picture & Sound', description: 'Crystal clear picture and immersive sound quality.', icon: Tv },
    { title: 'Wide Channel Choice', description: 'Access a variety of local and international TV channels.', icon: Layers },
    { title: 'Easy Recharge', description: 'Recharge instantly with multiple payment options.', icon: Zap },
    { title: 'Parental Controls', description: 'Keep your family safe with child-friendly viewing controls.', icon: ShieldCheck },
    { title: 'Watch on Multiple Devices', description: 'Enjoy MyBDTV on TV, mobile, tablet and more.', icon: MonitorSmartphone },
];

export const qualityPoints: { label: string; icon: LucideIcon }[] = [
    { label: 'Sharper & clearer picture', icon: Monitor },
    { label: 'More vibrant colours', icon: Palette },
    { label: 'Smoother viewing experience', icon: Layers },
    { label: 'Enhanced sound quality', icon: Volume2 },
];

export const partners = [
    { name: 'Banglalink', logo: image('partner-banglalink.webp') },
    { name: 'bdjobs.com', logo: image('partner-bdjobs.webp') },
    { name: 'Betelco', logo: image('partner-betelco.webp') },
    { name: 'bKash', logo: image('partner-bkash.webp') },
    { name: 'Fingerprint Technology', logo: image('partner-fingerprint.webp') },
    { name: 'MyBDsms', logo: image('partner-mybdsms.webp') },
];

export interface Plan {
    name: string;
    description: string;
    price: number;
    period: string;
    channels: string;
    devices: string;
    icon: LucideIcon;
    isPopular: boolean;
}

export const plans: Plan[] = [
    {
        name: 'Basic',
        description: 'Basic entertainment package.',
        price: 200,
        period: '3 months',
        channels: '100+ Channels',
        devices: '1 Device',
        icon: Tv,
        isPopular: false,
    },
    {
        name: 'Standard',
        description: 'Family entertainment package.',
        price: 200,
        period: '3 months',
        channels: '150+ Channels',
        devices: '2 Devices',
        icon: Users,
        isPopular: true,
    },
];

export interface Offer {
    badge: string;
    badgeClass: string;
    title: string;
    lead: string;
    amount: string;
    description: string;
    action: string;
    href: string;
    image: string;
    imageClass: string;
    cardClass: string;
}

export const offers: Offer[] = [
    {
        badge: 'Limited Time',
        badgeClass: 'bg-brand-red text-white',
        title: 'Subscription Discount',
        lead: 'Save Up to',
        amount: '40%',
        description: 'Get higher channel packages at a special discounted price.',
        action: 'Subscribe Now',
        href: '#packages',
        image: image('offer-calendar.webp'),
        imageClass: 'right-[22px] top-[80px] w-[112px]',
        cardClass:
            'border-[#0b7a55] shadow-[0_0_24px_rgba(16,185,129,0.16)] bg-[radial-gradient(circle_at_80%_45%,#044a34_0%,#03402c_35%,#021d15_85%)]',
    },
    {
        badge: 'Special Offer',
        badgeClass: 'bg-[#fcc816] text-slate-950',
        title: 'Recharge Bonus',
        lead: 'Get Extra',
        amount: '10%',
        description: 'On every successful recharge, get up to 10% bonus balance.',
        action: 'Recharge Now',
        href: '#recharge',
        image: image('offer-recharge.webp'),
        imageClass: 'right-[9px] top-[81px] w-[128px]',
        cardClass:
            'border-[#a5690c] shadow-[0_0_24px_rgba(245,158,11,0.16)] bg-[radial-gradient(circle_at_80%_45%,#454213_0%,#393410_35%,#221608_85%)]',
    },
    {
        badge: 'Best Value',
        badgeClass: 'bg-[#a64dfb] text-white',
        title: 'Annual Subscription',
        lead: 'Save',
        amount: '40%',
        description: 'Enjoy a full year of non-stop entertainment at the best price.',
        action: 'View Annual Plan',
        href: '#packages',
        image: image('offer-tv.webp'),
        imageClass: 'right-[14px] top-[104px] w-[122px]',
        cardClass:
            'border-[#6c36a3] shadow-[0_0_24px_rgba(168,85,247,0.16)] bg-[radial-gradient(circle_at_80%_45%,#32215a_0%,#281b45_35%,#170b27_85%)]',
    },
];

export const supportTopics = ['Subscription & Packages', 'Recharge & Payment', 'Technical Support', 'Other'];
