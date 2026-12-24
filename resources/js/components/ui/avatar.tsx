interface AvatarProps {
    name: string;
    photoUrl: string | null;
    className?: string;
}

export function Avatar({ name, photoUrl, className = 'size-9 text-sm' }: AvatarProps) {
    if (photoUrl) {
        return <img src={photoUrl} alt="" className={`shrink-0 rounded-full object-cover ${className}`} />;
    }

    const words = name.trim().split(/\s+/);
    const initials = [words[0], words.length > 1 ? words[words.length - 1] : ''].map((word) => Array.from(word)[0] ?? '').join('');

    return (
        <span
            aria-hidden="true"
            className={`flex shrink-0 items-center justify-center rounded-full bg-emerald-100 font-semibold text-emerald-800 uppercase ${className}`}
        >
            {initials}
        </span>
    );
}
