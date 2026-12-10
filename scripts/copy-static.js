// scripts/copy-static.js - runs on Vercel before deploy (see vercel.json "buildCommand").
// Copies only the browser files (CSS, JS, images) into public/, which Vercel serves directly.
// The .php files are NOT copied, so their source code can never be downloaded.
const fs = require('fs');
const path = require('path');

const root = path.join(__dirname, '..');
const out = path.join(root, 'public');
const dirs = ['patient/assets', 'patient/css', 'patient/js', 'admin/assets'];

fs.rmSync(out, { recursive: true, force: true });
fs.mkdirSync(out, { recursive: true });
for (const d of dirs) {
  const src = path.join(root, d);
  if (fs.existsSync(src)) {
    fs.cpSync(src, path.join(out, d), { recursive: true });
  }
}
// Vercel wants the output folder to hold at least one file.
fs.writeFileSync(path.join(out, 'robots.txt'), 'User-agent: *\nDisallow: /admin/\n');
console.log('Static files copied to public/');
