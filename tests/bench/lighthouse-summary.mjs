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
