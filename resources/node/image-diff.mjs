// Usage: node image-diff.mjs before.png after.png diff.png
// Prints {"pixels": <how many differ>}.
import { readFileSync, writeFileSync } from 'node:fs';
import pixelmatch from 'pixelmatch';
import { PNG } from 'pngjs';

const [beforePath, afterPath, diffPath] = process.argv.slice(2);

const before = PNG.sync.read(readFileSync(beforePath));
const after = PNG.sync.read(readFileSync(afterPath));

const width = Math.max(before.width, after.width);
const height = Math.max(before.height, after.height);

// Pages grow and shrink, but only images of the same size can be compared.
function pad(image) {
    if (image.width === width && image.height === height) {
        return image;
    }

    const padded = new PNG({ width, height, fill: true });
    padded.data.fill(255);
    PNG.bitblt(image, padded, 0, 0, image.width, image.height, 0, 0);

    return padded;
}

const diff = new PNG({ width, height });
const pixels = pixelmatch(pad(before).data, pad(after).data, diff.data, width, height, { threshold: 0.1 });

writeFileSync(diffPath, PNG.sync.write(diff));

console.log(JSON.stringify({ pixels }));
