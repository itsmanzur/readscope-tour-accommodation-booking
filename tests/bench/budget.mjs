// Roadmap 1.3.0 budgets, measured against a seeded test site that has tests/bench/rs-bench-mu.php as a mu-plugin.
//
//   BENCH_BASE_URL=http://localhost:8888 node tests/bench/budget.mjs
//
// BENCH_SKIP=elementor switches other plugins off while measuring.
import { gzipSync } from 'node:zlib';
import { appendFileSync } from 'node:fs';

// A crash (a page that answers 500, an unreachable site) is reported as an annotation too: the step log needs a
// GitHub sign-in to read.
for (const event of ['uncaughtException', 'unhandledRejection']) {
    process.on(event, (error) => {
        console.error(error);
        if (process.env.GITHUB_ACTIONS) {
            console.log(`::error title=Budget script crashed::${String(`${(error && error.message) || error} ${(error && error.cause && (error.cause.code || error.cause.message)) || ''}`).replace(/\s+/g, ' ')}`);
        }
        process.exit(1);
    });
}

const BASE = (process.env.BENCH_BASE_URL || 'http://localhost:8888').replace(/\/$/, '');
const SKIP = process.env.BENCH_SKIP ? `&rsskip=${encodeURIComponent(process.env.BENCH_SKIP)}` : '';

const QUERY_BUDGET = 20; // Queries the plugin may add to a front-end page.
const JS_BUDGET = 40 * 1024; // Gzip bytes of plugin JavaScript on first load.
const PLAIN = '/e2e-plain/';
const TOUR = '/tours/bali-tropical-beach-temple-explorer/';
const PAGES = [TOUR, '/tours/', '/hotels/', '/hotels/alpine-panorama-grand-lodge/', '/e2e-listing/', PLAIN];

async function html(path, mode) {
    const response = await fetch(`${BASE}${path}?rsbench=${mode}${SKIP}`);
    if (!response.ok) {
        throw new Error(`${path} answered ${response.status}`);
    }
    return response.text();
}

/** Query count of a warm request (the first one fills transients and caches). */
async function measure(path, mode = '1') {
    await html(path, mode);
    const body = await html(path, mode);
    const found = body.match(/<!-- rsbench queries=(\d+) -->/);
    if (!found) {
        throw new Error(`No query count on ${path}: is tests/bench/rs-bench-mu.php installed as a mu-plugin?`);
    }
    return { queries: Number(found[1]), body };
}

/** Gzip size of the plugin's own files of one type that the page asks for. */
async function pluginBytes(body, pattern) {
    const urls = new Set([...body.matchAll(pattern)].map((m) => m[1].replace(/&#038;|&amp;/g, '&')));
    let bytes = 0;
    for (const url of urls) {
        const response = await fetch(url);
        if (!response.ok) {
            throw new Error(`${url} answered ${response.status}`);
        }
        bytes += gzipSync(Buffer.from(await response.arrayBuffer())).length;
    }
    return { files: urls.size, bytes };
}

const SCRIPTS = /<script[^>]+src=["']([^"']*readscope[^"']*\/assets\/[^"']+\.js[^"']*)["']/g;
const STYLES = /<link[^>]+rel=["']stylesheet["'][^>]+href=["']([^"']*readscope[^"']*\/assets\/[^"']+\.css[^"']*)["']/g;
const kb = (bytes) => `${(bytes / 1024).toFixed(1)} KB`;

const baseline = (await measure(PLAIN, 'off')).queries;
const failures = [];
const rows = [`Baseline (plain page, plugin off): ${baseline} queries`, '', '| Page | Queries added | JS gzip | CSS gzip |', '|---|---|---|---|'];

for (const path of PAGES) {
    const { queries, body } = await measure(path);
    const added = queries - baseline;
    const js = await pluginBytes(body, SCRIPTS);
    const css = await pluginBytes(body, STYLES);
    rows.push(`| ${path} | ${added} | ${kb(js.bytes)} (${js.files}) | ${kb(css.bytes)} (${css.files}) |`);

    const budget = path === PLAIN ? 0 : QUERY_BUDGET;
    if (added > budget) {
        failures.push(`${path}: ${added} queries added, budget ${budget}`);
    }
    if (js.bytes > JS_BUDGET) {
        failures.push(`${path}: ${kb(js.bytes)} of JavaScript, budget ${kb(JS_BUDGET)}`);
    }
    if (path === PLAIN && js.files + css.files > 0) {
        failures.push(`${path}: a page without booking content loads plugin assets`);
    }
    if (path === TOUR && (js.files === 0 || css.files === 0)) {
        failures.push(`${path}: no plugin assets found, the measurement is not working`);
    }
}

const report = rows.join('\n');
console.log(report);
if (process.env.GITHUB_STEP_SUMMARY) {
    appendFileSync(process.env.GITHUB_STEP_SUMMARY, `### Front-end budgets\n\n${report}\n`);
}
if (failures.length) {
    console.error(`\nOver budget:\n- ${failures.join('\n- ')}`);
    if (process.env.GITHUB_ACTIONS) {
        // Annotations are readable without signing in to GitHub; the step log is not.
        console.log(`::error title=Over budget::${failures.join(' ;; ')} (baseline ${baseline} queries)`);
    }
    process.exit(1);
}
console.log('\nAll budgets met.');
