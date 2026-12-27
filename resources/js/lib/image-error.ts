/** Laravel names the errors of uploaded files "images", "images.0" and so on. One of them is enough to show. */
export function imageError(errors: Partial<Record<string, string>>) {
    return Object.entries(errors).find(([field]) => field === 'images' || field.startsWith('images.'))?.[1];
}
