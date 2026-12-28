=== The Readscope Tour and Accommodation Booking ===
Contributors: itsmanzur, readscope
Tags: travel, tour booking, hotel booking, booking engine, accommodation
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The Next-Gen Travel, Tour & Accommodation Booking Engine for WordPress. Dual-engine architecture for tours and hotel stays.

== Description ==

**The Readscope Tour and Accommodation Booking** is an all-in-one, modern travel management and booking plugin designed for tour operators, travel agencies, boutique hotels, resorts, and vacation rentals.

Unlike traditional heavy booking plugins, The Readscope Tour and Accommodation Booking is built with a **Zero-jQuery lightweight reactive frontend**, **modern PSR-4 architecture**, and **relational database schema** designed to handle high-traffic bookings without slowing down your website.

### 🌟 Key Features

* **Dual Engine in One Plugin:** Seamlessly manage Tour Packages (Single-day, Multi-day, Hourly, Fixed departure) and Hotels/Accommodations units in the same system.
* **Smart Inventory & Anti-Double-Booking:** Built-in concurrency-safe capacity engine with database transactions and row-level locking.
* **Interactive Frontend Booking Panel:** Real-time price breakdown, date range selector, and guest (+ / -) counters with instant calculations.
* **Day-by-Day Itinerary Builder:** Dynamic repeater for structuring multi-day trip itineraries with included meals and activity highlights.
* **Inclusions & Exclusions Manager:** Visual checklist of included and excluded items for each tour.
* **Hotel & Room Hierarchy:** Link multiple room units to parent hotels with individual pricing, bed configurations, and capacity limits.
* **Direct Offline Checkout:** Allow travelers to book instantly with cash on delivery, bank transfer, or custom payment instructions.
* **Automated Email Notifications:** Professional responsive HTML booking confirmations sent to both customers and administrators.
* **Gutenberg & Elementor Integration:** Server-rendered Gutenberg Core Blocks and dedicated Elementor Widgets for Tour Grids, Hotel Grids, Search Bars, and Booking Panels.
* **Theme Developer Friendly:** Override any single tour, single hotel, or booking panel template in your theme's `/readscope/` directory.

---

### 🏠 Optional Travel Homepage

Readscope Booking never changes your homepage, footer or menus on its own. If you want a ready-made travel storefront, turn on **Travel Homepage Layout** in the Setup Wizard or under **Readscope Booking -> Settings**: it adds the search bar, destinations, open tours and hotels to the homepage and fills empty theme placeholder menus with booking links.

### 🚀 Readscope Booking Pro (Separate Paid Add-on)
Everything above is free and fully functional. **Readscope Booking Pro** is a separate plugin that adds:
* **WooCommerce Payment Bridge:** Take payment through any WooCommerce payment gateway; the booking is confirmed when the order is paid.
* **Paid Extras & Add-ons:** Sell extras such as airport transfers or extra beds, priced per booking, per night, per person or per person per night.
* **Child & Infant Rates, Group and Seasonal Pricing:** Separate traveler rates, group discounts and seasonal or weekend price rules.
* **Promo Codes & Custom Checkout Fields:** Coupons with usage limits and expiry, plus extra fields on the booking form.
* **PDF Invoices, Tickets & QR Check-in:** Downloadable PDF documents with a QR code staff can scan to check guests in.
* **iCal Room Sync:** Import and export room calendars with Airbnb, Booking.com, VRBO and Google Calendar.
* **Customer Dashboard:** A traveler portal for trips, tickets and cancellation requests.

= Shortcodes =

Readscope Booking comes with built-in shortcodes to embed anywhere in your posts or pages:

