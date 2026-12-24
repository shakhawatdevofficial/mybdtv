import { router } from '@inertiajs/react';
import { useState } from 'react';

interface Row {
    id: number;
}

/** The switches and the confirmed delete of a list of channels or categories. */
export function useRowActions<Item extends Row>(url: string) {
    const [savingId, setSavingId] = useState<number | null>(null);
    const [itemToDelete, setItemToDelete] = useState<Item | null>(null);
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const saveChange = (item: Item, change: Partial<{ is_active: boolean; is_featured: boolean; pricing: 'free' | 'paid' }>) => {
        router.patch(
            `${url}/${item.id}/flags`,
            change,
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setSavingId(item.id),
                onFinish: () => setSavingId(null),
            },
        );
    };

    const askToDelete = (item: Item) => {
        setItemToDelete(item);
        setIsConfirmOpen(true);
    };

    const deleteItem = () => {
        router.delete(`${url}/${itemToDelete?.id}`, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setIsDeleting(true),
            onFinish: () => {
                setIsDeleting(false);
                setIsConfirmOpen(false);
            },
        });
    };

    return {
        savingId,
        saveChange,
        askToDelete,
        itemToDelete,
        confirmProps: { isOpen: isConfirmOpen, isProcessing: isDeleting, onConfirm: deleteItem, onClose: () => setIsConfirmOpen(false) },
    };
}
