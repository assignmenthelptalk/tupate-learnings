# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Tupate Learnings** is an educational content marketplace for Kenya built on WordPress + WooCommerce. Students and teachers can buy/sell digital educational materials (worksheets, notes, past papers) organized by grade (PP1–PP2, Grade 1–10, Form 1–4) and subject (Math, English, Biology, etc.).

- **Local URL:** http://tupate-learnings.local
- **WP Admin:** http://tupate-learnings.local/wp-admin
- **Stack:** WordPress 6.x · WooCommerce 8.x · PHP 8.2.27 · MySQL 8.0.35 · nginx
- **Currency:** KES (Kenyan Shilling)
- **Payment:** M-Pesa (Till: 323253) — gateway not yet implemented

## Local Development Environment

This site runs via **LocalWP** on Windows. Start/stop the site from the LocalWP desktop app — there are no CLI commands to boot the dev server.

- **WP root:** `app/public/`
- **Database:** name `local`, user `root`, host `localhost`, prefix `wp_`
- **Nginx config:** `conf/nginx/site.conf.hbs` (Handlebars template rendered by LocalWP)
- **PHP config:** `conf/php/php.ini.hbs`
- **MySQL config:** `conf/mysql/my.cnf.hbs`

## What Is (and Isn't) Tracked in Git

**Tracked:**
- `app/public/wp-content/themes/` — theme files (custom theme work goes here)
- `app/public/wp-content/mu-plugins/` — must-use plugins
- `conf/` — server config templates
- `docs/` — project documentation

**Ignored (not committed):**
- `app/public/wp-content/plugins/` — install plugins via WP Admin or WP-CLI
- `app/public/wp-content/uploads/` — media files
- `app/public/wp-config-local.php`, `.env` — secrets
- `vendor/`, `node_modules/`

## WordPress Development

Custom code is added as:
1. **Custom plugins** — create in `app/public/wp-content/plugins/tupate-*/` (these are gitignored; consider moving to mu-plugins if they must be tracked)
2. **Child theme or custom theme** — work in `app/public/wp-content/themes/`
3. **Must-use plugins** — `app/public/wp-content/mu-plugins/` (tracked in git, auto-loaded by WordPress)

### WP-CLI (via LocalWP shell)

Open a LocalWP shell for this site to run WP-CLI commands:

```bash
# Flush cache
wp cache flush

# Run a database query
wp db query "SELECT * FROM wp_posts LIMIT 5;"

# List active plugins
wp plugin list

# Import CSV / run custom commands
wp eval-file path/to/script.php
```

### Debugging

`WP_DEBUG` and `WP_DEBUG_LOG` can be enabled in `app/public/wp-config.php`. Logs go to `app/public/wp-content/debug.log` (gitignored via `*.log`).

## Active Plugins (installed, not committed)

- WooCommerce
- Jetpack
- Google for WooCommerce

## Features Roadmap (from `docs/PROJECT_INFO.md`)

1. Product categories by grade level and subject
2. Bulk upload tool (CSV import for educational materials)
3. M-Pesa payment gateway integration
4. Product filtering by grade/subject/price
5. Admin analytics dashboard
6. Student/Teacher roles and permissions