* `[readscope_tours columns="3" count="6" destination="bali"]` – Display tour packages in a responsive grid.
* `[readscope_hotels columns="3" count="6" destination="maldives"]` – Display hotels & resorts in a grid.
* `[readscope_search_bar]` – Embed the destination, date, and traveler filter search bar.
* `[readscope_filter_search type="tour"]` – Search page with live destination, price and rating filters.
* `[readscope_destinations count="6"]` – Photo tiles of your destinations.
* `[readscope_rooms count="6" columns="3"]` – Room cards with prices.
* `[readscope_contact_form]` – Contact form; messages arrive under Inquiries.
* `[readscope_booking_panel item_id="123" item_type="tour"]` – Embed the interactive booking panel for a specific item.
* `[readscope_booking_lookup]` – Let travelers look up a booking by code and email and print the voucher.
* `[readscope_thank_you]` – Booking confirmation page.
* `[readscope_my_bookings per_page="10" show_stats="yes"]` – Customer account portal for travelers to manage bookings, vouchers, and cancellations.
* `[readscope_wishlist]` – Traveler wishlist of saved tours and hotels.
* `[readscope_currency_switcher]` – Let visitors view prices in another currency.

---

== Installation ==

1. Upload the `the-readscope-tour-and-accommodation-booking` folder to the `/wp-content/plugins/` directory, or install directly via the WordPress Plugins menu.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to **Readscope Booking -> Dashboard** to import sample data or start adding your Tours and Hotels.
4. Configure your preferred currency and settings in **Readscope Booking -> Settings**.

---

== Frequently Asked Questions ==

= Is the booking front end accessible? =
Yes. The search bar, listings, booking panel, inquiry form, thank-you, booking lookup and My Bookings pages aim at WCAG 2.2 AA: full keyboard use, labelled fields, readable contrast (a too-light brand colour is darkened just enough), focus rings and reduced motion. Automated axe-core and keyboard-only browser tests run in the plugin's public GitHub CI (https://github.com/itsmanzur/readscope-tour-accommodation-booking/actions) on every code change. See Readscope → Docs & Features → Accessibility Statement for details and known limitations.

