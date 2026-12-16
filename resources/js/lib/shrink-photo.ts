const MAX_SIDE = 1200;

/**
 * Make a photo small enough to upload and to load fast in the shop. Photos from
 * a phone are often bigger than the server accepts.
 */
export async function shrinkPhoto(
    file: File,
    maxSide = MAX_SIDE,
): Promise<File> {
    const image = await createImageBitmap(file);
    const scale = Math.min(1, maxSide / Math.max(image.width, image.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(image.width * scale);
    canvas.height = Math.round(image.height * scale);

    const context = canvas.getContext('2d');

    if (!context) {
        throw new Error('This browser cannot draw pictures.');
    }

    // JPEG has no transparency, so see-through parts become white.
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    image.close();

    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, 'image/jpeg', 0.85),
    );

    if (!blob) {
        throw new Error('The photo could not be made smaller.');
    }

    return new File([blob], 'photo.jpg', { type: 'image/jpeg' });
}
