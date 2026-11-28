// Manifest-driven release staging. Each plugin owns this script and its manifest.
import { spawnSync } from 'node:child_process';
import { createWriteStream } from 'node:fs';
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createHash } from 'node:crypto';
import archiver from 'archiver';

const scripts = path.dirname(fileURLToPath(import.meta.url));
const frontend = path.resolve(scripts, '..');
const root = path.resolve(frontend, '..');
const manifest = JSON.parse(await fs.readFile(path.join(scripts, 'package-manifest.json'), 'utf8'));
const build = path.join(root, 'build');
const staging = path.join(build, manifest.slug);
const hash = data => createHash('sha256').update(data).digest('hex');

function run(command, args, cwd, capture = false, env = process.env) {
  const result = spawnSync(command, args, { cwd, encoding: 'utf8', stdio: capture ? 'pipe' : 'inherit', shell: false, env });
  if (result.error || result.status !== 0) {
    throw new Error(`Required command failed: ${command} ${args.join(' ')}: ${result.error?.message || result.stderr || result.status}`);
  }
  return result.stdout?.trim() || '';
}

async function list(directory) {
  const files = [];
  for (const entry of await fs.readdir(directory, { withFileTypes: true })) {
    const filename = path.join(directory, entry.name);
    if (entry.isSymbolicLink()) throw new Error(`Release inputs must not be symlinks: ${filename}`);
    if (entry.isDirectory()) files.push(...await list(filename));
    else if (entry.isFile()) files.push(filename);
  }
  return files.sort();
}

async function stage() {
  const files = new Set(manifest.requiredFiles);
  for (const [directory, extensions] of Object.entries(manifest.trees)) {
    for (const absolute of await list(path.join(root, directory))) {
      const relative = path.relative(root, absolute).split(path.sep).join('/');
      if (relative.split('/').some(part => part.startsWith('.') || ['tests', 'test', '__tests__', 'node_modules'].includes(part))) continue;
      if (manifest.exclude.some(excluded => relative === excluded || relative.startsWith(excluded))) continue;
      if (extensions.includes(path.extname(relative))) files.add(relative);
    }
  }
  for (const relative of [...files].sort()) {
    const destination = path.join(staging, relative);
    await fs.mkdir(path.dirname(destination), { recursive: true });
    await fs.copyFile(path.join(root, relative), destination);
  }
  // The translation template is generated from exactly the staged source (compiled admin bundle
  // included), so it can never miss a string the archive ships. A fixed creation date, generator name
  // and file comment (the default names the current year) keep the archive reproducible.
  await fs.mkdir(path.join(staging, 'languages'), { recursive: true });
  run('wp', ['i18n', 'make-pot', staging, path.join(staging, 'languages', `${manifest.slug}.pot`),
    `--slug=${manifest.slug}`, `--domain=${manifest.slug}`, '--skip-audit',
    '--file-comment=This file is distributed under the same license as the plugin.',
    `--headers=${JSON.stringify({ 'POT-Creation-Date': '2000-01-01T00:00:00+00:00', 'X-Generator': 'WP-CLI' })}`], root);
  for (const required of manifest.requiredRuntime) await fs.access(path.join(staging, required));
  if (manifest.slug === 'elemacy') {
    const bootstrap = await fs.readFile(path.join(staging, 'elemacy.php'), 'utf8');
    if (!/define\(\s*'ELEMACY_ENV'\s*,\s*'production'\s*\)/.test(bootstrap)) {
      throw new Error('ELEMACY_ENV must explicitly default to production.');
    }
  }
}

