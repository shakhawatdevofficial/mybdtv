import { Heart } from 'lucide-react';
import { setFavorite } from '@/lib/favorites';

interface FavoriteButtonProps {
    channelId: number;
    name: string;
    isFavorite: boolean;
    className?: string;
}

export function FavoriteButton({ channelId, name, isFavorite, className = 'size-10' }: FavoriteButtonProps) {
    return (
        <button
            type="button"
            aria-pressed={isFavorite}
            aria-label={`${name} is a favorite`}
            title={isFavorite ? 'Remove from favorites' : 'Add to favorites'}
            onClick={() => setFavorite(channelId, !isFavorite)}
            className={`flex shrink-0 items-center justify-center rounded-lg transition duration-200 hover:bg-accent-100 active:scale-75 ${className}`}
        >
            <Heart className={`size-5 transition-colors duration-200 ${isFavorite ? 'fill-accent-600 text-accent-600' : 'text-slate-700'}`} />
        </button>
    );
}
