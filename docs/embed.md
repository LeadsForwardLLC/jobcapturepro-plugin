# JobCapturePro JavaScript Embed

A framework-agnostic embed of the JobCapturePro widgets for non-WordPress
sites (Wix, Squarespace, Webflow, plain HTML). It renders the same
components as the WordPress shortcodes, driven by the same API, from a
single self-contained script: `dist/embed/jcp-embed.min.js`.

> **⚠️ Shipping gate:** the embed places the customer's API key in
> page markup, same as the WP plugin already does via
> `wp_localize_script`. Per team decision (Aug 2026), the embed does
> **not ship to customers** until the API supports domain-restricted
> embed keys. Development and internal testing may proceed. The switch
> to embed keys is tracked in JCPWPP-94.

## Usage

```html
<script src="https://jobcapturepro.web.app/v1/jcp-embed.min.js" async></script>

<jcp-widget
    component="combined"
    companyid="COMPANY_ID"
    api-key="API_KEY"
></jcp-widget>
```

The bundle is fully self-contained: Swiper, the Google Maps loader,
icons, and the compiled stylesheet (injected once as a `<style>` tag)
are all included. The Google Maps API key is delivered by the `/map`
API response, exactly as on WordPress.

### Attributes

| Attribute | Meaning |
| --- | --- |
| `component` | `combined` (default) \| `full` \| `checkins` \| `map` \| `company-info` \| `checkin` |
| `api-key` | **Required.** JobCapturePro API key (Bearer token) |
| `api-base` | Override the API base URL (defaults to production) |
| *everything else* | Forwarded to the API as query params, mirroring WP shortcode atts. Dashes are stripped: `companyid` / `company-id`, `checkinid` / `checkin-id`, `pagesize`, `state`, … |

### Components

- `combined` — check-ins map + slider + footer (equivalent of
  `[jobcapturepro_combined]`; deliberately no company-info header)
- `full` — company-info header + map + slider + footer (equivalent of
  `[jobcapturepro_full]`). The header needs `companyid`; without it the
  company lookup has no name/address and the header is omitted.
- `checkins` — check-ins slider with infinite pagination
  (`[jobcapturepro_checkins]`); with `checkinid` and a single result it
  renders the single check-in detail view
- `map` — clustered check-ins map (`[jobcapturepro_map]`)
- `company-info` — company header only (`[jobcapturepro_company_info]`, requires `companyid`)
- `checkin` — one specific check-in as a single-card slider
  (`[jobcapturepro_checkin]`, requires `checkinid`)

### When something goes wrong

Like the WordPress plugin since 1.1.8, the widget never shows visitors
a technical error. Any failure (missing `api-key`, unknown `component`,
API unreachable, …) renders the neutral notice *"Check back later to
see recent jobs in this area!"*. The reason is logged to the browser
console and its code is on the notice element as `data-jcp-error`
(`missing_api_key`, `checkins_fetch_failed`, `map_fetch_failed`, …).

## Wix integration

Requires a paid Wix plan with a connected domain (custom elements do
not run on free `*.wixsite.com` sites).

1. In the Wix editor: **Add Elements → Embed Code → Custom Element**.
2. Set *Server URL* to the hosted bundle URL, *Tag name* to `jcp-widget`.
3. In the element's **Set Attributes** panel add `component`,
   `companyid`, and `api-key`.
4. Size the container generously — the combined view is tall (500px
   map + slider, plus the header for `full`). Wix gives the element a
   fixed-height box.

Fallback if the plan doesn't support custom elements: host a minimal
page using the embed and add it via **Embed a Site** (iframe).

## Prerequisites before a customer go-live

- [ ] **Embed-scoped keys** — API team ships domain-restricted keys
      (the gate above); the widget needs no code change, the customer
      just uses the scoped key in `api-key`.
- [ ] **CORS** — confirm the API allows the customer's domain (browser
      calls are already made from WP sites today, so this is likely
      already permissive).
- [ ] **Google Maps key referrers** — the Maps key returned by `/map`
      must allow the customer's domain in Google Cloud Console, or the
      map renders grey.
- [x] **Hosting** — both Firebase projects serve the bundle (see
      *Hosting & deployment* below).
- [ ] **CI deploys (optional)** — the two `FIREBASE_SERVICE_ACCOUNT_*`
      repo secrets do not exist yet, so deploys are manual (see
      [deploying.md](deploying.md)).
- [ ] **Custom domain (optional)** — if the script should be served
      from a JobCapturePro domain instead of `jobcapturepro.web.app`,
      add it in Firebase Hosting *before* customers paste the snippet;
      the `web.app` URL keeps working either way.

## Hosting & deployment

The bundle is hosted on Firebase Hosting: staging
(`travel-app-eor5yc`) and production (`jobcapturepro`). Deploys are
manual for now; CI workflows are in the repo but not enabled yet. Customer sites
should reference the production URL. The full runbook — manual deploy
commands, CI setup, verification, rollback, and how changes to the
embed are versioned — is in [deploying.md](deploying.md).

## Development

- Source: `src/embed/` (custom element) on top of `src/core/`
  (framework-agnostic modules shared with the WP bundles in `src/wp/`).
  Nothing in `src/core/` may reference WP globals — that boundary is
  what keeps a future extraction to a standalone package mechanical.
- Build: `npm run build` → `dist/embed/jcp-embed.min.js`.
- Local demo: `examples/embed-demo.html` (serve the repo root, e.g.
  `npx serve .`).
- The WP plugin release (`scripts/release.sh`) deliberately excludes
  `dist/embed/` from the plugin zip.
