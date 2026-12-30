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
    packages?: { id: number; name: string }[];
    is_active: boolean;
    is_featured: boolean;
    sort_order: number;
}

/** Matches App\Http\Resources\PackageResource. */
export interface PackageData {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    /** Whole taka for the whole period. */
    price: number;
    months: number;
    channel_count: number;
    device_count: number;
    features: string[];
    is_active: boolean;
    is_featured: boolean;
    sort_order: number;
}

/** The parts of a channel, category and package that visitors receive. */
export type PublicChannel = Pick<ChannelData, 'id' | 'name' | 'logo_url'> & { is_paid: boolean };

/** Matches App\Support\LiveChannels. */
export interface LiveChannel extends PublicChannel {
    category_id: number;
}

export interface LiveCategory {
    id: number;
    name: string;
}

/** The channel in the player. Without a streaming URL, the viewer first needs one of the packages. */
export interface WatchedChannel extends PublicChannel {
    category_id: number;
    category_name: string;
    stream_url: string | null;
    packages: Pick<PackageData, 'name' | 'slug' | 'price' | 'months'>[];
}

export type PublicCategory = Pick<ChannelCategoryData, 'name' | 'slug' | 'image_url'>;
export type PublicPackage = Omit<PackageData, 'is_active' | 'sort_order'>;

export type OrderStatus = 'pending' | 'paid' | 'failed' | 'cancelled';
export type SubscriptionStatus = 'active' | 'upcoming' | 'ended' | 'replaced';

/** Matches App\Http\Resources\SubscriptionResource. */
export interface SubscriptionData {
    id: number;
    package_name: string;
    starts_at: string;
    ends_at: string;
    status: SubscriptionStatus;
    status_label: string;
    days_left: number | null;
}

/** Matches App\Http\Resources\OrderResource. Lists leave out the payment and subscription. */
export interface OrderData {
    number: string;
    package_name: string;
    months: number;
    coupon_code: string | null;
    subtotal: number;
    discount: number;
    total: number;
    status: OrderStatus;
    status_label: string;
    ordered_at: string;
    paid_at: string | null;
    customer: { name: string; email: string; phone: string };
    payment?: { gateway: string; transaction_id: string; gateway_number: string | null; method: string | null } | null;
    subscription?: SubscriptionData | null;
}

/** What a user has right now. Matches App\Support\SubscriptionPlan::current(). */
export interface CurrentSubscription {
    package_name: string;
    package_slug: string | null;
    starts_at: string;
    ends_at: string;
    days_left: number;
    percent_left: number;
}

/** Matches App\Http\Resources\CouponResource. */
export interface CouponData {
    id: number;
    code: string;
    type: 'percent' | 'fixed';
    value: number;
    max_discount: number | null;
    min_amount: number | null;
    usage_limit: number | null;
    per_user_limit: number | null;
    starts_at: string | null;
    ends_at: string | null;
    ends_label: string | null;
    is_expired: boolean;
    is_active: boolean;
    packages: { id: number; name: string }[];
}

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
    kind: 'announcement' | 'account' | 'new-user' | 'security' | 'support' | 'order';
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
