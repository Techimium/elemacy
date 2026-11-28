#!/usr/bin/env python3
"""Verify a generated archive against its retained manifest, its runtime exclusions and the release gate.

Beyond the archive itself this checks that the plugin header version, the runtime version constant and
(for Free) the readme stable tag agree, that the readme's tested-up-to value matches the WordPress version
CI pins, that the readme changelog has a section for this version, that the WordPress.org listing assets
the deploy workflow publishes exist, and that every shipped file carrying a third-party license header is
covered by docs/THIRD-PARTY.md. `--root` points the source-level checks at another plugin root (used to
exercise deliberately broken inputs); the archive is always checked as given. The archive must ship
composer.json whenever it ships vendor/, and must have been built from a clean tree at exactly the revision
being released (`--release-revision`, default the root's HEAD): an artifact built from an older revision is
stale and rejected.
"""
import argparse
import hashlib
import json
import os
import re
from pathlib import Path, PurePosixPath
import shutil
import stat
import subprocess
import sys
import tempfile
import zipfile

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('archive', type=Path)
parser.add_argument('--check-missing-tools', action='store_true')
parser.add_argument('--root', type=Path, default=Path(__file__).resolve().parent.parent.parent, help='Plugin root for the source-level release checks.')
parser.add_argument('--release-revision', help='Commit being released. Defaults to the root\'s HEAD.')
parser.add_argument('--tag', help='Require this Git tag to match the stable plugin version (vX.Y.Z).')
args = parser.parse_args()
archive = args.archive.resolve()
root = args.root.resolve()
problems = []

def fail(message):
    problems.append(message)

evidence = json.loads(Path(str(archive) + '.manifest.json').read_text())
slug = evidence['slug']
free = slug == 'elemacy'
LICENSE_HEADER = re.compile(rb'@license|Licensed under|MIT License|Copyright \(c\)')

with zipfile.ZipFile(archive) as package:
    names = package.namelist()
    expected = [slug + '/' + entry['path'] for entry in evidence['files']]
    if len(set(names)) != len(names) or len(set(expected)) != len(expected):
        fail('Archive or manifest contains duplicate paths.')
    if sorted(names) != sorted(expected):
        fail('Archive paths differ from manifest.')
    for entry in evidence['files']:
        name = slug + '/' + entry['path']
        if name not in names:
            continue
        if hashlib.sha256(package.read(name)).hexdigest() != entry['sha256']:
            fail('Checksum mismatch: ' + entry['path'])
    rules = json.loads((root / 'src-react/scripts/package-manifest.json').read_text())
    for required in rules['requiredFiles'] + rules['requiredRuntime'] + ['vendor/autoload.php', 'composer.json']:
        if slug + '/' + required not in names:
            fail('Required production file missing: ' + required)
    for name in names:
        parts = PurePosixPath(name).parts
        if not name.startswith(slug + '/') or '\\' in name or any(part in {'.', '..'} for part in name.split('/')) or any(part.startswith('.') for part in parts):
            fail('Unsafe archive path: ' + name)
        if stat.S_ISLNK(package.getinfo(name).external_attr >> 16):
            fail('Symlink shipped: ' + name)
        relative = name[len(slug) + 1:]
        allowed = relative in rules['requiredFiles'] or relative == 'composer.json' or relative.startswith('vendor/')
        for tree, extensions in rules['trees'].items():
            allowed = allowed or (relative.startswith(tree + '/') and PurePosixPath(relative).suffix in extensions)
        if not allowed or any(relative == excluded or relative.startswith(excluded) for excluded in rules['exclude']):
            fail('File outside production allowlist: ' + name)
        if any(part in name for part in ['/Animations/', '/animations/', 'AnimationsPlaceholder', '/node_modules/', '/tests/', '/src-react/', '/.git/']):
            fail('Excluded path shipped: ' + name)
        if name.endswith('.map'):
            fail('Source map shipped: ' + name)
    licensed = [n[len(slug) + 1:] for n in names if n.endswith(('.js', '.css', '.php')) and LICENSE_HEADER.search(package.read(n))]
    # A fresh development install names its autoloader after the lock's content-hash; the shipped one must
    # not, or loading both in one process (the integration runner does) is a fatal class redeclaration.
    if slug + '/vendor/autoload.php' in names:
        lock_file = root / 'composer.lock'
        content_hash = json.loads(lock_file.read_text()).get('content-hash', '') if lock_file.exists() else ''
        expected_suffix = re.sub(r'[^A-Za-z0-9]', '_', slug) + '_' + content_hash
        found_suffix = (re.search(r'ComposerAutoloaderInit(\w+)::', package.read(slug + '/vendor/autoload.php').decode('utf-8', 'replace')) or [None, None])[1]
        if found_suffix != expected_suffix:
            fail(f'vendor/autoload.php declares ComposerAutoloaderInit{found_suffix}, not the package suffix {expected_suffix} (build with build-zip.mjs).')
    if free:
        # WordPress loads WordPress.org translations just in time; Plugin Check flags the manual loader.
        for name in names:
            if name.endswith('.php') and b'load_plugin_textdomain(' in package.read(name):
                fail('Shipped file calls load_plugin_textdomain(): ' + name[len(slug) + 1:])
    if any(n.startswith(slug + '/vendor/') for n in names) and slug + '/composer.json' not in names:
        fail('vendor/ is shipped without the composer.json that describes it.')
