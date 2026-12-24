/* A phone photo is 4 MB and up. At 1600 pixels it is a tenth of that and still shows a cracked tile. */
const EDGE = 1600;

/** A smaller JPEG. The redraw also drops the GPS position the camera wrote in the file. */
export async function shrink(file) {
    const image = await createImageBitmap(file, { imageOrientation: 'from-image' });

    try {
        const scale = Math.min(1, EDGE / Math.max(image.width, image.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);

        return await new Promise((resolve, reject) => {
            canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('empty'))), 'image/jpeg', 0.8);
        });
    } finally {
        image.close();
    }
}
