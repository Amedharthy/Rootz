# Deploying ROOTZ to Coolify

ROOTZ deploys to a Coolify node as a single Docker container built from the
`Dockerfile` in this repo. There is no CI deploy job: Coolify
watches `main` and rebuilds on every push.

The sister project KRNR runs the same starter kit on the same server, and most
of this file is its operational experience carried across — particularly the
TLS ordering in [Domain and TLS](#domain-and-tls), which was written after a
real outage.

---

## What's in the box

| File | Purpose |
|---|---|
| `Dockerfile` | 3-stage build: Node (Vite assets) → Composer (vendor) → PHP-FPM + nginx + supervisord runtime |
| `.dockerignore` | Keeps secrets, dev artefacts and rebuilt deps out of the build context |
| `docker/nginx/nginx.conf` | Global nginx config — gzip, security headers, real client IP from the proxy |
| `docker/nginx/default.conf` | Site config — Laravel front controller, asset caching, PHP-FPM passthrough |
| `docker/php/php.ini` | Production PHP — opcache + JIT, sane limits, errors to stderr |
| `docker/php/php-fpm.conf` | PHP-FPM pool — Unix socket, dynamic process manager |
| `docker/supervisord.conf` | Supervises nginx, php-fpm and the scheduler, all logging to stdout/stderr |
| `docker/entrypoint.sh` | Builds caches (and migrations plus the first demo seed, if a database is attached), then execs supervisord |
| `docker-compose.yml` | Local smoke test only — never used by Coolify |
| `.env.production.example` | Template of every environment variable Coolify needs |

Lint and tests are the existing workflows in `.github/workflows/`. They are
**not** a gate on deployment — see [Accepted risk](#accepted-risk-ungated-auto-deploy).

---

## Architecture

```
                      ┌────────────────────────────────────┐
                      │  VPS (Coolify host, shared with    │
                      │  KRNR — separate Coolify project)  │
    GitHub push  ─►   │                                    │
    to main           │  Coolify webhook                   │
                      │     │                              │
                      │     ▼                              │
                      │  docker build (Dockerfile)         │
                      │     │                              │
                      │     ▼                              │
                      │  Traefik (TLS) ──► rootz:80        │
                      │                    ┌─────────────┐ │
                      │                    │ nginx +     │ │
                      │                    │ php-fpm     │ │
                      │                    └─────────────┘ │
                      └────────────────────────────────────┘
```

Traefik terminates TLS and forwards plain HTTP to the container on port 80.
Inside the container, supervisord runs nginx and php-fpm; nginx talks to
php-fpm over a Unix socket. A third process runs the Laravel scheduler for the
event demo. While the demo is on, its Postgres resource is a second container.

---

## Running without a database

The public site needs none, on purpose:

- The landing page is static copy. `tests/Feature/LandingPageTest.php` asserts
  it issues **zero** database queries.
- The contact form emails each message through Zoho and stores nothing. If
  sending fails, the visitor is told so and given the address to write to.
- The dashboard, account settings and every auth route are gated behind
  `features.admin_panel`, which defaults to false. See `config/features.php`.

Only the [event demo](#the-event-demo) uses a database. To keep the landing page
independent of it, **these never change, whatever else is switched on**:

```
SESSION_DRIVER=cookie
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Moving sessions or cache into the database would take the landing page down
with it. With `DB_HOST` empty, `docker/entrypoint.sh` skips migrations and
nothing opens a connection.

`CACHE_STORE=file` lives inside the container, so it resets on every redeploy.
That also resets rate-limit counters, which is harmless.

### Turning the admin panel on later

1. Attach a Postgres database of its own. Do not reuse the demo's: it is wiped
   every night.
2. Set `DB_CONNECTION=pgsql` plus `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
   `DB_USERNAME`, `DB_PASSWORD`.
3. Set `FEATURE_ADMIN_PANEL=true`.
4. Redeploy.

Note that enabling the panel also re-enables `'unsafe-inline'` in the
`script-src` CSP directive, because Ziggy's `@routes` block is an inline
script. That is handled automatically in
`app/Http/Middleware/SetSecurityHeaders.php`.

---

## The event demo

| Path | Who can open it | Switch |
|---|---|---|
| `/farm`, `/client` | Anyone with the shared login (HTTP Basic Auth) | `DEMO_ENABLED` |
| `/batch/{code}` | Anyone; this is what the QR codes open | `DEMO_PUBLIC_BATCH` |

### Turning it on

1. Create a Postgres resource in the Coolify **ROOTZ** project with the database
   name `rootz_demo`, not publicly exposed. The reset refuses to run on any
   database whose name does not end in `_demo`. Never use KRNR's Postgres.
2. Add the database, demo and mail variables from `.env.production.example`,
   all runtime only. Type passwords into Coolify and nowhere else.
3. Redeploy, then read the deploy log. `MIGRATIONS FAILED` or `DEMO SEED FAILED`
   does not stop the container, so the log is the only place it shows.

### Turning it off

Set `DEMO_ENABLED=false` and redeploy: both private pages return 404. Or set
`DEMO_EXPIRES_AT` in advance (`2026-12-20` means through the end of that day,
Muscat time; an unreadable value closes the demo). Leave `DEMO_PUBLIC_BATCH` on
for as long as printed QR codes are in use, because they need the database too.

### Running it

In **Application → Terminal**:

```bash
php artisan demo:access-log            # who signed in: time, IP, device
php artisan demo:access-log --failed   # failed sign-ins only
php artisan demo:reset                 # back to the starting data, under a second
```

The reset also runs every night at 00:05 Muscat time, which keeps
`RZ-26-0142` on day 22 of 45. Anything created during the day is wiped. Access
log entries outlive the reset and are pruned after 90 days.

To change the password, edit `DEMO_PASSWORD` in Coolify and redeploy. Everyone
signed in is asked again.

---

## Three application-code details that exist only because of the proxy

These are easy to mistake for boilerplate and delete. They are not.

### `trustProxies` — `bootstrap/app.php`

Behind Traefik, `REMOTE_ADDR` is the proxy. Without trusting it, Laravel never
sees the real client IP or the forwarded scheme.

The trusted list is the RFC1918 private ranges plus localhost, taken from
`TRUSTED_PROXIES` if set. **Never set it to `*`** — that lets any client forge
`X-Forwarded-For` and `X-Forwarded-Host`, which is a rate-limit bypass and a
cache/redirect poisoning vector. Leaving the variable unset gives the correct
default.

### `URL::forceScheme` — `app/Providers/AppServiceProvider.php`

Traefik forwards `X-Forwarded-Proto: https` **even on its plain-HTTP port-80
entrypoint**. Once proxies are trusted, `$request->isSecure()` returns true on
a site with no TLS listener at all — so Laravel generates `https://` asset
URLs pointing at a port nothing answers on, every stylesheet and script fails,
and the page renders as a blank white screen.

`curl` still returns 200 the whole time. Only a real browser shows it.

`APP_URL` is the only trustworthy signal for how the site is reachable, so URL
generation is pinned to its scheme. Setting `APP_URL` to `https://` once a
certificate exists flips everything back with no code change.

This matters more for ROOTZ than it did for KRNR, because `rootz.om` DNS did
not exist at launch time and the site therefore ran on plain HTTP for a while
— exactly the window in which the bug bites.

### `SetSecurityHeaders` — `app/Http/Middleware/SetSecurityHeaders.php`

Same reasoning applied to two headers that are much harder to undo:

- **HSTS** is gated on the `APP_URL` scheme, not `isSecure()`. While the origin
  is HTTP, it sends `Strict-Transport-Security: max-age=0` to actively expire
  any pin a previous deploy issued. KRNR once shipped a one-year pin on an
  HTTP-only origin and made its own site unreachable.
- **`upgrade-insecure-requests`** is added to the CSP only once `APP_URL` says
  https, for the blank-page reason above.

The CSP itself is strictly same-origin — ROOTZ self-hosts Satoshi and ships no
analytics or tag manager, so no third-party origin appears in any directive.
`tests/Feature/SecurityHeadersTest.php` asserts that, so adding a CDN or font
host later has to be a deliberate change rather than a quiet one.

nginx also sets `X-Content-Type-Options`, `X-Frame-Options` and
`Referrer-Policy` (`docker/nginx/nginx.conf`). The duplication is intentional:
the middleware keeps them working under `php artisan serve` and would survive
nginx being swapped out.

---

## First deploy

### Step 0 — grant the GitHub App access to the repo

Coolify's GitHub App is currently scoped to `Amedharthy/KRNR` only.
`Amedharthy/Rootz` has to be added in the GitHub App's installation settings
before Coolify can offer it in the repository picker. This is the most common
first-step snag: the repo simply will not appear in the dropdown.

### Step 1 — create the application

1. **New project `Rootz`** — a separate project from `KRNR`, sharing the same
   server.
2. **New Resource → Private Git Repository** → `Amedharthy/Rootz`, branch
   `main`.
3. **Build Pack:** Dockerfile. **Dockerfile location:** `/Dockerfile`.
4. **Port:** `80` (matches `EXPOSE 80`).
5. **Health check path:** `/up` — Laravel's built-in endpoint, registered via
   `health: '/up'` in `bootstrap/app.php`.
   > Leave the **health check response text empty**. KRNR's app has a stray
   > `"Hell yeeee"` in that field while its endpoint returns something else
   > entirely; do not copy that.
   >
   > nginx also serves a php-independent `/healthz` that returns `ok`. It is
   > not what Coolify checks, but it is useful for telling "nginx is up, PHP is
   > dead" apart from "the container is down".
6. **Auto Deploy on Push:** ON.
7. **Domain:** leave blank for now, or take the Coolify-generated hostname. The
   server's wildcard domain is `http://app.k-rnr.com` and `*.app.k-rnr.com`
   resolves to the VPS, so a generated URL will genuinely work. Real domain
   comes later — see [Domain and TLS](#domain-and-tls).
8. **Save, but do not deploy yet.** Environment first.

### Step 2 — environment variables

Paste `.env.production.example` and fill it in. The minimum:

| Key | Value |
|---|---|
| `APP_NAME` | `ROOTZ TECHNOLOGIES` |
| `APP_ENV` | `production` |
| `APP_KEY` | generate locally with `php artisan key:generate --show`, paste the `base64:...` line |
| `APP_DEBUG` | `false` |
| `APP_URL` | **`http://<the-coolify-host>`** — plain `http://` until TLS is real |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `warning` |
| `FEATURE_ADMIN_PANEL` | `false` |
| `SESSION_DRIVER` | `cookie` |
| `SESSION_ENCRYPT` | `true` |
| `SESSION_SECURE_COOKIE` | **`false`** — must stay false until TLS works |
| `CACHE_STORE` | `file` |
| `QUEUE_CONNECTION` | `sync` |
| `DB_CONNECTION` | `sqlite`, or `pgsql` for [the event demo](#the-event-demo) |
| `MAIL_MAILER` | `smtp`, with the other `MAIL_*` values; with `log` the contact form reports failure |
| `TRUSTED_PROXIES` | leave **unset** |
| `VITE_APP_NAME` | `${APP_NAME}` |

Mark every value **Build Time = false**. None are needed during the build, and
build-time variables end up baked into image layers.

### Step 3 — deploy

Click **Deploy**. Coolify pulls the repo, builds the image, starts the
container, runs the entrypoint, health-checks `/up` until it returns 200, then
swaps traffic over.

First build is roughly 4–6 minutes. Later builds are faster once layers cache.

Then verify — **in a real browser, not only with curl**:

```bash
curl -sI http://<host>/up | head -1        # expect HTTP/1.1 200
```

and open the site. Confirm the page renders (not a blank white screen), the
headline is set in Satoshi rather than a fallback sans, and `/dashboard` and
`/login` both return 404.

### Step 4 — verify auto-deploy

Push a trivial commit to `main`. Coolify should pick up the webhook within
about 30 seconds; watch the **Deployments** tab for queued → building →
running with no manual step.

---

## Domain and TLS

**Do not start this until DNS resolves.** And **do not reorder these steps** —
the ordering is what the KRNR outage taught.

### Prerequisite: DNS for `rootz.om`

`.om` is Oman's ccTLD, administered by OMNIC through accredited registrars.
Registration and record changes can be slower and more manual than a `.com`,
so confirm the domain is registered and under your control before planning
around it.

1. Create an **`A` record**: `rootz.om` → the VPS IPv4 address (the same host
   serving `k-rnr.com`, `5.223.60.213` at the time of writing).
2. **Do not create an `AAAA` record** unless the VPS genuinely serves IPv6.
   Let's Encrypt prefers IPv6, and a stale or wrong `AAAA` silently breaks
   HTTP-01 validation — a failure that presents as "the certificate just won't
   issue".
3. Confirm port 80 is reachable from the internet; ACME HTTP-01 needs it.

Verify before going further:

```bash
nslookup rootz.om 8.8.8.8
nslookup -type=AAAA rootz.om 8.8.8.8   # should return no answer
curl -sI http://rootz.om/ | head -1
```

### Cutover checklist

- [ ] 1. DNS `A` record resolves to the VPS, no stray `AAAA`, port 80 reachable.
- [ ] 2. Coolify → application → **Settings → Domains**: set **`https://rootz.om`**.
       The `https://` prefix is the trigger; Coolify only asks Traefik for a
       certificate when it sees it.
- [ ] 3. Wait ~30–90s, then confirm the certificate is **genuine**, not
       Traefik's self-signed placeholder:
       ```bash
       echo | openssl s_client -connect rootz.om:443 -servername rootz.om 2>/dev/null | openssl x509 -noout -issuer
       ```
       Expect `C=US, O=Let's Encrypt`. `CN=TRAEFIK DEFAULT CERT` means ACME
       failed — **stop here** and work through
       [Troubleshooting](#troubleshooting-the-certificate-is-traefik-default-cert).
- [ ] 4. Only now enable **Force HTTPS redirect**. Turning it on while the cert
       is still the placeholder sends every visitor to a full-page trust warning.
- [ ] 5. In one save: `APP_URL=https://rootz.om`, `SESSION_SECURE_COOKIE=true`,
       `SESSION_ENCRYPT=true`.
- [ ] 6. Redeploy. `APP_URL` flips `URL::forceScheme`, HSTS and
       `upgrade-insecure-requests` together.
- [ ] 7. Verify:
       ```bash
       curl -sI https://rootz.om | grep -i "strict-transport-security\|^HTTP"
       ```
       Expect `HTTP/2 200` and `max-age=31536000; includeSubDomains`. Confirm
       the session cookie carries `Secure`. **Then load it in a browser** — the
       blank-page failure is invisible to curl.

**Why the order is strict.** `SESSION_SECURE_COOKIE=true` on a plain-HTTP
origin makes the browser refuse to send the cookie at all. And `APP_URL=https://`
before a working certificate turns a trust warning into a blank page, because
HSTS plus `upgrade-insecure-requests` rewrite every asset URL to an origin
nobody accepts.

Leave `APP_URL` on `http://` throughout any troubleshooting. A placeholder cert
is not a working certificate.

### Troubleshooting: the certificate is `TRAEFIK DEFAULT CERT`

Port 443 answers, but with a self-signed placeholder. This means the Traefik
router labels applied and the **ACME run failed** — a different problem from
"HTTPS isn't set up".

Rule out the network side first (commands above). If DNS and both ports are
correct, the cause is on the Coolify/Traefik side. Ordered by how often each is
the culprit:

1. **No ACME email configured.** This server's proxy has
   `--certificatesresolvers.letsencrypt.acme.httpchallenge`,
   `.httpchallenge.entrypoint` and `.storage=/traefik/acme.json` but **no
   `--certificatesresolvers.letsencrypt.acme.email=` flag**. Issuance currently
   works regardless (`k-rnr.com` holds a real certificate), but nothing is
   receiving Let's Encrypt expiry or problem notices. Worth adding at
   **Servers → localhost → Proxy**, then restarting the proxy.
2. **Corrupted or stale `acme.json`.** Coolify's documented fix is to delete it
   and restart the proxy: `rm /data/coolify/proxy/acme.json`. **That file holds
   every certificate on the server**, including KRNR's — deleting it forces all
   of them to re-issue and can trip rate limits. Check what else depends on it
   first. Traefik also refuses the file unless its mode is `600`.
3. **Proxy not restarted** after the domain change, so new labels were never read.
4. **Let's Encrypt rate limit** — 5 failed validations per hostname per hour.
   Retrying digs the hole deeper; the log says `too many failed authorizations`.
   Fix the cause, wait an hour, then retry once.
5. **A `CAA` record** on `rootz.om` that does not list `letsencrypt.org` blocks
   issuance regardless of everything else. Windows `nslookup` cannot query CAA
   — use an online lookup.
6. **A third-party proxy in front.** Cloudflare's orange cloud breaks both
   HTTP-01 and TLS-ALPN-01. Either stop proxying or move to a DNS challenge.

**Read the proxy log from the right place.** `docker logs coolify-proxy` only
works on the *host*. Coolify's *Application → Terminal* is inside the app
container, which has no Docker socket, so the command silently returns nothing
there. Use **Servers → localhost → Proxy** (it has a Logs view) or
**Server → Terminal**. Search for `acme`.

### Fallback: DNS-01

If HTTP-01 cannot be made to work, switch resolvers at
**Servers → localhost → Proxy**:

```
- '--certificatesresolvers.letsencrypt.acme.dnschallenge.provider=<provider>'
- '--certificatesresolvers.letsencrypt.acme.dnschallenge.delaybeforecheck=0'
```

with the provider's API token in the proxy's `environment:`, then restart the
proxy. Raise `delaybeforecheck` to `30` if propagation is slow. Check the lego
provider list (<https://go-acme.github.io/lego/dns/>) for `.om` registrar
support before migrating nameservers.

If this brings Cloudflare into the stack, it must be **DNS-only (grey cloud),
never proxied** — proxied mode would collapse every visitor into a handful of
Cloudflare edge IPs unless `TRUSTED_PROXIES` were widened to their published
ranges.

---

## Accepted risk: ungated auto-deploy

Deployment is Coolify's push webhook on `main`, with no CI gate. **A bad commit
on `main` reaches production in roughly three minutes**, whether or not `tests`
and `linter` pass. KRNR runs the same way; this is a recorded decision, not an
oversight.

The two escalations, in increasing order of effort:

1. GitHub branch protection requiring both checks before merge.
2. Moving the deploy trigger into a GitHub Action that calls Coolify's deploy
   API once CI is green.

---

## Operating notes

**Logs.** Coolify's **Logs** tab shows the container's stdout/stderr. nginx and
php-fpm both route there via supervisord, and `LOG_CHANNEL=stderr` puts Laravel
in the same stream.

**Artisan.** **Application → Terminal** opens a shell inside the running
container. Note `opcache.validate_timestamps=0`: PHP never re-checks file
mtimes, so editing code in the container has no effect until a redeploy. That
is deliberate for production.

**Rolling back.** **Deployments → previous green deploy → Redeploy.** Coolify
keeps the last several built images.

**Uploads.** If user uploads are ever added (`storage/app/public/...`), mount a
Coolify persistent volume at `/var/www/html/storage` — otherwise files vanish
on every redeploy.

**Queues and scheduling.** There are none. `QUEUE_CONNECTION=sync` runs jobs
inline. Adding real background work means a second supervisord program block in
`docker/supervisord.conf` (or a separate Coolify resource running
`php artisan schedule:work`).

**Scaling.** If the app ever gets heavy, raise `pm.max_children` in
`docker/php/php-fpm.conf` in proportion to RAM — roughly 30 MB per FPM worker.

---

## Known content gaps

Deliberately shipped as-is; none of them block deployment, but the first one
should not stay true for long:

- **The contact form is a mock and discards submissions.** The site publicly
  invites enquiries through a form that silently drops them.
- Contact details, the partner list and the statistics are placeholders,
  `TODO`-marked in `resources/js/data/landing-content.ts`.
- Hero and About imagery are brand gradients pending photography.
- Three pre-existing `tsc` errors in
  `resources/js/pages/auth/{login,register,reset-password}.tsx`. They sit
  behind the disabled admin panel and CI does not typecheck.
