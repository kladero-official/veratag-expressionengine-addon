// Deterministic ZIP serializer and safe file enumerator; Node standard library only.
import {readFileSync,readdirSync,lstatSync,mkdirSync,writeFileSync,existsSync} from 'node:fs';
import path from 'node:path';
import {deflateRawSync} from 'node:zlib';
const TEXT_EXT = new Set(['.php','.js','.jsx','.ts','.tsx','.css','.json','.md','.txt','.html','.svg','.xml','.sql','.yaml']);
export function normalize(name, bytes) {
  if (TEXT_EXT.has(path.extname(name).toLowerCase())) {
    return Buffer.from(bytes.toString("utf8").replace(/\r\n?/g, "\n"), "utf8");
  }
  return bytes;
}
function children(folder, prefix = "") {
  if (!existsSync(folder)) throw new Error(`Missing directory: ${folder}`);
  if (!lstatSync(folder).isDirectory()) throw new Error(`Refusing non-directory release input: ${folder}`);
  const entries = [];
  for (const name of readdirSync(folder).sort()) {
    if (name === ".DS_Store" || name === "Thumbs.db") continue;
    const full = path.join(folder, name);
    const rel = prefix ? `${prefix}/${name}` : name;
    const stat = lstatSync(full);
    if (stat.isSymbolicLink())
      throw new Error(`Refusing symlink in release: ${full}`);
    if (stat.isDirectory()) entries.push(...children(full, rel));
    else if (stat.isFile())
      entries.push({ path: rel, bytes: normalize(rel, readFileSync(full)) });
    else throw new Error(`Unsupported file type in release: ${full}`);
  }
  return entries;
}
export function filesIn(folder, prefix) {
  return children(folder).map((item) => ({
    path: `${prefix}/${item.path}`,
    bytes: item.bytes,
  }));
}
export function entry(filePath, name) {
  if (!existsSync(filePath))
    throw new Error(`Missing release input: ${filePath}`);
  if (!lstatSync(filePath).isFile())
    throw new Error(`Refusing non-regular release input: ${filePath}`);
  return { path: name, bytes: normalize(name, readFileSync(filePath)) };
}
function checkRelative(name) {
  if (
    !name ||
    name.startsWith("/") ||
    /^[A-Za-z]:/.test(name) ||
    name.includes("\0") ||
    name.includes("\\") ||
    name.split("/").some((p) => p === ".." || p === "." || !p)
  ) {
    throw new Error(`Unsafe ZIP path: ${name}`);
  }
}
// ZIP archive; sorted names, 2020-01-01 timestamps, no filesystem metadata.
// CRC32 and ZIP local/central headers are written using the Node standard library only.
const CRC_TABLE = Uint32Array.from({ length: 256 }, (_, k) => {
  let c = k;
  for (let n = 0; n < 8; n++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
  return c >>> 0;
});
function crc32(bytes) {
  let c = 0xffffffff;
  for (const b of bytes) c = CRC_TABLE[(c ^ b) & 255] ^ (c >>> 8);
  return (c ^ 0xffffffff) >>> 0;
}
export function zipEntries(items, output) {
  const names = new Set();
  const locals = [],
    centrals = [];
  let offset = 0;
  for (const { path: filename, bytes } of [...items].sort((a, b) =>
    a.path < b.path ? -1 : a.path > b.path ? 1 : 0,
  )) {
    checkRelative(filename);
    if (names.has(filename)) throw new Error(`Duplicate ZIP file: ${filename}`);
    names.add(filename);
    const name = Buffer.from(filename, "utf8");
    const data = deflateRawSync(bytes, { level: 9 });
    const crc = crc32(bytes);
    if (
      name.length > 65535 ||
      bytes.length > 0xffffffff ||
      data.length > 0xffffffff ||
      offset > 0xffffffff
    ) {
      throw new Error("ZIP64 is not supported by this small release builder.");
    }
    const local = Buffer.alloc(30);
    local.writeUInt32LE(0x04034b50, 0);
    local.writeUInt16LE(20, 4);
    local.writeUInt16LE(0x0800, 6);
    local.writeUInt16LE(8, 8);
    local.writeUInt16LE(0, 10);
    local.writeUInt16LE(((2020 - 1980) << 9) | (1 << 5) | 1, 12);
    local.writeUInt32LE(crc, 14);
    local.writeUInt32LE(data.length, 18);
    local.writeUInt32LE(bytes.length, 22);
    local.writeUInt16LE(name.length, 26);
    locals.push(local, name, data);
    const central = Buffer.alloc(46);
    central.writeUInt32LE(0x02014b50, 0);
    central.writeUInt16LE((3 << 8) | 20, 4);
    central.writeUInt16LE(20, 6);
    central.writeUInt16LE(0x0800, 8);
    central.writeUInt16LE(8, 10);
    central.writeUInt16LE(0, 12);
    central.writeUInt16LE(((2020 - 1980) << 9) | (1 << 5) | 1, 14);
    central.writeUInt32LE(crc, 16);
    central.writeUInt32LE(data.length, 20);
    central.writeUInt32LE(bytes.length, 24);
    central.writeUInt16LE(name.length, 28);
    central.writeUInt32LE((0o100644 << 16) >>> 0, 38);
    central.writeUInt32LE(offset, 42);
    centrals.push(central, name);
    offset += local.length + name.length + data.length;
  }
  if (names.size > 65535) throw new Error("ZIP entry limit exceeded");
  const centralBytes = centrals.reduce((n, b) => n + b.length, 0);
  const end = Buffer.alloc(22);
  end.writeUInt32LE(0x06054b50, 0);
  end.writeUInt16LE(names.size, 8);
  end.writeUInt16LE(names.size, 10);
  end.writeUInt32LE(centralBytes, 12);
  end.writeUInt32LE(offset, 16);
  mkdirSync(path.dirname(output), { recursive: true });
  writeFileSync(output, Buffer.concat([...locals, ...centrals, end]));
  return output;
}
