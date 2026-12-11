/* PinoMed service worker (offline mode for the PUBLIC parts of the site).
 *
 * Privacy rule: nothing personal is ever stored. What it keeps on the device:
 *   - static files (the plugin's styles/scripts, logo, icons)
 *   - the GUEST copy of the public pages (home, trolleys, guides, privacy, about, contact, settings). They are fetched
 *     WITHOUT cookies, so they are exactly what a visitor who is not logged in sees, never a logged-in page
 *   - the public trolley data (the same data anyone can read without logging in) and public photos
 * Pages and data that need an account (checklists, exams, profile, chats, results) are never stored; offline they show a notice.
 * The CFG line below is filled in by PHP (class-pwa.php). */
const CFG = /*__CONFIG__*/{};
const STATIC = 'pm-static-' + CFG.version;
const IMAGES = 'pm-images';
const PUBLIC = 'pm-public';
const META = 'pm-meta';
const META_URL = CFG.origin + '/__pm_meta';
const MAX_IMAGES = 150;
const WARM_EVERY = 6 * 3600 * 1000;   // refresh the saved public data at most every 6 hours (when online)
const API_WAIT = 4000;                // slow network: show the saved copy after 4 s while the fresh one loads in the background

function norm(p) { return p.replace(/\/+$/, '') || '/'; }
const PAGEMAP = {};
(CFG.pages || []).forEach(function (u) { try { PAGEMAP[norm(new URL(u).pathname)] = u; } catch (e) { /* ignore a malformed address */ } });

