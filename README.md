# JobCapturePro WordPress Plugin

Connect your WordPress website to JobCapturePro's comprehensive job management system with interactive maps and detailed job displays.

| | |
| --- | --- |
| Stable tag | 1.2.1 |
| Requires at least | WordPress 5.0 |
| Tested up to | WordPress 7.1 |
| Requires PHP | 7.4 |
| License | [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html) |
| Source | https://github.com/LeadsForwardLLC/jobcapturepro-plugin |

## Description

JobCapturePro is a powerful WordPress plugin that connects your website to the JobCapturePro service, a comprehensive job management platform designed for service-based businesses. Display your completed jobs, customer interactions, and service locations directly on your WordPress site with beautiful, interactive components.

### Key Features

* **Job Check-ins Display**: Show detailed job check-ins with customer feedback, service details, and images
* **Interactive Maps**: Display job locations on Google Maps with markers and clustering for multiple locations
* **Company Information**: Show business details on any page
* **Mobile-Responsive Design**: All components are fully responsive and mobile-friendly

### What is JobCapturePro?

JobCapturePro is a Software-as-a-Service (SaaS) platform that helps service businesses convert real-world jobs into SEO-boosting web content!

This WordPress plugin serves as an interface to display your JobCapturePro data on your website, allowing you to showcase your work, service areas, and business activity to potential customers.

### External Service Requirements

