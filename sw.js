const CACHE_VERSION = 'mq-v3';
const PRECACHE_URLS = [
  '/math-quest/user/homeScreen.php',
  '/math-quest/user/story_intro.php',
  '/math-quest/user/chamber.php',
  '/math-quest/user/survival_mode.php',
  '/math-quest/user/pvp_mode.php',
  '/math-quest/user/pvp_battle.php',
  '/math-quest/user/tabs/leaderboard.php',
  '/math-quest/user/tabs/user_progress.php',
  '/math-quest/user/tabs/lessons.php',
  '/math-quest/user/tabs/lesson_view.php',
  '/math-quest/user/tabs/shop.php',
  '/math-quest/user/audio-manager.js',
  '/math-quest/user/userp.css',
  '/math-quest/css/global-ui.css',
  '/math-quest/images/logo.png',
  '/math-quest/user/images/aero.png',
  '/math-quest/user/images/luma.png',
  '/math-quest/user/images/terra.png',
  '/math-quest/user/images/pyra.png',
  '/math-quest/user/images/orin.png',
  '/math-quest/user/images/selene.png',
  '/math-quest/user/images/npc.png',
  '/math-quest/user/images/default-character.png',
  '/math-quest/user/backgrounds/black-theme.png',
  '/math-quest/user/backgrounds/music-theme.png',
  '/math-quest/user/backgrounds/nature-theme.png',
  '/math-quest/user/backgrounds/fire-theme.png',
  '/math-quest/user/backgrounds/water-theme.png',
  '/math-quest/user/backgrounds/space-theme.png'
];

self.addEventListener('install', event => {
  self.skipWaiting();
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE_VERSION);
    for (const url of PRECACHE_URLS) {
      try {
        await cache.add(new Request(url, { cache: 'reload' }));
      } catch (err) {
        // Ignore individual failures to avoid blocking install
      }
    }
  })());
});

self.addEventListener('activate', event => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys.filter(k => k !== CACHE_VERSION).map(k => caches.delete(k)));
    await self.clients.claim();
  })());
});

self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  event.respondWith((async () => {
    const cache = await caches.open(CACHE_VERSION);

    // Admin pages/assets should stay fresh without requiring hard refresh.
    if (url.pathname.startsWith('/math-quest/admin/')) {
      try {
        const fresh = await fetch(req, { cache: 'no-store' });
        if (fresh && fresh.status === 200) {
          cache.put(req, fresh.clone());
        }
        return fresh;
      } catch (err) {
        const fallback = await cache.match(req);
        if (fallback) return fallback;
        throw err;
      }
    }

    // Always prefer fresh HTML for page navigations to avoid stale server-rendered state.
    if (req.mode === 'navigate' || req.destination === 'document') {
      try {
        const fresh = await fetch(req);
        if (fresh && fresh.status === 200) {
          cache.put(req, fresh.clone());
        }
        return fresh;
      } catch (err) {
        const fallback = await cache.match(req);
        if (fallback) return fallback;
        throw err;
      }
    }

    const cached = await cache.match(req);
    if (cached) return cached;

    try {
      const resp = await fetch(req);
      if (resp && resp.status === 200) {
        const dest = req.destination;
        if (dest === 'image' || dest === 'style' || dest === 'script' || dest === 'document') {
          cache.put(req, resp.clone());
        }
      }
      return resp;
    } catch (err) {
      if (cached) return cached;
      throw err;
    }
  })());
});
