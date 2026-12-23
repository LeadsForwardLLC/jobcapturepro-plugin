# Deploying the JS embed

How `dist/embed/jcp-embed.min.js` gets to Firebase Hosting. For what
the embed is and how sites use it, see [embed.md](embed.md).

## Two deliverables, one source tree

One `npm run build` produces both. They share `src/core/` and
`src/css/`, so a change there reaches both, each through its own
release path:

| Deliverable | Built to | Released by | Reaches customers when |
| --- | --- | --- | --- |
| WordPress plugin | `dist/js/`, `dist/css/` (+ the PHP) | `scripts/release.sh <version>` → `release/<version>` branch and a GitHub release with `jobcapturepro.zip` and `jobcapturepro-update.json` | the site updates the plugin (offered on its Plugins page from 1.1.10) |
| JS embed | `dist/embed/jcp-embed.min.js` | the workflows below → Firebase Hosting | within ~5 minutes of a production deploy |

The plugin release never contains the embed (`release.sh` adds only
`dist/js` and `dist/css`), and a Firebase deploy never contains plugin
files (`scripts/prepare-hosting.sh` copies only the embed bundle).

## Environments

| Env | Firebase project (alias) | Bundle URL |
| --- | --- | --- |
| Staging | `travel-app-eor5yc` (`staging`) | <https://travel-app-eor5yc.web.app/v1/jcp-embed.min.js> |
| Production | `jobcapturepro` (`production`) | <https://jobcapturepro.web.app/v1/jcp-embed.min.js> |

Aliases live in `.firebaserc`. The artifact is environment-agnostic:
the same file ships to both, and API selection happens through the
widget's `api-base` attribute. Both move only on a deliberate deploy
(staging will follow `main` automatically once CI is enabled, see *CI
pipelines*). **Customer sites should always reference the production
URL.**

## Manual deploy

This is the way to deploy today; the CI pipelines below are not enabled
yet.

Prereqs: `npm ci` run at least once, and `npx firebase-tools login`
with a Google account that can access the Firebase projects. Deploy
from a clean, committed checkout so the live file is traceable to a
commit.

```bash
# 1. Build the bundle, then assemble the hosting root (dist/hosting/)
npm run build && bash scripts/prepare-hosting.sh

# 2. Deploy (either or both)
npx firebase-tools deploy --only hosting --project staging
npx firebase-tools deploy --only hosting --project production
```

Order matters in step 1: webpack wipes `dist/` when the build starts,
so the prepare script must run after it (it errors if the bundle is
missing). The deploy uploads whatever is sitting in `dist/hosting/`,
so always rebuild first.

### Verify

```bash
curl -sI https://travel-app-eor5yc.web.app/v1/jcp-embed.min.js
curl -sI https://jobcapturepro.web.app/v1/jcp-embed.min.js
```

Expect `200` with `cache-control: public, max-age=300` and
`access-control-allow-origin: *`. The 5-minute max-age means embedding
sites pick up a new deploy within about 5 minutes.

### Which build is live?

Every bundle carries its version and the commit it was built from:

```bash
curl -s https://jobcapturepro.web.app/v1/jcp-embed.min.js | head -n 1
# /*! JobCapturePro embed 1.1.8 | build 1a2b3c4 */
```

On any page running the widget, the same values are available in the
browser console as `customElements.get('jcp-widget').version` and
`.build`.

- The **version** is the plugin version (see *Versioning* below). It
  says which plugin release the embed corresponds to.
- The **build** is the exact commit. Several builds can share a
  version, because `main` keeps moving between plugin releases. A
  `-dirty` suffix means the bundle was built from a checkout with
  uncommitted changes (a manual deploy that should be redone from a
  clean tree).

Builds are reproducible: checking out that commit and running
`npm ci && npm run build` yields the same bytes.

Bundles deployed before this stamp existed (the September 2026 deploy)
start directly with the Swiper banner.

## CI pipelines

**Not enabled yet.** The two repo secrets below do not exist, so both
workflows would fail; deploy manually until they are added. To enable:
create the secrets (see *Auth*), then uncomment the `push` trigger in
the staging workflow.

- **Staging** — `.github/workflows/deploy-embed-staging.yml`, run by
  hand from the Actions tab. Its automatic trigger (every push to
  `main` touching embed-relevant paths: `src/embed/`, `src/core/`,
  `src/css/`, `jobcapturepro.php`, build configs, lockfile) is
  commented out until the secret exists.
- **Production** — `.github/workflows/deploy-embed-prod.yml`, manual
  trigger only (Actions tab → *Deploy embed to production* → Run
  workflow), and only from `main`: the job is skipped for any other
  branch. The job targets the GitHub `production` environment, so
  configured required reviewers must approve before it runs.
- **Auth** — repo secrets `FIREBASE_SERVICE_ACCOUNT_TRAVEL_APP_EOR5YC`
  and `FIREBASE_SERVICE_ACCOUNT_JOBCAPTUREPRO`: service-account JSON
  minted by `npx firebase-tools init hosting:github`, run once per
  project (it names the secret after the project ID). Answer "No" to
  its workflow-generation questions and delete any
  `firebase-hosting-*.yml` files it scaffolds — the two workflows
  above replace them.

## Rollback

Firebase console → Hosting → Release history → Rollback. Previous
releases are retained; rollback is one click and propagates within the
same ~5-minute cache window.

## Versioning

### The version number

The plugin and the embed share one version. Its single source is the
`JOBCAPTUREPRO_VERSION` constant in `jobcapturepro.php`: WordPress
reads it from the plugin, and webpack reads it when building the embed.
Change it only with the script, which also updates the plugin header
and the README's *Stable tag*:

```bash
bash scripts/set-version.sh 1.1.9
```

For the two to match, `main` has to carry the version being released,
because the embed is built from `main` while the plugin is packaged on
a `release/*` branch. So a release goes:

1. Bump on `develop`/`main` through a normal PR: run the script, commit
   ("Bump version to 1.1.9").
2. Cut the plugin release: `bash scripts/release.sh 1.1.9`, then run the
   two commands it prints. They push the branch and publish the GitHub
   release with `jobcapturepro.zip` and `jobcapturepro-update.json`
   attached, which offers the update to customers' sites.
3. Deploy the embed from the same `main` (see *Manual deploy*).

`release.sh` still sets the version on the release branch itself, so a
plugin release is always correct even if step 1 was skipped; in that
case it ends with a note that `main` (and therefore the embed) is still
on the old number.

### The `/v1/` channel

`/v1/` is a moving channel, not a pinned version: every production
deploy replaces the file at the same URL, and every site embedding it
picks the new build up within the cache window. So:

- **Compatible changes** (fixes, new components, new optional
  attributes) deploy to `/v1/` as described above.
- **Breaking changes** (renaming or removing an attribute or
  component, changing what a key must look like) must not go to `/v1/`
  while customer sites still use the old form. Either keep the old form
  working alongside the new one, or publish the new behaviour under
  `/v2/` and leave `/v1/` serving the last v1 build.

## Not yet implemented

- **A second major channel (`/v2/`).** `scripts/prepare-hosting.sh`
  only writes `/v1/`, and every Firebase deploy replaces the whole
  site, so serving two majors means both files must be in
  `dist/hosting/` at deploy time. The simplest fix is to commit the
  final v1 bundle under a tracked `firebase/` directory (~165 KB) that
  the prepare script copies in.
- **Immutable per-version URLs** (`/releases/x.y.z/…`), for a customer
  who wants to pin. Same constraint and same fix: tracked copies folded
  into the hosting root.
