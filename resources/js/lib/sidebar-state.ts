import { useSyncExternalStore } from 'react';

const STORAGE_KEY = 'panel-sidebar-collapsed';
const listeners = new Set<() => void>();

function subscribe(listener: () => void) {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

/** Remember in this browser whether the desktop sidebar shows icons only. */
export function useSidebarCollapsed() {
    const isCollapsed = useSyncExternalStore(
        subscribe,
        () => localStorage.getItem(STORAGE_KEY) === '1',
        () => false,
    );

    const toggle = () => {
        localStorage.setItem(STORAGE_KEY, isCollapsed ? '0' : '1');
        listeners.forEach((listener) => listener());
    };

    return { isCollapsed, toggle };
}
