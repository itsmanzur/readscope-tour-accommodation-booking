# Endpoint security audit

Roadmap item 1.2.0. Audited 2026-11-28 against `main` (1.1.1 plus CI hardening).
Scope: every REST route, `wp_ajax_*` and `admin_post_*` handler registered by the free plugin.
Guarded by `tests/Integration/EndpointSecurityTest.php`: a new endpoint fails the suite until it is added there.

## Method

For each handler: is a nonce verified, is a capability (or ownership) checked, is request input read only after
those checks, is a public write rate limited, and is input sanitized. Static scan of every handler body, then
manual review of each one the scan flagged.

## Summary

| Area | Endpoints | Result |
|---|---|---|
| Staff AJAX and admin-post | 24 | All verify a nonce and a capability before reading input. The two calendar handlers read only the item id/type first, then check `edit_post` on that item. |
| Public / customer AJAX and admin-post | 30 (incl. 2 legacy aliases) | Nonce, HMAC token or ownership as listed below. One missing rate limit fixed. |
| REST | 6 | Writes (`/bookings/direct`, `/availability/hold`) require a `wp_rest` nonce and are rate limited. Reads are public by design. |

## Findings

| # | Severity | Finding | Status |
|---|---|---|---|
| 1 | Medium | `readscope_submit_payment_reference` (public) had no rate limit. Writes needed a valid HMAC token, but the different "not found" answer let an attacker probe booking codes without limit. | **Fixed**: 10 attempts per IP per 10 minutes, checked before the lookup (`PaymentService`). |
| 2 | Low | `readscope_sync_wishlist` stored any number of ids in user meta. | **Fixed**: capped at 200 (`TemplateServiceProvider::WISHLIST_MAX`). |
| 3 | Medium (site-dependent) | My Bookings shows guest bookings whose email equals the account email. On sites where an account can be registered without proving the email address (a registration form that sets the password directly), someone could see and cancel another person's guest bookings. WordPress core registration emails a set-password link, so core alone is safe. | **Mitigated**: new filter `readscope/my_bookings/match_guest_by_email` (default `true`). Return `false` to show only bookings tied to the account. Default unchanged to avoid hiding existing customers' bookings; revisit in 1.2.0 (option in Settings). |
| 4 | Low | Public read endpoints have no rate limit: REST `availability/check`, `availability/calendar`, `availability/search`, `pricing/quote`; AJAX `filter_items`, `get_wishlist_items`. | **Accepted**: read-only, no personal data. Heavy queries are addressed by caching in 1.3.0 (speed). |
| 5 | Info | Voucher, `.ics` and email-verification handlers read `code`/`token` before any nonce. | **By design**: these are capability URLs authenticated by HMAC (`hash_equals`); the staff path additionally needs a nonce and a capability. |

## Public endpoints and what protects them

| Endpoint | Protection |
|---|---|
| `submit_inquiry` | nonce, honeypot, 5 per IP per 10 min |
| `submit_payment_reference` | nonce, HMAC token or owning account, 10 per IP per 10 min |
| `print_voucher`, `download_ics` | HMAC token; staff: nonce + `manage_readscope_bookings` |
| `verify_email` | HMAC token with expiry, 20 per IP per 10 min |
| `lookup_booking`, `request_booking_cancellation` | nonce, code + email, 10 per IP per 5 min |
| `my_bookings_cancel`, `my_bookings_details` | logged in, nonce, ownership (finding 3) |
| `get_lookup_nonce`, `get_my_bookings_nonce` | issue a nonce only (pages may be cached) |
| `filter_items`, `get_wishlist_items` | nonce, public read-only listing |
| `sync_wishlist` | nonce, logged in, own user meta, max 200 |
| REST `bookings/direct` | `wp_rest` nonce, 5 per IP per 10 min, plus per-email limit |
| REST `availability/hold` | `wp_rest` nonce, 10 per IP per 10 min |
| `admin_post_tourivo_*` | 1.0.x link aliases of the token-protected handlers above |

## Not covered here (next 1.2.0 items)

- Output escaping and SQL preparation are enforced by PHPCS in CI and were not re-audited by hand.
- Admin audit log, data-retention settings UI and a `security.txt` / disclosure policy.
