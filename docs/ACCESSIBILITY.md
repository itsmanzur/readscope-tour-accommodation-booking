# Accessibility pass (WCAG 2.2 AA)

Roadmap item 1.2.0. Done 2026-11-28 on the free plugin's front end.
Guarded by `tests/Integration/AccessibilityTest.php`.

## Method

axe-core 4.10.2 (tags `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`) on a clean WordPress site with the
default theme: single tour, single hotel, tours archive, destination archive, shortcode page, block page,
booking lookup, thank-you and My Bookings (signed in as a customer). Then a keyboard-only pass in Chromium over the booking panel, the inquiry dialog
and the date calendars.

## Found and fixed

| Issue | WCAG | Fix |
|---|---|---|
| Default brand teal `#0d9488` behind white text and as link colour: 3.74:1 | 1.4.3 | New `Readscope\Support\Color`. The admin's brand colour is darkened (or lightened for dark button text) only as far as needed for 4.5:1. `--trv-primary-text` is used for brand-coloured text. Filter `readscope/enforce_color_contrast` (return `false`) keeps the exact colour. |
| Card ribbon `#f97316` with white text: 2.8:1 | 1.4.3 | `#c2410c` (5.2:1) |
| Itinerary meals tag: 4.34:1 | 1.4.3 | `#475569` |
| My Bookings cancel button `#e11d48` on pink: 4.27:1 | 1.4.3 | `#be123c` |
| Selected calendar day: day count at 88 % white: 3.85:1 | 1.4.3 | Full button text colour |
| Search bar destination, date and travellers fields without a label | 1.3.1, 4.1.2 | `<label for>` with unique ids per instance |
| Booking panel date fields and guest/room counters without a name | 4.1.2 | `aria-label` on fields, "Fewer/More adults" etc. on the buttons, `aria-controls` |
| Placeholder-only fields in the booking and inquiry forms | 3.3.2 | `aria-label`; `autocomplete` name/email/tel (1.3.5) |
| Card image link with no name when there is no image; duplicate tab stop | 2.4.4 | Image link removed from the tab order (`tabindex="-1"`, `aria-hidden`); the title link stays |
| Inquiry dialog: no dialog role, focus stayed behind, no Esc | 2.1.2, 2.4.3 | `role="dialog"`, `aria-modal`, labelled title; focus moves in, Tab is trapped, Esc closes, focus returns to the opener |
| My Bookings details and cancel dialogs: same | 2.1.2, 2.4.3 | Same behaviour |
| Calendar days only reachable with Tab | 2.1.1 | Arrow keys (week up/down), Home/End; closed days skipped |
| No consistent focus ring | 2.4.7 | `:focus-visible` outline on all plugin elements |
| Animations ignore the OS setting | 2.3.3 | `prefers-reduced-motion` turns them off |
| Small buttons | 2.5.8 | Minimum 24 x 24 px |

Already correct and kept: `aria-live` on the price breakdown and the calendar summary, `aria-pressed` on
calendar days, search calendar Esc.

After the fixes axe reports no violations on plugin markup on any page listed above (theme markup excluded).

## Not covered yet

- ~~axe in CI~~ Done: `tests/e2e/a11y.spec.js` runs in the `E2E + axe` CI job and fails on any violation in plugin markup.
- Admin screens and the setup wizard.
- An accessibility statement page in the docs.
- Keyboard-only booking by an outside tester (exit gate).
