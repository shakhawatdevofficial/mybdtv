export type Role = 'admin' | 'reseller' | 'isp' | 'user';

/** The signed-in user, shared with every page. */
export interface AuthUser {
    name: string;
    email: string;
    role: Role;
    role_label: string;
    photo_url: string | null;
    dashboard_url: string;
}

/** Matches App\Http\Resources\UserResource. */
export interface UserData {
    id: number;
    name: string;
    email: string;
    phone: string;
    role: Role;
    role_label: string;
    is_active: boolean;
    photo_url: string | null;
    joined_at: string | null;
}

export interface RoleOption {
    value: Role;
    label: string;
}

/** Matches App\Http\Resources\ChannelCategoryResource. */
export interface ChannelCategoryData {
    id: number;
    name: string;
    slug: string;
    image_url: string | null;
    is_active: boolean;
    is_featured: boolean;
    sort_order: number;
    channels_count?: number;
}

/** Matches App\Http\Resources\ChannelResource. */
export interface ChannelData {
    id: number;
    name: string;
    slug: string;
    logo_url: string | null;
    category_id: number;
    category_name?: string;
    pricing: 'free' | 'paid';
    pricing_label: string;
    is_active: boolean;
    is_featured: boolean;
    sort_order: number;
}

/** Matches App\Http\Resources\PackageResource. */
export interface PackageData {
    id: number;
    name: string;
    description: string | null;
    /** Whole taka for the whole period. */
    price: number;
    months: number;
    channel_count: number;
    device_count: number;
    is_active: boolean;
    is_featured: boolean;
    sort_order: number;
}

/** The parts of a channel, category and package that visitors receive. */
export type PublicChannel = Pick<ChannelData, 'id' | 'name' | 'logo_url'>;
export type PublicCategory = Pick<ChannelCategoryData, 'name' | 'slug' | 'image_url'>;
export type PublicPackage = Omit<PackageData, 'is_active' | 'sort_order'>;

export interface SelectOption {
    value: string;
    label: string;
}

export interface Paginated<Item> {
    data: Item[];
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
}

/** Matches App\Http\Resources\NotificationResource. */
export interface NotificationData {
    id: string;
    kind: 'announcement' | 'account' | 'new-user' | 'security' | 'support';
    title: string;
    body: string;
    is_read: boolean;
    sent_at: string;
    sent_ago: string;
}

export type TicketStatus = 'open' | 'processing' | 'answered' | 'closed';

/** Matches App\Http\Resources\SupportTicketResource. */
export interface SupportTicketData {
    id: number;
    subject: string;
    status: TicketStatus;
    status_label: string;
    opened_at: string;
    updated_ago: string;
}

/** Only admins receive the owner of a ticket. */
export type AdminTicketData = SupportTicketData & { user: UserData };

/** Matches App\Http\Resources\SupportMessageResource. */
export interface SupportMessageData {
    id: number;
    body: string;
    is_from_support: boolean;
    sender_name: string;
    sender_photo_url: string | null;
    sent_at: string;
    images: string[];
}