self.addEventListener('install', function (e) {
	e.waitUntil(caches.open(STATIC).then(function (c) {
		return Promise.all([CFG.offline, CFG.icon].map(function (u) { return c.add(u).catch(function () { /* the worker still works without it */ }); }));
	}).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (e) {
	e.waitUntil(caches.keys().then(function (keys) {
		return Promise.all(keys.filter(function (k) { return k.indexOf('pm-static-') === 0 && k !== STATIC; }).map(function (k) { return caches.delete(k); }));
	}).then(function () { return self.clients.claim(); }));
});

function trim(cache, max) {
	return cache.keys().then(function (ks) { if (ks.length > max) { return cache.delete(ks[0]); } });
}

/* ---------- serving ---------- */
function isTrolleyApi(u) { return u.pathname.indexOf(CFG.trolleysPath) === 0; }

// public trolley data: network first; if the network is down, slow or failing, the saved copy
function handleApi(r) {
	return caches.open(PUBLIC).then(function (cache) {
		return cache.match(r.url).then(function (hit) {
			var net = fetch(r).then(function (res) {
				if (res.ok) { cache.put(r.url, res.clone()); return res; }
				return hit || res;
			});
			if (!hit) { return net; }
			return Promise.race([net.catch(function () { return hit; }), new Promise(function (ok) { setTimeout(function () { ok(hit); }, API_WAIT); })]);
		});
	});
}

// pages: always from the network when there is one. Offline: the saved guest copy of a PUBLIC page, otherwise the offline notice.
function offlinePage(r) {
	var page = PAGEMAP[norm(new URL(r.url).pathname)];
	if (!page) { return caches.match(CFG.offline); }
	return caches.open(PUBLIC).then(function (c) { return c.match(page); }).then(function (hit) {
		if (!hit) { return caches.match(CFG.offline); }
		return hit.text().then(function (html) {
			// tell the page it is an offline copy (it shows a banner)
			var flagged = html.replace(/<head[^>]*>/i, function (m) { return m + '<script>window.__PM_OFFLINE__=1</script>'; });
			return new Response(flagged, { status: 200, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
		});
	});
}

self.addEventListener('fetch', function (e) {
	var r = e.request;
	if (r.method !== 'GET') { return; }
	var u = new URL(r.url);
	if (u.origin !== self.location.origin) { return; }
	var p = u.pathname;

	if (isTrolleyApi(u)) { e.respondWith(handleApi(r)); return; }
	// never touch: admin, login, every other REST route, cron
	if (/\/(wp-admin|wp-login\.php|wp-json|wp-cron\.php|xmlrpc\.php)(\/|$)/.test(p) || u.searchParams.has('rest_route')) { return; }

	if (r.mode === 'navigate') {
		e.respondWith(fetch(r).catch(function () { return offlinePage(r); }));
		return;
	}
	// the plugin's own files (their URLs carry ?ver=, so a new version is a new entry): cache first
	if (p.indexOf(CFG.assets) === 0) {
		e.respondWith(caches.open(STATIC).then(function (c) {
			return c.match(r).then(function (hit) {
				return hit || fetch(r).then(function (res) { if (res.ok) { c.put(r, res.clone()); } return res; });
			});
		}));
		return;
	}
	// public images in the media library (trolley photos): show the saved copy, refresh it in the background
	if (p.indexOf(CFG.uploads) === 0 && /\.(png|jpe?g|webp|gif|svg|avif)$/i.test(p)) {
		e.respondWith(caches.open(IMAGES).then(function (c) {
			return c.match(r).then(function (hit) {
				var net = fetch(r).then(function (res) { if (res.ok) { c.put(r, res.clone()); trim(c, MAX_IMAGES); } return res; }).catch(function () { return hit; });
				return hit || net;
			});
		}));
		return;
	}
	// other scripts/styles/fonts that the public pages use: the saved copy if we have one (saved by the step below), else the network
	if (r.destination === 'script' || r.destination === 'style' || r.destination === 'font') {
		e.respondWith(caches.open(STATIC).then(function (c) { return c.match(r); }).then(function (hit) { return hit || fetch(r); }));
	}
});

/* ---------- saving the public data for offline use ---------- */
function getMeta() {
	return caches.open(META).then(function (c) { return c.match(META_URL); }).then(function (r) { return r ? r.json() : null; }).catch(function () { return null; });
}
function putMeta(o) {
	return caches.open(META).then(function (c) { return c.put(META_URL, new Response(JSON.stringify(o), { headers: { 'Content-Type': 'application/json' } })); });
}
function pool(items, n, fn) {
	var i = 0;
	return Promise.all(Array.apply(null, Array(Math.min(n, items.length))).map(function () {
		return (function next() {
			if (i >= items.length) { return Promise.resolve(); }
			var it = items[i++];
			return fn(it).then(next, next);
		})();
	}));
}
function withLang(url, lang) { var u = new URL(url); u.searchParams.set('lang', lang); return u.href; }
function assetUrls(html) {
	var out = {}, re = /<(?:script|link)\b[^>]*?(?:src|href)=["']([^"']+)["'][^>]*>/gi, m;
	while ((m = re.exec(html))) {
		try {
			var u = new URL(m[1].replace(/&#0?38;|&amp;/g, '&'), CFG.origin + '/');
			if (u.origin === CFG.origin && /\.(js|css)$/i.test(u.pathname)) { out[u.href] = 1; }
		} catch (e) { /* ignore */ }
	}
	return Object.keys(out);
}
function collectImages(v, set) {
	if (typeof v === 'string') {
		if (/\/wp-content\/uploads\/.+\.(png|jpe?g|webp|gif|avif)(\?.*)?$/i.test(v) && v.indexOf(CFG.origin) === 0) { set[v] = 1; }
		else if (/^\/wp-content\/uploads\/.+\.(png|jpe?g|webp|gif|avif)$/i.test(v)) { set[CFG.origin + v] = 1; }
	} else if (v && typeof v === 'object') { Object.keys(v).forEach(function (k) { collectImages(v[k], set); }); }
}
function getOk(url, opts) {
	return fetch(url, opts).then(function (res) { if (!res.ok) { throw new Error('http ' + res.status); } return res; });
}

function doWarm(force) {
	return getMeta().then(function (meta) {
		if (!force && meta && meta.version === CFG.version && Date.now() - meta.at < WARM_EVERY) { return meta; }
		var bad = 0, saved = 0, keep = {}, assets = {}, images = {}, errs = [];
		function note(u, err) { bad++; if (errs.length < 6) { errs.push(String(u).replace(CFG.origin, '') + ': ' + ((err && err.message) || err || 'failed')); } }
		return Promise.all([caches.open(PUBLIC), caches.open(STATIC), caches.open(IMAGES)]).then(function (cs) {
			var pub = cs[0], stat = cs[1], img = cs[2];
			// 1. the guest copy of each public page, fetched WITHOUT cookies
			return pool(CFG.pages, 3, function (u) {
				return getOk(u, { credentials: 'omit', cache: 'reload' }).then(function (res) {
					var ct = res.headers.get('Content-Type') || '';
					if (ct.indexOf('text/html') < 0) { throw new Error('not a page (' + (ct || 'no type') + ')'); }
					return res.text().then(function (html) {
						assetUrls(html).forEach(function (a) { assets[a] = 1; });
						// a clean copy: a response that was redirected cannot be used to answer a page navigation
						return pub.put(u, new Response(html, { status: 200, headers: { 'Content-Type': ct } }));
					});
				}).then(function () { keep[u] = 1; saved++; }, function (err) { note(u, err); });
			}).then(function () {
				// 2. the scripts and styles those pages use
				return pool(Object.keys(assets), 4, function (a) {
					return getOk(a, { credentials: 'omit' }).then(function (res) { return stat.put(a, res); }).then(null, function (err) { note(a, err); });
				});
			}).then(function () {
				// 3. public trolley data in each language
				return CFG.langs.reduce(function (chain, lang) {
					return chain.then(function () {
						var lu = withLang(CFG.trolleys, lang);
						return getOk(lu, { credentials: 'omit' }).then(function (res) {
							return res.clone().json().then(function (list) {
								collectImages(list, images); keep[lu] = 1; saved++;
								var ids = (Array.isArray(list) ? list : []).map(function (x) { return x && x.id; }).filter(Boolean);
								return pub.put(lu, res).then(function () {
									return pool(ids, 4, function (id) {
										var du = withLang(CFG.trolleys + '/' + id, lang);
										return getOk(du, { credentials: 'omit' }).then(function (r2) {
											return r2.clone().json().then(function (d) { collectImages(d, images); keep[du] = 1; saved++; return pub.put(du, r2); });
										}).then(null, function (err) { note(du, err); });
									});
								});
							});
						}).then(null, function (err) { note(lu, err); });
					});
				}, Promise.resolve());
			}).then(function () {
				// 4. their photos
				return pool(Object.keys(images).slice(0, MAX_IMAGES), 4, function (u) {
					return getOk(u, { credentials: 'omit' }).then(function (res) { return img.put(u, res); }).then(null, function (err) { note(u, err); });
				});
			}).then(function () {
				// 5. after a complete run, forget saved copies of things that no longer exist
				if (bad) { return null; }
				return pub.keys().then(function (ks) { return Promise.all(ks.filter(function (k) { return !keep[k.url]; }).map(function (k) { return pub.delete(k); })); });
			}).then(function () {
				var m = { at: Date.now(), version: CFG.version, saved: saved, failed: bad, errors: errs };
				return putMeta(m).then(function () { return m; });
			});
		});
	});
}

var warming = null;
function warm(force) {
	if (!warming) { warming = doWarm(force).then(function (m) { warming = null; return m; }, function (err) { warming = null; throw err; }); }
	return warming;
}

self.addEventListener('message', function (e) {
	var d = e.data || {}, port = e.ports && e.ports[0];
	if (d.type === 'warm') {
		e.waitUntil(warm(!!d.force).then(function (m) { if (port) { port.postMessage({ ok: true, meta: m, version: CFG.version }); } }, function (err) { if (port) { port.postMessage({ ok: false, reason: 'error', error: String((err && err.message) || err || 'error').slice(0, 120), version: CFG.version }); } }));
	} else if (d.type === 'status') {
		e.waitUntil(getMeta().then(function (m) { if (port) { port.postMessage({ ok: true, meta: m, version: CFG.version }); } }));
	}
});
