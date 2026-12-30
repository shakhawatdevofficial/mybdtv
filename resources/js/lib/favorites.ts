import { router } from '@inertiajs/react';
import type { LiveChannel } from '@/types';

/** The heart changes at once, and changes back by itself when the server refuses. */
export function setFavorite(channelId: number, isFavorite: boolean) {
    router
        .optimistic<{ favoriteIds: number[] }>(({ favoriteIds }) => ({
            favoriteIds: isFavorite ? [...favoriteIds, channelId] : favoriteIds.filter((id) => id !== channelId),
        }))
        .visit(`/user/favorites/${channelId}`, {
            method: isFavorite ? 'put' : 'delete',
            only: ['favoriteIds'],
            preserveScroll: true,
            preserveState: true,
            showProgress: false,
        });
}

/** Takes a channel off the page with favorites. */
export function removeFavorite(channelId: number) {
    router
        .optimistic<{ channels: LiveChannel[] }>(({ channels }) => ({ channels: channels.filter(({ id }) => id !== channelId) }))
        .delete(`/user/favorites/${channelId}`, { only: ['channels'], preserveScroll: true, showProgress: false });
}
