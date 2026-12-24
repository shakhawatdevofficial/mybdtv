import '@inertiajs/core';
import type { AuthUser } from '@/types';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            auth: { user: AuthUser | null };
            flash: { success: string | null; error: string | null };
        };
    }
}
