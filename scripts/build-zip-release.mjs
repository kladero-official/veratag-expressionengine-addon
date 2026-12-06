import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
import {zipEntries} from './package-add-on.mjs';
import {runtimeEntries} from './runtime-entries.mjs';
const root = fileURLToPath(new URL('../', import.meta.url));
const pkg = JSON.parse(fs.readFileSync(path.join(root, 'package.json'), 'utf8'));
const lock = JSON.parse(fs.readFileSync(path.join(root, 'package-lock.json'), 'utf8'));
if (typeof pkg.name !== 'string' || !/^[a-z0-9-]+$/.test(pkg.name) ||
    typeof pkg.version !== 'string' || !/^\d+\.\d+\.\d+$/.test(pkg.version) ||
    lock.version !== pkg.version || lock.name !== pkg.name ||
    lock.packages?.['']?.version !== pkg.version || lock.packages?.['']?.name !== pkg.name) {
  throw Error('Package metadata mismatch');
}
const setup = fs.readFileSync(path.join(root, 'addon.setup.php'), 'utf8');
const generated = fs.readFileSync(path.join(root, 'src/php/Bootstrap/GeneratedBuildConfig.php'), 'utf8');
if (setup.match(/'version'\s*=>\s*'([^']+)'/)?.[1] !== pkg.version ||
    generated.match(/const string VERSION = '([^']+)'/)?.[1] !== pkg.version) {
  throw Error('Native add-on version differs from package.json; regenerate the public source');
}
console.log(zipEntries(runtimeEntries(root), path.join(root, 'dist', `${pkg.name}-${pkg.version}.zip`)));
