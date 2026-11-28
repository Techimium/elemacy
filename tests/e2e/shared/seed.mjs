import { execFileSync } from 'node:child_process';
import { mkdtempSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { php } from './environment.mjs';

const script = fileURLToPath(new URL('./seed-page.php', import.meta.url));
const run = (...args) => JSON.parse(execFileSync(php, [script, ...args.map(String)], { encoding: 'utf8', timeout: 60000 }));

/** An Elementor page owned by the run author whose _elementor_data is exactly `elements`. */
export function seedElementorPage(manifest, elements) {
  const directory = mkdtempSync(path.join(tmpdir(), 'elemacy-seed-'));
  try {
    const file = path.join(directory, 'elements.json');
    writeFileSync(file, JSON.stringify(elements));
    return run('page', manifest, file).page;
  } finally {
    rmSync(directory, { recursive: true, force: true });
  }
}

/** An empty Elementor page with an ACF Pro gallery field and three images, or { skip } without ACF Pro. */
export function seedAcfGalleryPage(manifest) {
  return run('acf-gallery', manifest);
}