async function vendor(version) {
  for (const name of ['composer.json', 'composer.lock']) await fs.copyFile(path.join(root, name), path.join(staging, name));
  // Staging sits inside the git checkout, so Composer would record the current commit as the root
  // package's reference in vendor/composer/installed.php, and every commit (even a docs-only one)
  // would change the shipped archive. Hide git from this run and name the root version explicitly.
  const composerEnv = { ...process.env, GIT_DIR: path.join(staging, '.no-git'), COMPOSER_ROOT_VERSION: version };
  // Composer names the autoloader class ComposerAutoloaderInit<lock content-hash>, so a fresh development
  // install of this checkout and the shipped vendor/ would declare the same class. Any process that loads
  // both (the integration runner loads the checkout's PHPUnit autoloader, then WordPress loads the installed
  // archive) dies with "Cannot declare class ComposerAutoloaderInit...". Give the shipped autoloader its own
  // deterministic suffix; the shipped composer.json is restored unchanged afterwards.
  const shippedComposerJson = await fs.readFile(path.join(staging, 'composer.json'), 'utf8');
  const lock = JSON.parse(await fs.readFile(path.join(staging, 'composer.lock'), 'utf8'));
  const composerJson = JSON.parse(shippedComposerJson);
  composerJson.config = { ...composerJson.config, 'autoloader-suffix': `${manifest.slug.replace(/[^A-Za-z0-9]/g, '_')}_${lock['content-hash']}` };
  await fs.writeFile(path.join(staging, 'composer.json'), JSON.stringify(composerJson, null, 4) + '\n');
  run('composer', ['install', '--no-dev', '--no-scripts', '--no-plugins', '--prefer-dist', '--optimize-autoloader', '--no-interaction'], staging, false, composerEnv);
  await fs.writeFile(path.join(staging, 'composer.json'), shippedComposerJson);
  run('php', ['-r', `
    $root = $argv[1];
    require $root . '/vendor/autoload.php';
    foreach (['autoload_classmap.php', 'autoload_files.php'] as $name) {
      $file = $root . '/vendor/composer/' . $name;
      if (!file_exists($file)) continue;
      foreach (require $file as $target) {
        if (!is_file($target) || strpos(realpath($target), realpath($root) . DIRECTORY_SEPARATOR) !== 0) {
          throw new RuntimeException('Autoload metadata references an absent/external file: ' . $target);
        }
      }
    }
    foreach (require $root . '/vendor/composer/autoload_psr4.php' as $paths) {
      foreach ($paths as $target) if (!is_dir($target)) throw new RuntimeException('Missing autoload directory.');
    }
  `, staging], staging);
  // composer.json stays beside vendor/ so the package describes its own dependencies;
  // the lock also pins development packages that are not shipped.
  await fs.rm(path.join(staging, 'composer.lock'));
}

async function zip(filename, files) {
  await new Promise((resolve, reject) => {
    const output = createWriteStream(filename);
    // One stat at a time: archiver writes an entry when its stat finishes, so parallel stats
    // (its default of 4) reorder entries between runs and change the checksum.
    const archive = archiver('zip', { zlib: { level: 9 }, statConcurrency: 1 });
    output.on('close', resolve);
    output.on('error', reject);
    archive.on('error', reject);
    archive.on('warning', reject);
    archive.pipe(output);
    // Fixed timestamps and ordering keep identical staged inputs reproducible.
    for (const file of files) archive.file(path.join(staging, file.path), {
      name: `${manifest.slug}/${file.path}`, date: new Date('2000-01-01T00:00:00Z'), mode: 0o644,
    });
    archive.finalize().catch(reject);
  });
}

try {
  // Fail before modifying previous artifacts if any required tooling/input is missing.
  for (const command of ['composer', 'php', 'npm', 'git', 'wp']) run(command, ['--version'], root, true);
  for (const name of ['composer.lock', 'src-react/package-lock.json']) await fs.access(path.join(root, name));
  const main = await fs.readFile(path.join(root, `${manifest.slug}.php`), 'utf8');
  const version = main.match(/^\s*\*\s*Version:\s*([0-9][^\s]*)\s*$/m)?.[1];
  if (!version || !/^[0-9A-Za-z.+-]+$/.test(version)) throw new Error('Missing or invalid plugin version.');
  const revision = run('git', ['rev-parse', 'HEAD'], root, true);
  const dirty = run('git', ['status', '--porcelain', '--untracked-files=normal'], root, true) !== '';
  run('npm', ['run', 'build'], frontend);
  await fs.rm(staging, { recursive: true, force: true });
  await fs.mkdir(staging, { recursive: true });
  await stage();
  await vendor(version);
  const files = [];
  for (const filename of await list(staging)) {
    files.push({ path: path.relative(staging, filename).split(path.sep).join('/'), sha256: hash(await fs.readFile(filename)) });
  }
  const filename = path.join(build, `${manifest.slug}-${version}.zip`);
  const temporary = filename + '.partial';
  await zip(temporary, files);
  await fs.rename(temporary, filename);
  const checksum = hash(await fs.readFile(filename));
  const evidence = {
    slug: manifest.slug, version, revision, dirty,
    composerLock: hash(await fs.readFile(path.join(root, 'composer.lock'))),
    frontendLock: hash(await fs.readFile(path.join(frontend, 'package-lock.json'))),
    zipSha256: checksum, files,
  };
  await fs.writeFile(filename + '.manifest.json', JSON.stringify(evidence, null, 2) + '\n');
  await fs.writeFile(filename + '.sha256', `${checksum}  ${path.basename(filename)}\n`);
  await fs.rm(staging, { recursive: true, force: true });
  console.log(`Built ${filename} (${files.length} files); manifest and SHA-256 retained. Source revision ${revision}${dirty ? ' with working-tree changes' : ''}.`);
} catch (error) {
  console.error(`Package build failed: ${error.message}`);
  process.exitCode = 1;
}
