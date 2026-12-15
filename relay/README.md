# Ayar price relay

A Cloudflare Worker outside Iran that fetches foreign price APIs for the server in Iran.
It only fetches the hosts listed in `ALLOWED_HOSTS` and needs the shared secret.

```bash
npx wrangler deploy
npx wrangler secret put RELAY_SECRET
```

Then in `backend/.env`:

```
RELAY_URL=https://ayar-price-relay.<account>.workers.dev
RELAY_SECRET=<the same secret>
```

Sources marked "via relay" in the admin panel (Price sources) go through it. With `RELAY_URL` empty, they are fetched directly.
