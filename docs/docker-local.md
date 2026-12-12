# Running the production image locally

This smoke-tests the real production image on a workstation before pushing.
Production deploys go through Coolify and build the `Dockerfile` directly —
`docker-compose.yml` is never read there.

It is worth doing because the container is where the image-only failures show
up: a PHP extension that did not compile, a missing font in the Vite output, an
entrypoint that exits. The test suite cannot see any of those.

## Run

```bash
export APP_KEY="$(php artisan key:generate --show)"
docker compose up --build
```

Or without compose:

```bash
docker build -t rootz:local .

docker run --rm -p 8080:80 \
  -e APP_KEY="$(openssl rand -base64 32 | sed 's/^/base64:/')" \
  -e APP_ENV=production -e APP_DEBUG=false \
  -e APP_URL=http://localhost:8080 \
  -e FEATURE_ADMIN_PANEL=false \
  -e SESSION_DRIVER=cookie -e CACHE_STORE=file -e QUEUE_CONNECTION=sync \
  rootz:local
```

## What to check

```bash
curl -sI http://localhost:8080/up      | head -1   # 200 — what Coolify health-checks
curl -sI http://localhost:8080/healthz | head -1   # 200 — nginx, independent of PHP
curl -sI http://localhost:8080/dashboard | head -1 # 404 — admin panel is off
curl -sI http://localhost:8080/login     | head -1 # 404
```

Then **open <http://localhost:8080> in a real browser**, and confirm:

- The page renders. A blank white page with 200s in curl is the
  `X-Forwarded-Proto` failure described in `deployment.md`.
- Headings are set in Satoshi, not a fallback sans. Check the console for
  font 404s; `document.fonts.check('700 48px Satoshi')` should be `true`.
- The console shows **no Content-Security-Policy violations**. The production
  CSP is strictly same-origin with `script-src 'self'` — no inline escape
  hatch — so anything that introduces an inline script or a third-party origin
  will fail here first.

Confirm the image is carrying the font:

```bash
docker run --rm rootz:local ls public/build/assets | grep Satoshi
```

The Dockerfile already fails the build if Vite did not emit it, so this should
never be empty.

## Notes

- `APP_URL` is `http://` on purpose. There is no TLS in front of the container,
  and `APP_URL` drives `URL::forceScheme`, HSTS and `upgrade-insecure-requests`.
  Setting it to `https://` here reproduces the blank-page failure rather than
  testing anything useful.
- There is no database service, so `/farm` and `/client` return 404. CI boots the
  image both with and without Postgres. See "Running without a database" in
  `deployment.md`.
- `APP_DEBUG=false` means a fatal error renders a bare 500 page. To see the
  actual exception while debugging, add `-e APP_DEBUG=true`, and check the
  container logs either way — Laravel, nginx and php-fpm all log to
  stdout/stderr.
