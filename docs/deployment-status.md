# Deployment status

Current state of the ROOTZ deployment, for picking up in a fresh session.
Operational detail lives in [deployment.md](deployment.md) — this file is only
"where things stand". **Last verified: 2026-09-05.**

## Live

| | |
|---|---|
| URL | <http://ol3iec55ue18xv0puv6opqkv.app.k-rnr.com> (temporary, Coolify wildcard) |
| Target domain | `rootz.om` — **not yet live, see Remaining** |
| Server | `5.223.60.213`, shared with KRNR, single Coolify node |
| Coolify project | `ROOTZ` · `knegblgpewphbmktcbz2c7uk` |
| Coolify app | `ol3iec55ue18xv0puv6opqkv` |
| Deployed from | `Amedharthy/Rootz`, branch `main`, auto-deploy on push |

First deploy succeeded on commit `a90ec0b`. Verified in a real browser: page
renders, Satoshi loads, no console or CSP errors, `/up` 200, `/dashboard` and
`/login` 404.

## Remaining

1. **DNS `A` record for `rootz.om` → `5.223.60.213`, no `AAAA`.** The only
   thing on the critical path. `.om` goes through an OMNIC-accredited
   registrar and is slower than a `.com`. Nothing else is blocked by it.
2. **TLS cutover** once DNS resolves — the checklist in
   [deployment.md](deployment.md#domain-and-tls). Do not reorder it.
3. **Auto-deploy has not been exercised yet.** The toggle is on; no push to
   `main` has happened since the app was created.
4. **Docker is not installed on the dev workstation**, so the image has only
   ever been built on the server. `docs/docker-local.md` has the smoke test.

## Things a fresh session needs to know

- **No database.** Static landing page; a test asserts zero queries.
  `DB_CONNECTION=sqlite` is declared but never connected to, and the entrypoint
  skips migrations while `DB_HOST` is unset. `pdo_pgsql` ships in the image so
  adding one later is an env change, not a rebuild.
- **`APP_URL` is load-bearing.** It drives `URL::forceScheme`, HSTS and CSP
  `upgrade-insecure-requests`. It must stay `http://` until a real Let's
  Encrypt certificate is serving, or the site renders blank while still
  returning 200 to `curl`. Same for `SESSION_SECURE_COOKIE=false`.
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

- The contact form is a mock and **discards every submission** — the site is
  publicly inviting enquiries into a void. Worth fixing first.
- Contact details, partners and statistics are placeholders, `TODO`-marked in
  `resources/js/data/landing-content.ts`.
- Hero and About imagery are brand gradients pending photography.
- Three pre-existing `tsc` errors in `resources/js/pages/auth/*`; CI does not
  typecheck.
