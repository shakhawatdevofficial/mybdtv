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
    photo_url: string | null;
    joined_at: string | null;
}

export interface RoleOption {
    value: Role;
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