if hashlib.sha256(archive.read_bytes()).hexdigest() != evidence['zipSha256']:
    fail('Archive checksum mismatch.')

# --- source revision -------------------------------------------------------------
def git(*command):
    return subprocess.run(['git', '-C', str(root), *command], capture_output=True, text=True)

release = args.release_revision or git('rev-parse', 'HEAD').stdout.strip()
built = evidence.get('revision') or ''
if not release:
    fail('Cannot determine the revision being released; pass --release-revision.')
elif evidence.get('dirty'):
    fail(f'Archive was built from a working tree with uncommitted changes (at {built[:12]}); rebuild from the committed revision {release[:12]}.')
elif built != git('rev-parse', release).stdout.strip():
    if git('merge-base', '--is-ancestor', built, release).returncode == 0:
        fail(f'Archive is stale: built from {built[:12]}, older than the revision being released ({release[:12]}).')
    else:
        fail(f'Archive was built from {built[:12] or "an unrecorded revision"}, not the revision being released ({release[:12]}).')

# --- version consistency -------------------------------------------------------
main_file = root / f'{slug}.php'
main = main_file.read_text() if main_file.exists() else ''
header_version = (re.search(r'^\s*\*\s*Version:\s*(\S+)\s*$', main, re.M) or [None, None])[1]
constant = 'ELEMACY_VERSION' if free else 'ELEMACY_PRO_VERSION'
constant_version = (re.search(r"define\(\s*'" + constant + r"'\s*,\s*'([^']+)'", main) or [None, None])[1]
versions = {'plugin header Version': header_version, constant: constant_version, 'archive manifest version': evidence.get('version')}
readme = (root / 'readme.txt').read_text() if (root / 'readme.txt').exists() else ''
if free:
    versions['readme Stable tag'] = (re.search(r'^Stable tag:\s*(\S+)', readme, re.M) or [None, None])[1]
if len({v for v in versions.values()}) != 1 or None in versions.values():
    fail('Versions disagree: ' + ', '.join(f'{k}={v}' for k, v in versions.items()))
if args.tag and (not re.fullmatch(r'v(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)', args.tag) or args.tag != 'v' + str(header_version)):
    fail(f'Git tag {args.tag} does not match stable plugin version v{header_version}.')

