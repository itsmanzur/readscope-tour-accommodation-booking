// Prints the median Lighthouse run of tests/bench/lighthouserc.json as a GitHub notice and job summary.
import { appendFileSync, readFileSync } from 'node:fs';

const runs = JSON.parse(readFileSync('lighthouse-report/manifest.json', 'utf8'));
const run = runs.find((r) => r.isRepresentativeRun) || runs[0];
const report = JSON.parse(readFileSync(run.jsonPath, 'utf8'));
const value = (id) => report.audits[id]?.displayValue ?? 'n/a';
const scores = runs.map((r) => Math.round(r.summary.performance * 100)).join(', ');

const line = `Mobile performance ${Math.round(run.summary.performance * 100)} (runs: ${scores}); LCP ${value('largest-contentful-paint')}; `
    + `TBT ${value('total-blocking-time')}; CLS ${value('cumulative-layout-shift')}. Goal: 90.`;
console.log(`::notice title=Lighthouse, single tour page::${line}`);
if (process.env.GITHUB_STEP_SUMMARY) {
    appendFileSync(process.env.GITHUB_STEP_SUMMARY, `### Lighthouse (single tour page)\n\n${line}\n`);
}

// Why the score is what it is, readable without downloading the report.
const items = (id) => report.audits[id]?.details?.items ?? [];
const [lcpNode, lcpPhases] = items('largest-contentful-paint-element');
const element = lcpNode?.items?.[0]?.node?.snippet ?? 'n/a';
const phases = (lcpPhases?.items ?? []).map((p) => `${p.phase} ${Math.round(p.timing)}ms`).join(', ');
const blocking = items('render-blocking-resources').map((r) => `${r.url.split('/').pop().split('?')[0]} ${Math.round(r.wastedMs)}ms`).join(', ');
console.log(`::notice title=Lighthouse detail::LCP element ${element.replace(/\s+/g, ' ').slice(0, 160)}; ${phases}; server ${value('server-response-time')}; FCP ${value('first-contentful-paint')}; render-blocking: ${blocking || 'none'}`);