= How do I report a security issue? =
Please do not post it in the support forum. Report it privately as described in the security policy (https://github.com/itsmanzur/readscope-tour-accommodation-booking/security/policy), or through the Patchstack or Wordfence vulnerability programs.

= Visitors on a shared network see "Too many requests". Can I raise the limit? =
Booking, lookup, inquiry and payment-reference requests are limited per IP address to stop abuse. Many visitors behind one mobile carrier, office or hotel network share an IP, so a busy site may want higher limits. Use the `readscope/rate_limit` filter, for example `add_filter( 'readscope/rate_limit', fn( $limit, $endpoint ) => 'readscope_rl_booking' === $endpoint ? 20 : $limit, 10, 2 );`. Returning 0 turns a limit off.

= Does Readscope Booking require WooCommerce to work? =
No! The free version of Readscope Booking includes its own standalone direct booking and checkout engine (supporting offline payments, bank transfers, and cash on delivery). Readscope Booking Pro provides an optional WooCommerce bridge for users who want to use WooCommerce gateways.

= Can I customize the single tour and single hotel layouts? =
Yes. Readscope Booking uses a clean template hierarchy. Simply copy `templates/single-tour.php` or `templates/single-hotel.php` to `your-theme/readscope/` to customize the layout.

= Will Readscope Booking change my homepage or footer? =
No. Readscope Booking only adds its own pages, blocks and shortcodes. The optional **Travel Homepage Layout** setting (off by default) is the only thing that changes the homepage, footer tagline, theme credit and empty placeholder menus, and it can be switched off again at any time.

= What is the minimum PHP version required? =
Readscope Booking requires PHP 8.0 or higher (fully compatible with PHP 8.1, 8.2, and 8.3+).

= How does the anti-double-booking system work? =
Readscope Booking uses custom relational database tables (`wp_readscope_inventories`) with MySQL row-level transaction locks (`SELECT ... FOR UPDATE`), ensuring that concurrent users cannot book the same seat or room simultaneously.

---

== External Services ==

Readscope Booking contains an optional Outbound Webhook Integration feature that connects to user-configured external endpoints (e.g. Zapier, Make.com, n8n, custom CRMs, Slack).

* **What data is sent:** Traveler full name, email address, phone number, booked tour or room item details (title, dates, guest counts), booking reference code, payment status, financial totals, and inquiry message content.
* **Where data is sent:** Exclusively to the HTTPS endpoint URL configured by the site administrator in Readscope Booking Settings.
* **When data is sent:** Automatically when a new booking is created (`booking.created`), when a booking status changes (`booking.status_changed`), or when a traveler inquiry is submitted (`inquiry.created`), as well as manually when clicking "Send Test Ping Payload" in settings.
* **Privacy & Control:** This service is completely **optional and disabled by default**. No data is transmitted to external endpoints unless a webhook URL is explicitly configured and enabled in plugin settings.
* **Local & Intranet Webhook Endpoints:** Readscope Booking uses `wp_safe_remote_post()` which protects against SSRF attacks by blocking local IP ranges. If you are developing locally or testing with a local n8n/webhook server (e.g., `http://127.0.0.1:5678`), allow local requests via WordPress's native filter:
  `add_filter('http_request_host_is_external', function($is_external, $host) { return $host === 'localhost' || $host === '127.0.0.1' ? true : $is_external; }, 10, 2);`

---

== Privacy & GDPR Compliance ==

Readscope Booking is engineered from the ground up for strict privacy regulations (GDPR, CCPA, and statutory accounting rules):

* **User Consent (Opt-in):** Optional explicit consent checkboxes on frontend booking panels and inquiry forms with automated versioning (SHA-256 hash) and timestamp audit tracking (`consent_at`, `consent_version`).
* **WordPress Privacy Tools Integration:**
  * **Personal Data Exporter:** Integrated with WordPress Core Export Personal Data tool with 50-item batched pagination for customer bookings and inquiries.
  * **Personal Data Eraser:** Integrated with WordPress Core Erase Personal Data tool. Anonymizes customer identifiers (`customer_name`, `customer_email`, `customer_phone`, `billing_address`, `customer_notes`, `ip_address`) while legally retaining financial transaction lines for statutory tax accounting obligations. Deletes inquiries and traveler wishlist metadata.
* **Data Minimization & IP Collection Control:** Configurable `store_ip` setting allowing operators to disable IP address storage entirely. Endpoint rate limits continue to operate using temporary, hashed transients without persisting raw IP addresses.
* **Scheduled Data Retention:** A daily job (`readscope_daily_privacy_retention`, off until you set a period) anonymizes bookings a set number of days after the trip has ended, and deletes inquiries older than a set number of months. You choose which booking statuses are anonymized (completed and cancelled by default; pending, on hold and confirmed can be added) under **Readscope Booking -> Settings**. Each run handles at most 200 bookings and 200 inquiries.

---

== Screenshots ==

1. Tour page with photo gallery, live availability calendar and booking panel.
2. Tour list with search bar and destinations.
3. Hotel page with photo gallery, amenities and rooms.
4. On phones, the price and booking button stay in reach.
5. Templates: three complete websites, ready in one click.
6. Five-step setup: what you sell, your business, look, payment and first listing.
7. Dashboard with setup checklist, key numbers and recent bookings.

---

== Changelog ==

= 1.5.0 =
* New: Readscope > Templates. Three complete websites (tour operator, boutique hotel, day tours) with homepage, tours or rooms, destinations, about, contact, questions and booking pages, ready in one click. Preview them on your own site first, change every word and photo in the block editor, and remove a design again to get your old homepage and settings back.
* New: the setup wizard lets you start with one of these websites.
* New: blocks and shortcodes for destination tiles, room cards and a contact form that arrives under Inquiries: [readscope_destinations], [readscope_rooms], [readscope_contact_form].
* New design for tour and hotel cards, the search bar, and the tour and hotel pages.
* The plugin's styles now load after those of the theme, so buttons and fields keep their look in more themes. Custom CSS in a child theme may need a more specific selector.
* Fixed: the price slider of the live filter had no label for screen readers.
* Fixed: with the Astra theme, the number of guests in the booking panel could not be seen.
* Fixed: in themes that show lists as a grid (Astra, Kadence), the search bar above the tour and hotel lists was squeezed into one column.
* Changed: the automatic tour, hotel, destination and activity lists show the plugin's cards with prices in every theme, not the theme's blog posts. Developers can keep the theme's list with the `readscope/card_lists` filter or change ours in `yourtheme/readscope/archive.php`.
* Fixed: destination pages in block themes left out the hotels.
* New: a five-step setup. Say what you sell, add your business and currency, pick a colour, choose how travelers pay, and publish your first tour or room with only a name, price and photo. It opens once by itself on new installations.
* New: a checklist on the Readscope dashboard shows what is left to do before your first booking, up to a test booking.
* New: photo galleries for tours, hotels and rooms. Pick several photos at once and drag them into order; visitors open them in the photo viewer, also with the keyboard.
* New: on phones, a bar with the price and a "Book now" button stays at the bottom of tour and hotel pages.
* New: Settings > Your Business. Menus for what you do not sell are hidden while they are empty, and your phone number can be shown in booking emails.
* Sample content now comes with photos and follows your business type, language and currency, with prices rounded to sensible amounts.
* The rating summary is hidden until a tour or hotel has reviews, instead of showing 0.0.
* Price fields in the tour and room editors show your own currency symbol.
* Fixed: pages with the search bar could scroll sideways on phones.
* Fixed: on block themes, the search bar above the tour and hotel lists is as wide as the list, and hotel amenities no longer break in the middle of a name.
* Fixed: messages of admin actions follow the plugin language when it differs from the site language.

= 1.3.1 =
* Fixed: on block themes, the site menu on single tour and hotel pages could appear unstyled at first and then jump into place, most visibly on slow connections with WordPress 7.2.
* Tested up to WordPress 7.2.

= 1.3.0 =
* Speed: the plugin's styles, scripts and fonts now load only on pages that show booking content. Other pages get nothing from Readscope.
* Speed: the booking script is split into smaller parts (booking panel, search bar, live filter, photo viewer); each page loads only the ones it uses.
* Speed: the font for your site language is preloaded on booking pages.
* Images: tour, hotel and room photos use responsive sizes and keep their space while loading; the cover photo loads first, and the photo viewer opens it full size.
* Speed: fewer database queries. The month calendar and multi-night prices read availability once, and hotel lists look up all rooms together.
* The [readscope_tours] and [readscope_hotels] grids no longer count all matching items, as they have no page links.
* Fixed: the live filter updates the "items found" number and keeps saved wishlist hearts after reloading results.
* Fixed: the live filter budget slider now reaches your highest price and limits nothing until you move it. Before, trips priced above 5000 disappeared after any filter change.
* Developers: if your theme or add-on uses Readscope classes on other pages, return true from the `readscope/assets/needed` filter or call `do_action('readscope/assets/enqueue')`. New: `readscope/assets/enqueued` action and `readscope/fonts/preload` filter.
* Developers: performance budgets (database queries, script size, Lighthouse) now run in the public GitHub CI.

= 1.2.0 =
* Accessibility: the booking front end (search bar, listings, booking panel, inquiry form, thank-you, booking lookup, My Bookings) now aims at WCAG 2.2 AA. Calendars, guest counters and dialogs work fully with the keyboard, price changes are announced to screen readers, focus rings are visible, motion respects "reduce motion", and a brand colour too light for white text is darkened just enough.
* New: Readscope → Activity Log. See who changed a booking status or payment, settings (secret values masked), exported data, handled inquiries or imported demo content. Filter by action, user, booking code and date.
* New: Settings → Privacy → "Keep Activity Log Entries" (days; 0 keeps everything).
* New: Settings → Privacy → "My Bookings: Guest Bookings" switch. Turn it off if visitors can register without confirming their email, so guest bookings are never shown by email match alone.
* Fix: with guest matching turned off (filter readscope/my_bookings/match_guest_by_email), the My Bookings list and counters still showed guest bookings; now they follow the setting like details and cancellation.
* Security: the public payment-reference endpoint is rate limited (10 per IP per 10 minutes) so booking codes cannot be probed; the stored wishlist is capped at 200 items.
* New: Docs & Features → Accessibility Statement, and a security policy (SECURITY.md) for reporting vulnerabilities privately.
* Developers: new `readscope/rate_limit` filter to raise or turn off a per-IP request limit for one endpoint (useful when many visitors share an IP).
* Developers: automated browser tests (booking, voucher, lookup, keyboard-only use, axe-core accessibility checks) and an upgrade test from 1.0.0 and 1.1.1 now run in the public GitHub CI on every change.

= 1.1.1 =
* Fix: the stored plugin version now updates after every update, not only on activation.
* If moving your 1.0.x data cannot finish, an admin notice now shows the reason and a "Retry now" button. Nothing is ever deleted.
* Fix: after moving old data, Elementor widgets from 1.0.x show their content again (Elementor render cache is cleared).

= 1.1.0 =
* Internal names changed from "tourivo" to "readscope" (shortcodes, database tables, post types, options, hooks, CSS classes) to match the plugin name.
* Automatic one-time migration of all existing data: bookings, listings, settings, capabilities and scheduled jobs are kept.
* Old `[tourivo_*]` shortcodes keep working; theme overrides in `yourtheme/tourivo/` are still found.
* Developers: hooks, filters and the REST namespace now start with `readscope` (`readscope/*`, `readscope/v1`).
* Links already emailed by 1.0.x (voucher, calendar file, thank-you, email confirmation) keep working.
* Webhooks send the new `X-Readscope-*` headers and, for now, the old `X-Tourivo-*` headers with the same values; the old ones will be removed in a future major version.

= 1.0.0 =
* Initial public release.
* Tours and hotels in one plugin: custom post types, destinations, activities, amenities, day-by-day itineraries, room types with their own prices and capacity.
* Concurrency-safe availability engine with row locking, so two travelers cannot book the last seat or room.
* Booking panel without jQuery: live price breakdown, date range and traveler counters, open-date search across all listings.
* Offline checkout (bank transfer, cash on arrival, custom instructions), customer and admin emails, booking lookup with printable voucher, My Bookings portal with self-cancellation.
* Admin: bookings list with filters and CSV export, inquiries, reports, setup wizard, sample data importer.
* Gutenberg blocks, Elementor widgets and shortcodes for tours, hotels, search, booking panel, wishlist and currency switcher.
* Privacy: consent checkbox with audit trail, WordPress personal data export and erase, optional IP storage, scheduled anonymization and inquiry purge.
* Optional outbound webhooks, optional travel homepage layout (off by default).
* Developer hooks under `readscope/*` (for example `readscope/booking/created`, `readscope/booking/status_changed`, `readscope/inquiry/created`).
* Bundled Anek Bangla font for Bengali and Latin text.

== Upgrade Notice ==

= 1.5.0 =
Three ready-made websites, a five-step setup, photo galleries and a new look for cards, search, tour and hotel pages. If a child theme restyles Readscope, check those pages after updating. No database changes.

= 1.3.1 =
Fixes a layout jump on single tour and hotel pages with block themes. No database changes.

= 1.3.0 =
Faster pages: Readscope files now load only where booking content appears. If your theme styles other pages with Readscope classes, see the changelog. No database changes.

= 1.2.0 =
Accessibility improvements to all booking pages, a new Activity Log for staff actions and new privacy settings. No database changes.

= 1.1.1 =
Maintenance release: safer upgrade from 1.0.x, with a retry button if the data move needs help.

= 1.1.0 =
Names changed from "tourivo" to "readscope". Your data is migrated automatically on update; take a backup first as with any update.

= 1.0.0 =
Initial release of Readscope Booking.

== Credits ==

Readscope Booking is developed and maintained by itsmanzur (The Readscope).

* Source code: https://github.com/itsmanzur/readscope-tour-accommodation-booking

Third-party resources bundled with the plugin:

* **Anek Bangla Font** by The Anek Project Authors / Ek Type (https://github.com/EkType/Anek), licensed under SIL Open Font License 1.1 (assets/fonts/OFL.txt). Served from your own site; nothing is loaded from Google Fonts or any other CDN.

* **Demo photos** from the WordPress Photo Directory (https://wordpress.org/photos/), public domain under CC0 (assets/demo/CREDITS.txt has the source of each photo). They are copied to your media library only when you import the sample content.

No other third-party libraries are bundled: the booking panel, calendar and photo lightbox are written for Readscope Booking, and admin icons come from the Dashicons set that ships with WordPress.