if free:
    # --- readme: tested up to, changelog ----------------------------------------
    ci = (root / '.github/workflows/ci.yml').read_text() if (root / '.github/workflows/ci.yml').exists() else ''
    pinned = sorted(set(re.findall(r'wp core download[^\n]*--version=([0-9.]+)', ci)))
    tested = (re.search(r'^Tested up to:\s*(\S+)', readme, re.M) or [None, None])[1]
    if not pinned:
        fail('CI pins no WordPress version (wp core download --version=...).')
    elif tested not in pinned:
        fail(f'readme "Tested up to: {tested}" does not match the WordPress version CI pins ({", ".join(pinned)}).')
    short = readme.split('\n\n')[1].strip() if readme.count('\n\n') else ''
    if len(short) > 150:
        fail(f'readme short description is {len(short)} characters; WordPress.org allows 150.')
    tags = (re.search(r'^Tags:\s*(.+)$', readme, re.M) or [None, ''])[1]
    if len([t for t in tags.split(',') if t.strip()]) > 5:
        fail('readme lists more than five tags.')
    version = header_version or ''
    if not re.search(r'^= ' + re.escape(version) + r' =\s*$', readme, re.M):
        fail(f'readme changelog has no "= {version} =" section.')
    # --- listing assets the deploy workflow publishes ---------------------------
    deploy = (root / '.github/workflows/deploy-wordpress-plugin.yml').read_text() if (root / '.github/workflows/deploy-wordpress-plugin.yml').exists() else ''
    assets_dir = (re.search(r'ASSETS_DIR:\s*(\S+)', deploy) or [None, None])[1]
    if assets_dir:
        listing = root / assets_dir
        for asset in ['banner-772x250.png', 'banner-1544x500.png', 'icon-128x128.png', 'icon-256x256.png']:
            if not (listing / asset).is_file():
                fail(f'Listing asset missing: {assets_dir}/{asset}')
        if listing.is_dir():
            allowed_asset = re.compile(r'(banner-(772x250|1544x500)\.(png|jpg)|icon-(128x128|256x256)\.(png|jpg)|icon\.svg|screenshot-[1-9][0-9]*\.(png|jpg|jpeg|gif))')
            for asset in listing.iterdir():
                if asset.is_symlink() or not asset.is_file() or not allowed_asset.fullmatch(asset.name) or asset.stat().st_size == 0:
                    fail(f'Unexpected or empty listing asset: {assets_dir}/{asset.name}')
            screenshots = re.search(r'^== Screenshots ==\s*\n(.*?)(?=^== |\Z)', readme, re.M | re.S)
            for number in re.findall(r'^(\d+)\.', screenshots[1] if screenshots else '', re.M):
                if not any((listing / f'screenshot-{number}.{ext}').is_file() for ext in ('png', 'jpg', 'jpeg', 'gif')):
                    fail(f'Listing screenshot missing: {assets_dir}/screenshot-{number}')

# --- third-party inventory -------------------------------------------------------
inventory_file = root / 'docs/THIRD-PARTY.md' if free else root.parent / 'elemacy' / 'docs/THIRD-PARTY.md'
inventory = inventory_file.read_text() if inventory_file.exists() else ''
if not inventory:
    fail(f'Third-party inventory not found at {inventory_file}.')
for path in licensed:
    if f'`{path}`' not in inventory and f'`{slug}/{path}`' not in inventory:
        fail(f'Shipped file carries a third-party license header but is not listed in docs/THIRD-PARTY.md: {path}')

if args.check_missing_tools:
    script = Path(__file__).with_name('build-zip.mjs')
    node = shutil.which('node')
    if not node:
        fail('Node is required for the missing-tool regression.')
    else:
        with tempfile.TemporaryDirectory(prefix='elemacy-missing-tools-') as empty:
            result = subprocess.run([node, str(script)], env={**os.environ, 'PATH': empty}, capture_output=True, text=True)
            if result.returncode == 0 or 'Required command failed: composer' not in result.stderr:
                fail('build-zip.mjs did not fail explicitly without Composer on PATH.')

if problems:
    print(f'{slug}: release gate FAILED', file=sys.stderr)
    for problem in problems:
        print(' - ' + problem, file=sys.stderr)
    sys.exit(1)
print(f'{slug}: {len(names)} files verified; checksum, exclusions, composer manifest, source revision, versions, readme, listing assets and third-party inventory all pass.')
