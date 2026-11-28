# Security Policy

## Supported versions

Security fixes go into the latest release of **The Readscope Tour and Accommodation Booking** on WordPress.org.
Please update before reporting; older versions are not patched separately.

| Version | Supported |
|---|---|
| Latest 1.x release | Yes |
| Older releases | No, update to the latest |

## Reporting a vulnerability

Please **do not** open a public issue, forum thread or pull request for a security problem.

Report it privately through GitHub:
[Report a vulnerability](https://github.com/itsmanzur/readscope-tour-accommodation-booking/security/advisories/new)
(Security tab → "Report a vulnerability").

You can also report through the [Patchstack](https://patchstack.com/database/report) or
[Wordfence](https://www.wordfence.com/threat-intel/vulnerabilities/submit/) WordPress vulnerability programs,
which forward reports to plugin authors.

Please include:

- the plugin version and WordPress / PHP versions
- the affected endpoint, screen or file
- steps to reproduce, and what an attacker gains (for example: who must be logged in, with which role)
- a proof of concept if you have one

## What to expect

| Step | Target |
|---|---|
| Acknowledgement | within 3 working days |
| First assessment (confirmed or not, severity) | within 7 days |
| Fix released for confirmed high or critical issues | within 30 days, usually sooner |

We will keep you updated, agree on a disclosure date with you, and credit you in the changelog unless you
prefer not to be named. Please give us a reasonable time to release a fix before publishing details.

## Scope

In scope: the free plugin's code in this repository (REST routes, AJAX and admin-post handlers, shortcodes,
blocks, templates, emails and the uninstall routine).

Out of scope: vulnerabilities in WordPress core, themes or other plugins; reports that need an administrator
account to harm the same site (administrators can already run code); missing security headers on a site;
denial of service by sheer request volume; social engineering.

## How the plugin is checked

Every push runs the automated test suite (including endpoint security tests), PHPCS with the WordPress
security sniffs, PHPStan and the WordPress.org Plugin Check. The endpoint review is documented in
[docs/SECURITY-AUDIT.md](docs/SECURITY-AUDIT.md).
