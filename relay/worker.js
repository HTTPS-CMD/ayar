/**
 * Ayar price relay — a Cloudflare Worker outside Iran.
 *
 * Some foreign price APIs refuse requests from Iranian servers. The Laravel server calls
 *   GET /fetch?url=<encoded upstream URL>   with header  X-Relay-Secret: <RELAY_SECRET>
 * and this worker fetches the URL and returns the response unchanged.
 * Headers named X-Fwd-<name> are forwarded upstream as <name> (e.g. API keys).
 *
 * Only hosts in ALLOWED_HOSTS can be fetched, so the worker is not an open proxy.
 */
const ALLOWED_HOSTS = new Set([
  'api.gold-api.com',
  'api.priceto.day',
  'api.metalpriceapi.com',
  'www.goldapi.io',
]);

export default {
  async fetch(request, env) {
    const url = new URL(request.url);

    if (url.pathname === '/health') {
      return new Response('ok');
    }
    if (url.pathname !== '/fetch' || request.method !== 'GET') {
      return new Response('Not found', { status: 404 });
    }
    if (!env.RELAY_SECRET || !timingSafeEqual(request.headers.get('X-Relay-Secret') || '', env.RELAY_SECRET)) {
      return new Response('Forbidden', { status: 403 });
    }

    let target;
    try {
      target = new URL(url.searchParams.get('url') || '');
    } catch {
      return new Response('Bad url', { status: 400 });
    }
    if (target.protocol !== 'https:' || !ALLOWED_HOSTS.has(target.hostname)) {
      return new Response('Host not allowed', { status: 403 });
    }

    const headers = new Headers({ Accept: 'application/json', 'User-Agent': 'AyarPriceRelay/1.0' });
    for (const [name, value] of request.headers) {
      if (name.toLowerCase().startsWith('x-fwd-')) headers.set(name.slice(6), value);
    }

    const upstream = await fetch(target.toString(), { headers, cf: { cacheTtl: 5 } });
    return new Response(upstream.body, {
      status: upstream.status,
      headers: { 'Content-Type': upstream.headers.get('Content-Type') || 'application/json', 'Cache-Control': 'no-store' },
    });
  },
};

function timingSafeEqual(a, b) {
  if (a.length !== b.length) return false;
  let diff = 0;
  for (let i = 0; i < a.length; i++) diff |= a.charCodeAt(i) ^ b.charCodeAt(i);
  return diff === 0;
}
