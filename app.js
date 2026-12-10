(() => {
const $ = id => document.getElementById(id);
const fmt = n => Number.isInteger(n) ? n.toLocaleString("en-US") : n.toFixed(2);
const money = n => "S/ " + fmt(n);
const byId = id => PRODUCTS.find(p => p.id === id);
const norm = t => t.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
const esc = s => String(s).replace(/[&<>"]/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

const PROMO = "Elige tus productos, desde 1 pieza. Envía tu lista por WhatsApp y confirmamos todo contigo.";
const PRICES = [["Todos los precios", -1, 1e9], ["Hasta S/ 50", -1, 50], ["S/ 50 a S/ 100", 50, 100], ["S/ 100 a S/ 150", 100, 150], ["Más de S/ 150", 150, 1e9]];
const BRAND_COLORS = { JBL: ["#FF5A1F", "#2A0F05"], KZ: ["#3EC6FF", "#04202E"], SoundPeats: ["#A78BFA", "#1A0F33"], Soundcore: ["#22D3EE", "#03222A"], Tribit: ["#F43F5E", "#2A0610"], Tronsmart: ["#F5B5A8", "#2B1512"] };

// Dibujos de producto (se usan cuando no hay foto)
const ART = {
  cable: `<path d="M38 30c-8 0-13 7-13 15s5 14 12 14c3 0 5-2 5-5V35c0-3-2-5-4-5z"/><path d="M82 30c8 0 13 7 13 15s-5 14-12 14c-3 0-5-2-5-5V35c0-3 2-5 4-5z"/><path class="w" d="M38 59c0 18 10 26 22 30M82 59c0 18-10 26-22 30M60 89v20"/><rect x="56" y="78" width="8" height="14" rx="3"/>`,
  tws: `<rect x="30" y="58" width="60" height="42" rx="16"/><path class="w" d="M30 74h60"/><circle cx="60" cy="88" r="2.5"/><path d="M42 26c-7 0-11 6-11 12s4 10 9 10l4 12h5l-1-30c0-3-3-4-6-4z"/><path d="M78 26c7 0 11 6 11 12s-4 10-9 10l-4 12h-5l1-30c0-3 3-4 6-4z"/>`,
  hook: `<path class="w" d="M34 82c-12-8-14-30-2-44 8-10 22-12 30-4"/><path class="w" d="M86 82c12-8 14-30 2-44-8-10-22-12-30-4"/><rect x="26" y="72" width="16" height="26" rx="7"/><rect x="78" y="72" width="16" height="26" rx="7"/>`,
  open: `<path class="w" d="M32 40c0-10 8-16 16-16s14 6 14 14"/><circle cx="34" cy="50" r="10"/><rect x="54" y="34" width="14" height="22" rx="7"/><path class="w" d="M58 66c0-10 8-16 16-16s14 6 14 14"/><circle cx="60" cy="76" r="10"/><rect x="80" y="60" width="14" height="22" rx="7"/>`,
  gamer: `<path d="M40 34c-8 0-13 7-13 15s5 14 12 14c3 0 5-2 5-5V39c0-3-2-5-4-5z"/><path d="M80 34c8 0 13 7 13 15s-5 14-12 14c-3 0-5-2-5-5V39c0-3 2-5 4-5z"/><path class="w" d="M40 63c0 16 9 24 20 27M80 63c0 16-9 24-20 27"/><rect x="52" y="84" width="16" height="12" rx="4"/><path class="w" d="M60 96v14"/><circle cx="64" cy="90" r="1.8" class="led"/>`,
};
function art(p) {
  const [c1, c2] = BRAND_COLORS[p.brand] || ["#8B5CF6", "#160E2B"];
  return `<svg class="art" viewBox="0 0 120 120" role="img" aria-label="${esc(p.name)}" style="--c1:${c1};--c2:${c2}">
    <defs><radialGradient id="g-${p.id}" cx="50%" cy="38%" r="70%"><stop offset="0" stop-color="${c1}" stop-opacity=".45"/><stop offset="1" stop-color="${c2}"/></radialGradient></defs>
    <rect width="120" height="120" fill="url(#g-${p.id})"/><g class="ico">${ART[p.icon] || ART.tws}</g>
    <text x="60" y="114" text-anchor="middle">${esc(p.brand.toUpperCase())}</text></svg>`;
}
const pImgs = p => (Array.isArray(p.imgs) && p.imgs.length ? p.imgs : (p.img ? [p.img] : []));
const photo = p => {
  const imgs = pImgs(p);
  if (!imgs.length) return `<div class="ph" data-zoom="${p.id}" data-idx="0">${art(p)}</div>`;
  if (imgs.length === 1) return `<img class="ph" loading="lazy" data-zoom="${p.id}" data-idx="0" src="${esc(imgs[0])}" alt="${esc(p.name)}">`;
  const slides = imgs.map((src, i) => `<img class="ph ph-slide${i===0?' active':''}" loading="lazy" data-zoom="${p.id}" data-idx="${i}" src="${esc(src)}" alt="${esc(p.name)} ${i+1}">`).join('');
  const dots = imgs.map((_, i) => `<button type="button" class="pdot${i===0?' active':''}" data-pdot="${p.id}" data-idx="${i}" aria-label="Imagen ${i+1}"></button>`).join('');
  return `<div class="carousel" data-carousel="${p.id}" data-idx="0">${slides}<button type="button" class="cnav prev" data-cprev="${p.id}" aria-label="Imagen anterior">&#10094;</button><button type="button" class="cnav next" data-cnext="${p.id}" aria-label="Imagen siguiente">&#10095;</button><div class="cdots">${dots}</div></div>`;
};

const CART_KEY = "vt_cart_v1";
const CATALOG_KEY = "vt_catalog_v3";
function loadCart() {
  try {
    const raw = localStorage.getItem(CART_KEY);
    if (!raw) return {};
    const obj = JSON.parse(raw);
    if (!obj || typeof obj !== "object") return {};
    const clean = {};
    for (const [id, qty] of Object.entries(obj)) {
      const n = parseInt(qty, 10);
      if (n > 0) clean[id] = n;
    }
    return clean;
  } catch { return {}; }
}
function saveCart() {
  try { localStorage.setItem(CART_KEY, JSON.stringify(cart)); } catch {}
}
function loadCatalogCache() {
  try {
    const raw = localStorage.getItem(CATALOG_KEY);
    if (!raw) return null;
    const obj = JSON.parse(raw);
    if (!obj || !Array.isArray(obj.productos)) return null;
    if (!obj.ts || (Date.now() - obj.ts) > 60000) return null; // TTL 60s
    return obj;
  } catch { return null; }
}
function saveCatalogCache(data) {
  try { localStorage.setItem(CATALOG_KEY, JSON.stringify({ productos: data.productos || [], categorias: data.categorias || [], ts: Date.now() })); } catch {}
}
let cart = loadCart();
let cat = "Todo", brand = "Todo", pr = 0, sort = "asc", qry = "";
let BRANDS = ["Todo"];


function addHTML(p, q) {
  if (p.agotado) return `<span class="agotado-badge">Agotado</span>`;
  return q
    ? `<div class="qty"><button type="button" data-dec="${p.id}" aria-label="Quitar uno">−</button><span>${q}</span><button type="button" data-inc="${p.id}" aria-label="Agregar uno">+</button></div>`
    : `<button class="btn" type="button" data-inc="${p.id}">Agregar al pedido</button>`;
}
const priceOf = (p) => (p.oferta != null && p.oferta > 0 ? p.oferta : p.u);
function cardHTML(p) {
  const q = cart[p.id] || 0;
  const hasOffer = p.oferta != null && p.oferta > 0;
  const body = hasOffer
    ? `<div class="price"><span class="big">${money(p.oferta)}</span><span class="old-price">${money(p.u)}</span></div>`
    : `<div class="big">${money(p.u)}</div>`;
  const feats = p.feat ? `<ul class="feat">${p.feat.map(f => `<li>${esc(f)}</li>`).join("")}</ul>` : "";
  const agotadoCls = p.agotado ? ' is-agotado' : '';
  const badge = p.agotado ? `<span class="agotado-tag">Agotado</span>` : '';
  return `<article class="card${agotadoCls}" data-card="${p.id}"><div class="img-wrap">${photo(p)}${badge}</div>
    <div class="body"><small class="brand">${esc(p.brand)} · ${esc(p.cat)}</small><h3>${esc(p.name)}${p.sub ? `<span>${esc(p.sub)}</span>` : ""}</h3>${feats}${body}
    <div class="add">${addHTML(p, q)}</div></div></article>`;
}

function visible() {
  const k = norm(qry.trim()), P = PRICES[pr];
  let r = PRODUCTS.filter(p => (cat === "Todo" || p.cat === cat) && (brand === "Todo" || p.brand === brand)
    && priceOf(p) > P[1] && priceOf(p) <= P[2]
    && (!k || norm(p.name + " " + (p.sub || "") + " " + p.brand + " " + p.cat).includes(k)));
  if (sort === "asc") r = r.slice().sort((a, b) => priceOf(a) - priceOf(b));
  if (sort === "desc") r = r.slice().sort((a, b) => priceOf(b) - priceOf(a));
  return r;
}
function drawGrid() {
  const r = visible();
  $("results").textContent = r.length + " de " + PRODUCTS.length + " productos";
  $("grid").innerHTML = r.length ? r.map(cardHTML).join("")
    : '<p class="empty">No encontramos productos con esos filtros. <button class="x" type="button" data-clear="1">Quitar filtros</button></p>';
}
function drawChips() {
  $("chips").innerHTML = BRANDS.map(b => `<button class="chip" type="button" data-brand="${esc(b)}" aria-pressed="${b === brand}">${esc(b)}</button>`).join("");
  const cats = ["Todo", ...CATS.filter(c => PRODUCTS.some(p => p.cat === c)), ...new Set(PRODUCTS.map(p => p.cat).filter(c => !CATS.includes(c)))];
  $("cats").innerHTML = cats.map(c => `<button class="opt" type="button" data-cat="${esc(c)}" aria-pressed="${c === cat}">${esc(c)}<span>${c === "Todo" ? PRODUCTS.length : PRODUCTS.filter(p => p.cat === c).length}</span></button>`).join("");
  $("prices").innerHTML = PRICES.map((x, i) => `<button class="opt" type="button" data-pr="${i}" aria-pressed="${i === pr}">${x[0]}</button>`).join("");
}
const refresh = () => { drawChips(); drawGrid(); };
function resetF() { cat = "Todo"; brand = "Todo"; pr = 0; qry = ""; $("q").value = ""; }

function change(id, d) {
  const p = byId(id);
  if (!p) return;
  if (d > 0 && p.agotado) return;
  const v = (cart[id] || 0) + d;
  if (v > 0) cart[id] = v; else delete cart[id];
  const el = document.querySelector(`[data-card="${id}"]`);
  if (el) el.outerHTML = cardHTML(p);
  saveCart();
  render();
}
function lineInfo(i) {
  const p = byId(i), q = cart[i];
  const u = priceOf(p); return { p, q, u, sub: u * q };
}
function render() {
  const ids = Object.keys(cart);
  const units = ids.reduce((s, i) => s + cart[i], 0);
  const L = ids.map(lineInfo);
  const total = L.reduce((s, l) => s + l.sub, 0);
  $("count").textContent = units ? units + (units === 1 ? " producto en tu pedido" : " productos en tu pedido") : "Tu pedido está vacío";
  $("barTotal").textContent = money(total);
  $("total").textContent = money(total);
  $("open").disabled = !units;
  $("lines").innerHTML = L.map(({ p, q, u, sub }) => `<div class="row"><div>${esc(p.name)}<small>${money(u) + " c/u = " + money(sub)}</small></div>${addHTML(p, q)}</div>`).join("");
  if (!units) $("sheet").classList.remove("open");
}

// Vista ampliada: la imagen crece desde la tarjeta y vuelve a ella al cerrar
let lbSrc = null, lbT = 0, lbProduct = null, lbIndex = 0;
function fromSrc(box, src) {
  const s = src.getBoundingClientRect(), d = box.getBoundingClientRect();
  if (!s.width || !d.width) return "scale(.85)";
  return `translate(${s.left + s.width / 2 - (d.left + d.width / 2)}px,${s.top + s.height / 2 - (d.top + d.height / 2)}px) scale(${s.width / d.width})`;
}
function renderLb() {
  if (!lbProduct) return;
  const imgs = pImgs(lbProduct);
  const box = $("lbbox");
  if (!imgs.length) box.innerHTML = art(lbProduct);
  else box.innerHTML = `<img src="${esc(imgs[lbIndex] || imgs[0])}" alt="${esc(lbProduct.name)}">`;
  $("lbcap").innerHTML = `<b>${esc(lbProduct.name)}</b><span>${esc(lbProduct.brand)} · ${money(priceOf(lbProduct))}${imgs.length>1 ? ' · '+(lbIndex+1)+'/'+imgs.length : ''}</span>`;
  const dots = $("lbDots");
  if (dots) dots.innerHTML = imgs.length > 1 ? imgs.map((_,i)=>`<button type="button" class="lbdot${i===lbIndex?' active':''}" data-lbdot="${i}" aria-label="Imagen ${i+1}"></button>`).join('') : '';
  const prev = $("lbPrev"), next = $("lbNext");
  if (prev) prev.style.display = imgs.length > 1 ? '' : 'none';
  if (next) next.style.display = imgs.length > 1 ? '' : 'none';
}
function openLb(src, p, idx) {
  const box = $("lbbox"), lb = $("lb");
  clearTimeout(lbT);
  lbProduct = p;
  const imgs = pImgs(p);
  lbIndex = Math.max(0, Math.min((idx||0), Math.max(0, imgs.length-1)));
  renderLb();
  box.style.transition = "none"; box.style.transform = "";
  box.style.transform = fromSrc(box, src);
  box.offsetWidth;                       // aplica la posición inicial
  box.style.transition = "";
  lbSrc = src;
  lb.classList.add("open");
  box.style.transform = "";
}
function lbNav(dir) {
  if (!lbProduct) return;
  const imgs = pImgs(lbProduct);
  if (imgs.length < 2) return;
  lbIndex = (lbIndex + dir + imgs.length) % imgs.length;
  renderLb();
}
function closeLb() {
  const box = $("lbbox"), lb = $("lb");
  if (!lb.classList.contains("open")) return;
  box.style.transform = lbSrc && lbSrc.isConnected ? fromSrc(box, lbSrc) : "scale(.85)";
  lb.classList.remove("open");
  lbProduct = null;
  lbT = setTimeout(() => { box.style.transition = "none"; box.style.transform = ""; }, 450);
}

// Eventos
function setCardImage(id, idx) {
  const card = document.querySelector('[data-card="'+CSS.escape(id)+'"]');
  if (!card) return;
  const slides = Array.from(card.querySelectorAll('.ph-slide'));
  if (!slides.length) return;
  const n = slides.length;
  const next = ((idx % n) + n) % n;
  slides.forEach((el,i)=>el.classList.toggle('active', i===next));
  card.querySelectorAll('[data-pdot]').forEach((el,i)=>el.classList.toggle('active', i===next));
  const car = card.querySelector('[data-carousel]');
  if (car) car.dataset.idx = String(next);
}
document.addEventListener("click", e => {
  const t = e.target.closest("button,[data-zoom],#lb");
  if (!t) return;
  const ds = t.dataset;
  if (ds.inc) return change(ds.inc, 1);
  if (ds.dec) return change(ds.dec, -1);
  if (ds.cprev || ds.cnext) {
    const id = ds.cprev || ds.cnext;
    const card = document.querySelector('[data-card="'+CSS.escape(id)+'"]');
    const car = card ? card.querySelector('[data-carousel]') : null;
    const cur = car ? parseInt(car.dataset.idx||'0',10) : 0;
    return setCardImage(id, cur + (ds.cnext ? 1 : -1));
  }
  if (ds.pdot != null) {
    return setCardImage(ds.pdot, parseInt(ds.idx||'0',10));
  }
  if (ds.lbdot != null) { lbIndex = parseInt(ds.lbdot,10)||0; return renderLb(); }
  if (t.id === 'lbPrev') { e.stopPropagation(); return lbNav(-1); }
  if (t.id === 'lbNext') { e.stopPropagation(); return lbNav(1); }
  if (ds.zoom) {
    return openLb(t, byId(ds.zoom), parseInt(ds.idx||'0',10));
  }
  if (t.id === "lb") { if (e.target.closest('#lbbox img, .lb-nav, .lbdot, #lbDots, #lbcap')) return; return closeLb(); }
  if (ds.brand != null) { resetF(); brand = ds.brand; }
  else if (ds.cat != null) { const c = ds.cat; resetF(); cat = c; }
  else if (ds.pr != null) { pr = +ds.pr; }
  else if (ds.clear) { resetF(); }
  else return;
  refresh();
});
$("q").oninput = e => { const v = e.target.value; resetF(); qry = v; $("q").value = v; refresh(); };
$("sort").onchange = e => { sort = e.target.value; drawGrid(); };
$("ftoggle").onclick = () => $("side").classList.toggle("open");
$("open").onclick = () => $("sheet").classList.add("open");
$("close").onclick = () => $("sheet").classList.remove("open");
$("sheet").onclick = e => { if (e.target === $("sheet")) $("sheet").classList.remove("open"); };
document.addEventListener("keydown", e => {
  if (e.key === "Escape") { $("sheet").classList.remove("open"); closeLb(); }
  if ($("lb").classList.contains("open")) {
    if (e.key === "ArrowLeft") lbNav(-1);
    if (e.key === "ArrowRight") lbNav(1);
  }
});

$("send").onclick = () => {
  const ids = Object.keys(cart);
  if (!ids.length) return;
  const L = ids.map(lineInfo);
  const total = L.reduce((s, l) => s + l.sub, 0);
  const lines = L.map(({ p, q, u, sub }) => "• " + q + " x " + p.name + " (" + money(u) + " c/u) = " + money(sub));
  const name = $("name").value.trim(), dest = $("dest").value.trim();
  const msg = "Hola Valkor Tech, quiero hacer este pedido:\n\n" + lines.join("\n") +
    "\n\nTotal productos: " + money(total) +
    (name ? "\nNombre: " + name : "") + (dest ? "\nEnvío a: " + dest : "") +
    "\n\n¿Me confirman disponibilidad y costo de envío?";
  window.open("https://wa.me/" + WHATSAPP + "?text=" + encodeURIComponent(msg), "_blank", "noopener");
};

// Redes sociales
const ICONS = {
  wa: '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2c0 1.3.9 2.5 1 2.7.1.2 1.8 2.8 4.4 3.9 1.6.7 2.3.8 3.1.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.3-.3-.3-.5-.4z"/></svg>',
  tt: '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16.6 3c.3 2.4 1.7 4 4 4.2v3.1c-1.5 0-2.9-.5-4-1.2v6.2a5.5 5.5 0 1 1-5.5-5.5c.3 0 .6 0 .9.1v3.2a2.4 2.4 0 1 0 1.5 2.2V3h3.1z"/></svg>',
  ig: '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" stroke="none"/></svg>',
  fb: '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14 8V6.5c0-.8.2-1.3 1.4-1.3H17V2.2c-.3 0-1.3-.2-2.5-.2-2.5 0-4.2 1.5-4.2 4.3V8H7.5v3.3h2.8V22H14V11.3h2.8l.4-3.3H14z"/></svg>',
};
function drawSoc() {
  const html = `<a class="wa" href="https://wa.me/${WHATSAPP}" target="_blank" rel="noopener">${ICONS.wa}WhatsApp</a>` +
    SOCIALS.filter(s => s.url).map(s => `<a class="sn" href="${esc(s.url)}" target="_blank" rel="noopener">${ICONS[s.red] || ""}${esc(s.texto)}</a>`).join("");
  $("soc1").innerHTML = html; $("soc2").innerHTML = html;
}

$("promoTxt").textContent = PROMO;
$("yr").textContent = new Date().getFullYear();
drawSoc();

let _catalogSig = "";
function applyCatalog(data) {
  const prodData = Array.isArray(data) ? data : (data.productos || []);
  const catData = Array.isArray(data) ? [] : (data.categorias || []);
  const nextProducts = prodData.map((p) => ({
    id: p.id,
    name: p.name,
    brand: p.brand,
    cat: p.cat,
    u: p.u,
    oferta: p.oferta !== null && p.oferta !== undefined ? Number(p.oferta) : null,
    img: p.img,
    imgs: Array.isArray(p.imgs) && p.imgs.length ? p.imgs : (p.img ? [p.img] : []),
    icon: p.icon,
    feat: p.feat,
    sub: p.sub,
    agotado: !!p.agotado,
  }));
  const nextCats = (Array.isArray(catData) && catData.length) ? catData.map((c) => c.nombre) : CATS;
  const sig = JSON.stringify([nextProducts, nextCats]);
  if (sig === _catalogSig) return; // sin cambios: no re-renderizar
  _catalogSig = sig;
  PRODUCTS = nextProducts;
  CATS = nextCats;
  BRANDS = ["Todo", ...new Set(PRODUCTS.map((p) => p.brand))];
  let cartChanged = false;
  for (const id of Object.keys(cart)) {
    const p = byId(id);
    if (!p || p.agotado) { delete cart[id]; cartChanged = true; }
  }
  if (cartChanged) saveCart();
  refresh();
  render();
}

let _loadingCatalog = false;
async function loadData(forceFresh = false) {
  if (_loadingCatalog) return;
  _loadingCatalog = true;
  const grid = $("grid");
  const cached = forceFresh ? null : loadCatalogCache();
  if (cached) {
    applyCatalog(cached);
  } else if (grid && !PRODUCTS.length) {
    grid.innerHTML = '<p class="empty">Cargando productos...</p>';
  }
  try {
    const res = await fetch("api/catalogo.php?t=" + Date.now(), { cache: "no-store" });
    const raw = (await res.text()).replace(/^\uFEFF/, "");
    let data;
    try { data = JSON.parse(raw); } catch (_) { data = null; }
    if (!res.ok || data === null) {
      const detail = data && data.error ? data.error : raw.slice(0, 300);
      throw new Error("No se pudo cargar el catálogo (HTTP " + res.status + ")" + (detail ? ": " + detail : ""));
    }
    saveCatalogCache(Array.isArray(data) ? { productos: data, categorias: [] } : data);
    applyCatalog(data);
  } catch (err) {
    if (!cached && !PRODUCTS.length && grid) {
      grid.innerHTML = '<p class="empty">Error al cargar productos: ' + esc(err.message) + '</p>';
    }
    console.error(err);
  } finally {
    _loadingCatalog = false;
  }
}

document.addEventListener("visibilitychange", () => { if (!document.hidden) loadData(true); });
window.addEventListener("focus", () => loadData(true));

function enableDragScroll(el) {
  if (!el) return;
  let isDown = false, startX = 0, startY = 0, scrollLeft = 0, scrollTop = 0, moved = false;
  el.style.cursor = 'grab';
  el.addEventListener('mousedown', (e) => {
    if (e.button !== 0) return;
    isDown = true; moved = false;
    startX = e.pageX - el.offsetLeft;
    startY = e.pageY - el.offsetTop;
    scrollLeft = el.scrollLeft;
    scrollTop = el.scrollTop;
    el.style.cursor = 'grabbing';
  });
  window.addEventListener('mouseup', () => {
    if (!isDown) return;
    isDown = false;
    el.style.cursor = 'grab';
  });
  el.addEventListener('mouseleave', () => { if (isDown) { isDown = false; el.style.cursor = 'grab'; } });
  el.addEventListener('mousemove', (e) => {
    if (!isDown) return;
    const x = e.pageX - el.offsetLeft;
    const y = e.pageY - el.offsetTop;
    const walkX = x - startX;
    const walkY = y - startY;
    if (Math.abs(walkX) > 5 || Math.abs(walkY) > 5) moved = true;
    if (moved) { e.preventDefault(); el.scrollLeft = scrollLeft - walkX; el.scrollTop = scrollTop - walkY; }
  });
  el.addEventListener('click', (e) => {
    if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; }
  }, true);
}
enableDragScroll(document.getElementById('cats'));
enableDragScroll(document.getElementById('chips'));


// Swipe en lightbox
(function(){
  const lb = $("lb");
  let x0=null,y0=null;
  lb.addEventListener('touchstart', function(e){ const t=e.changedTouches[0]; x0=t.clientX; y0=t.clientY; }, {passive:true});
  lb.addEventListener('touchend', function(e){
    if(x0==null) return; const t=e.changedTouches[0]; const dx=t.clientX-x0; const dy=t.clientY-y0; x0=y0=null;
    if(Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) { if(dx<0) lbNav(1); else lbNav(-1); }
  }, {passive:true});
})();

loadData();
})();
