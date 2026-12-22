/**
 * <input type="file" data-resize-photos>: shrinks the pictures in the browser before upload.
 * A phone photo goes from several MB to a few hundred KB: the upload is fast on mobile data
 * and stays under the server limits. Any file the browser cannot read is sent as it is.
 */
const MAX_SIDE = 1920;

async function shrink(file) {
    try {
        const image = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const ratio = Math.min(1, MAX_SIDE / Math.max(image.width, image.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * ratio);
        canvas.height = Math.round(image.height * ratio);

        const context = canvas.getContext('2d');
        context.fillStyle = '#fff'; // transparent PNGs must not turn black in JPEG
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        image.close();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));

        return blob && blob.size < file.size
            ? new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' })
            : file;
    } catch {
        return file;
    }
}

export default function registerPhotoResize() {
    document.addEventListener('change', async (event) => {
        const input = event.target;
        if (!input.matches?.('input[type="file"][data-resize-photos]') || !input.files.length) return;

        // No submitting while the originals are still in the field.
        const buttons = [...(input.form?.querySelectorAll('[type="submit"]') ?? [])];
        buttons.forEach((button) => (button.disabled = true));
        try {
            const transfer = new DataTransfer();
            for (const file of input.files) transfer.items.add(await shrink(file)); // one at a time: phones have little memory
            input.files = transfer.files;
        } finally {
            buttons.forEach((button) => (button.disabled = false));
        }
    });
}
