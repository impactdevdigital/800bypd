// Builds WebP copies of the product photos: node scripts/make-webp.mjs
// sm/ (cards, thumbnails, menus) and lg/ (hero, product page) each get a .webp
// next to every .jpg. App\Support\Img serves the .webp when it exists.
import sharp from 'sharp';
import fs from 'node:fs';
import path from 'node:path';

const base = 'public/images/products';
const sizes = { sm: { width: 520, quality: 70 }, lg: { width: 1280, quality: 72 } };
let before = 0, after = 0;

for (const [dir, opt] of Object.entries(sizes)) {
  for (const file of fs.readdirSync(path.join(base, dir))) {
    if (!file.toLowerCase().endsWith('.jpg')) continue;
    const src = path.join(base, dir, file);
    const out = src.replace(/\.jpg$/i, '.webp');
    await sharp(src).resize({ width: opt.width, withoutEnlargement: true }).webp({ quality: opt.quality, effort: 6 }).toFile(out);
    const a = fs.statSync(src).size, b = fs.statSync(out).size;
    before += a; after += b;
    console.log(`${dir}/${file}: ${Math.round(a / 1024)} KB -> ${Math.round(b / 1024)} KB`);
  }
}
console.log(`total ${Math.round(before / 1024)} KB -> ${Math.round(after / 1024)} KB`);
