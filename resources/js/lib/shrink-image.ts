const MAX_WIDTH = 1600;
const MAX_HEIGHT = 4000;

/** Redraws a picture small enough to upload several at once. Throws when the file is not a picture. */
export async function shrinkImage(file: File): Promise<File> {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, MAX_WIDTH / bitmap.width, MAX_HEIGHT / bitmap.height);
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));

    const context = canvas.getContext('2d')!;
    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));

    if (!blob) {
        throw new Error('The picture could not be redrawn.');
    }

    return new File([blob], 'screenshot.jpg', { type: 'image/jpeg' });
}