This plugin connects to the JobCapturePro API service (https://api.jobcapturepro.com) to retrieve and display your business data. You must have an active JobCapturePro account to use this plugin. The plugin will make API calls to:

* Retrieve job check-in data
* Fetch company information and statistics
* Get location data for mapping features

For more information about JobCapturePro's terms of service, visit: https://jobcapturepro.com/termsfeed/terms-and-conditions/

### Available Shortcodes

**New Shortcodes (Recommended):**

* `[jobcapturepro_checkin]` - Display a single job check-in with full details
* `[jobcapturepro_before_after]` - Show a job's before and after photos side by side ([details](#before-and-after-photos))
* `[jobcapturepro_checkins]` - Show multiple check-ins in a responsive grid layout
* `[jobcapturepro_combined]` - Display the interactive map and check-ins slider together (no company header)
* `[jobcapturepro_full]` - Display the company information header, interactive map, and check-ins slider together
* `[jobcapturepro_company_info]` - Show business information and statistics
* `[jobcapturepro_map]` - Interactive map with job location markers

**Legacy Shortcodes (Backwards Compatibility):**

* `[jcp_checkin]`, `[jcp_all_checkins]`, `[jcp_combined_components]`, `[jcp_company_info]`, `[jcp_multimap]`

All shortcodes support `companyid` and `checkinid` parameters for targeted displays.

### Before and after photos

`[jobcapturepro_before_after checkinid="CHECKIN_ID"]` shows one check-in's photos under "Before" and "After" labels, with its description, date and town below.

* It goes by the Before and After tags on each photo, set in the mobile app or when editing the check-in in the dashboard.
* With several photos under a label, visitors move through them with arrows. Photos tagged During, untagged photos and photos marked as not visible are left out.
* If the check-in doesn't have at least one Before photo and one After photo, it looks the same as `[jobcapturepro_checkin]`.
* Only published check-ins are shown.

## Installation

1. Download [jobcapturepro.zip](https://github.com/LeadsForwardLLC/jobcapturepro-plugin/releases/latest/download/jobcapturepro.zip). GitHub's own "Source code" and "Download ZIP" links are not the built plugin.
2. In WordPress, go to Plugins > Add Plugin > Upload Plugin, choose the zip, then install and activate it
3. Go to Settings > General and configure your JobCapturePro API settings
4. Enter your JobCapturePro API key (obtain from your JobCapturePro account dashboard)
5. Use the provided shortcodes on any post or page to display your job data

From version 1.1.10, new versions appear on the Plugins page like any other update, and you can turn on auto-updates there.

To update from an older version, upload the new zip the same way. If WordPress offers to replace the current plugin, accept. If it installs a second copy instead, activate the new copy (this switches the old one off), then delete the old one. Your API key is kept.

## Frequently Asked Questions

**Do I need a JobCapturePro account to use this plugin?**

Yes, this plugin requires an active JobCapturePro service account. The plugin serves as an interface to display data from the JobCapturePro platform on your WordPress website.

**How do I get a JobCapturePro API key?**

Log into your JobCapturePro account dashboard and navigate to the API settings section. Your API key will be displayed there, or you can generate a new one if needed.

**Is my data secure?**

All communication with the JobCapturePro API uses secure HTTPS connections. Your API key should be kept confidential and only entered in your WordPress admin settings.

**Where is the source code?**

Full source code available at: https://github.com/LeadsForwardLLC/jobcapturepro-plugin

## Development

### Prerequisites

- Node.js 18+
- npm
- Docker (optional, for the local WordPress environment)

### Getting Started

- `git clone https://github.com/LeadsForwardLLC/jobcapturepro-plugin`
- `cd jobcapturepro-plugin`
- `npm install` - Install dependencies
- `npm run build` - Build for production
- `npm run dev` - Development build with watch

### Local WordPress environment

`docker-compose.yml` starts MariaDB, the latest WordPress image with this repository mounted as the plugin, and a WP-CLI service that shares the same install.

- `docker compose up -d` - start the stack, then browse to http://localhost:8888 to finish the WordPress install
- `docker compose run --rm cli wp plugin activate jobcapturepro` - run any WP-CLI command against the site
- `docker compose down -v` - start fresh (also needed after pulling a newer `wordpress` image, since core lives in a volume)

To test a released zip or an update instead of the code you're working on, see [testing/README.md](testing/README.md).

### Plugin Structure

* Main plugin file: `jobcapturepro.php`
* Admin functionality: `admin/class-jobcapturepro-admin.php`
* Shortcodes: `public/class-jobcapturepro-shortcodes.php`
* Templates: `includes/class-jobcapturepro-templates.php` and `templates/`
* Core functionality: `includes/class-jobcapturepro.php`
* Front-end sources: `src/` (see below), built to `dist/` by webpack

### Source layout

- `src/core/` — framework-agnostic modules (API client, renderers, map/slider/pagination). Must not reference WordPress globals.
- `src/wp/` — thin adapters that read `wp_localize_script` data and boot the core modules; built to `dist/js/` for the WP plugin.
- `src/embed/` — the `<jcp-widget>` custom element for non-WordPress sites (Wix etc.); built to `dist/embed/jcp-embed.min.js`. See [docs/embed.md](docs/embed.md).
- `src/css/` — the Tailwind stylesheet shared by both; built to `dist/css/` for the WP plugin and inlined into the embed bundle.

### Releasing

The version lives in `jobcapturepro.php` (`JOBCAPTUREPRO_VERSION`) and is shared by the plugin and the JS embed. Before a release, bump it on `develop`/`main` through a normal PR with `bash scripts/set-version.sh <version>`, which also updates the plugin header and the **Stable tag** row above.

`scripts/release.sh <version> [base-branch]` builds `dist/`, creates `release/<version>` from the base branch (default `main`), sets the same version there, and strips development files so only the production plugin files remain. It then builds `dist/jobcapturepro.zip` and `dist/jobcapturepro-update.json` from that branch and prints the two commands that push the branch and publish the GitHub release with both files attached.

Always attach both files, with the tag `v<version>`:

- `jobcapturepro.zip`: the website and the dashboard download it from the latest release, so a release without it breaks their download buttons.
- `jobcapturepro-update.json`: installed plugins (1.1.10 and later) read it to see whether there is a newer version. Without it, sites are not offered the update.

`scripts/package.sh <tag>` rebuilds both for an existing release.

### How sites get updates

Publishing a release offers it to every site with 1.1.10 or later. WordPress checks about twice a day and when someone opens the Plugins page (at most hourly there), and sites with auto-updates on install it by themselves. So try the zip on a test site **before** publishing.

- **To withdraw a bad release**, mark the previous one as latest: `gh release edit v<previous> --latest`. Sites that already updated stay on the bad version, because WordPress never goes back to a lower number. Publish a fix with a higher version for them.
- **Keep the repository public and under this name.** The address is built into the installed plugins (`includes/class-jobcapturepro-updater.php`). If the repository becomes private, sites keep working but stop seeing updates. GitHub redirects a renamed repository until another one takes the old name.
- **To move releases elsewhere**, first publish a version here that has the new address, and keep this address working until sites have updated.
- **Whoever can publish a release here can run code on customers' sites.** Keep write access to the repository small and require two-factor sign-in.
- A copy that is a git checkout, such as the local environment above, is never offered updates, because an update would delete it.

The release contains only the WordPress plugin. The JS embed (`dist/embed/`) is never part of it; it is deployed to Firebase Hosting separately, see [docs/deploying.md](docs/deploying.md).

## Third-Party Services

This plugin relies on the following external services:

**JobCapturePro API** (https://api.jobcapturepro.com)
- Purpose: Retrieve job, customer, and business data
- Data transmitted: API key, company ID, check-in ID parameters
- Terms of Service: https://www.jobcapturepro.com/terms-of-service
- Privacy Policy: https://www.jobcapturepro.com/privacy-policy

**GitHub** (https://github.com)
- Purpose: Check for new versions of this plugin and download them
- Data transmitted: Server IP address and plugin version on each check, plus the site address and WordPress version when WordPress downloads an update
- Terms of Service: https://docs.github.com/en/site-policy/github-terms/github-terms-of-service
- Privacy Policy: https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement

**Google Maps API** (https://maps.googleapis.com)
- Purpose: Displaying interactive maps with location markers
- Data transmitted: Search terms, IP addresses, latitude/longitude coordinates, map interactions (as per Google Maps Platform Terms Section 4.4)
- Terms of Service: https://cloud.google.com/maps-platform/terms
- Privacy Policy: https://policies.google.com/privacy

## System Requirements

* WordPress 5.0 or higher
* PHP 7.4 or higher
* cURL extension for API communications

## Changelog

### 1.0.0

* Initial release
* Job check-ins display functionality
* Interactive Google Maps integration
* Heat map visualization features
* Company information components
* Responsive design for all components
* Feature toggle system for customizable displays
* Comprehensive shortcode system
* Error handling for service unavailability
* Security enhancements and data sanitization

## Upgrade Notice

### 1.0.0

Initial release of JobCapturePro WordPress plugin. Connect your website to your JobCapturePro service account to display job information and interactive maps.
