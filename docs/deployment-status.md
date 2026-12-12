# Deployment status

Current state of the ROOTZ deployment, for picking up in a fresh session.
Operational detail lives in [deployment.md](deployment.md) — this file is only
"where things stand". **Last updated: 2026-12-13.**

## Live

| | |
|---|---|
| URL | <https://rootz.om>, HTTPS with HSTS on |
| Server | `5.223.60.213`, shared with KRNR, single Coolify node |
| Coolify project | `ROOTZ` · `knegblgpewphbmktcbz2c7uk` |
| Coolify app | `ol3iec55ue18xv0puv6opqkv` |
| Deployed from | `Amedharthy/Rootz`, branch `main`, auto-deploy on push |

## The event demo

Private farm dashboard and client portal, public QR batch page, and a working
contact form. How to switch it on and off is in
[deployment.md](deployment.md#the-event-demo).

Merging the code changes only the landing page copy and the contact form. The
demo stays at 404 until its variables are set.

Before it can go live:

1. **Postgres.** A running resource in the ROOTZ project with a database named
   `rootz_demo`.
2. **Demo, database and mail variables** in Coolify.
3. **Mailbox password.** Until it is set, the contact form
   tells visitors that sending failed.

After it is live, check on real devices: the access log shows a visitor's IP
rather than the proxy's, the printed `RZ-26-0142` code scans, and a contact
message arrives.

## Things a fresh session needs to know

- **The landing page uses no database**; a test asserts zero queries. Only the
  demo does. Keep `SESSION_DRIVER=cookie` and `CACHE_STORE=file`, or the landing
  page starts depending on it. The entrypoint skips migrations while `DB_HOST`
  is unset.
- **`APP_URL` is load-bearing.** It drives `URL::forceScheme`, HSTS and CSP
  `upgrade-insecure-requests`. It is `https://` now that a real
  certificate is serving. If the certificate is ever lost, set it back to
  `http://`, or the site renders blank while still returning 200 to `curl`.
- **`FEATURE_ADMIN_PANEL=false`** keeps the dashboard and every auth route at
  404. Turning it on also re-adds `'unsafe-inline'` to `script-src`, because
  Ziggy's `@routes` is an inline script.
- **Never set `TRUSTED_PROXIES=*`.** Leave it unset; the code defaults to the
  RFC1918 ranges.
- **Auto-deploy is ungated** — a bad commit on `main` reaches production in
  about three minutes whether or not CI passes. Accepted trade-off.
- **Do not touch anything KRNR.** It shares the server and the Traefik proxy.
  In particular `acme.json` holds KRNR's certificate too, so the "delete it and
  restart the proxy" fix is not safe here without checking.

## Traps already hit (don't rediscover these)

- **Coolify defaults new apps to port 3000.** The container listens on 80; the
  mismatch is a silent 502. Also check Dockerfile location and that the health
  check is actually *enabled* — none of the three saved on the first attempt.
- **Inertia's default page path is `resources/js/Pages`**, this repo uses
  lowercase `pages`. Windows resolves both, Linux does not, so it passed
  locally and broke CI. Fixed in `config/inertia.php`, guarded by
  `tests/Feature/InertiaPagePathTest.php`.
- **Traefik has no ACME email configured.** Issuance works, but nobody receives
  expiry notices.

## Known gaps (deliberate, not bugs)

- The water figures, the contact mailbox and whether climate control is
  automatic are unconfirmed, `TODO`-marked in
  `resources/js/data/landing-content.ts`. No phone number is published.
- Three pre-existing `tsc` errors in `resources/js/pages/auth/*`; CI does not
  typecheck.
- `www.rootz.om` is not set up.
