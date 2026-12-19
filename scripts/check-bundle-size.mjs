#!/usr/bin/env node
/**
 * Public page bundle budget (gzip). Fails CI when the public JS or CSS grows too much.
 * Run after `npm run build`: `npm run check:size`.
 */
import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';

const BUDGETS = {
    'resources/js/public.ts': 10 * 1024,
    'resources/css/public.css': 15 * 1024,
};

const manifest = JSON.parse(readFileSync('public/build/manifest.json', 'utf8'));
let failed = false;

for (const [entry, budget] of Object.entries(BUDGETS)) {
    const chunk = manifest[entry];
    if (!chunk) {
        console.error(`✖ ${entry} is missing from the Vite manifest`);
        failed = true;
        continue;
    }
    // The entry itself plus any chunks/CSS it pulls in.
    const files = [chunk.file, ...(chunk.css ?? []), ...(chunk.imports ?? []).map((key) => manifest[key].file)];
    const size = files.reduce((sum, file) => sum + gzipSync(readFileSync(`public/build/${file}`)).length, 0);
    const ok = size <= budget;
    failed ||= !ok;
    console.log(`${ok ? '✔' : '✖'} ${entry}: ${(size / 1024).toFixed(2)} KB gzip (budget ${budget / 1024} KB)`);
}

process.exit(failed ? 1 : 0);
