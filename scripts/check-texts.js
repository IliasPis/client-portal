// Compares the texts the interface asks for with the texts it has:
// npm run texts
//
// A key that is put together at run time, such as t(`views.${list}.${view}`), counts
// as a use of everything below "views.".

import { globSync, readFileSync } from 'node:fs';

const flatten = (texts, path = '') =>
    Object.entries(texts).flatMap(([key, value]) =>
        typeof value === 'string' ? [path + key] : flatten(value, `${path}${key}.`),
    );

const available = new Set(flatten(JSON.parse(readFileSync('resources/js/lang/en.json', 'utf8'))));
const used = new Set();
const prefixes = new Set();

for (const file of globSync('resources/js/**/*.{ts,vue}')) {
    const source = readFileSync(file, 'utf8');

    for (const [, key] of source.matchAll(/\bt\(\s*'([\w.]+)'/g)) used.add(key);
    for (const [, prefix] of source.matchAll(/\bt\(\s*`([\w.]+\.)\$\{/g)) prefixes.add(prefix);
    // The navigation names its keys in a list, and the first part of a
    // choice such as t(open ? 'a.b' : 'c.d') is a plain string as well.
    for (const [key] of source.matchAll(/(?<=')[a-z]\w*\.\w+(\.\w+)?(?=')/g)) if (available.has(key)) used.add(key);
}

const missing = [...used].filter((key) => !available.has(key));
const unused = [...available].filter(
    (key) => !used.has(key) && ![...prefixes].some((prefix) => key.startsWith(prefix)),
);

for (const key of missing) console.error(`missing: ${key}`);
for (const key of unused) console.error(`unused:  ${key}`);

process.exitCode = missing.length + unused.length > 0 ? 1 : 0;
