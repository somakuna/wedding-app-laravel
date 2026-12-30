// Slikarski prikaz cvijeća: 3D plohe latica -> svjetlo i sjene -> slojeviti SVG obrisi.

export const rad = (d) => (d * Math.PI) / 180;
export const lerp = (a, b, t) => a + (b - a) * t;
export const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
export const smooth = (a, b, x) => { const t = clamp((x - a) / (b - a)); return t * t * (3 - 2 * t); };

export function rng(seed) {
    let s = seed >>> 0;
    const next = () => {
        s = (s + 0x6d2b79f5) | 0;
        let t = Math.imul(s ^ (s >>> 15), 1 | s);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
    next.range = (a, b) => a + (b - a) * next();
    return next;
}

const hash = (x, y) => { const n = Math.sin(x * 127.1 + y * 311.7) * 43758.5453; return n - Math.floor(n); };
/** Glatki šum u rasponu -1..1. */
export function noise(x, y) {
    const xi = Math.floor(x), yi = Math.floor(y), a = x - xi, b = y - yi;
    const u = a * a * (3 - 2 * a), v = b * b * (3 - 2 * b);
    return 2 * lerp(lerp(hash(xi, yi), hash(xi + 1, yi), u), lerp(hash(xi, yi + 1), hash(xi + 1, yi + 1), u), v) - 1;
}

/** Položaj cvijeta: nagib prema gledatelju, zakret oko osi, nagib u ravnini slike. */
export function place({ x = 0, y = 0, z = 0, scale = 1, spin = 0, tilt = 0, roll = 0 }) {
    const [cs, ss, ct, st, cr, sr] = [spin, tilt, roll].flatMap((d) => [Math.cos(rad(d)), Math.sin(rad(d))]);
    return ([px, py, pz]) => {
        const x1 = px * cs + pz * ss, z1 = -px * ss + pz * cs;
        const y2 = py * ct - z1 * st, z2 = py * st + z1 * ct;
        return [x + scale * (x1 * cr - y2 * sr), y + scale * (x1 * sr + y2 * cr), z + scale * z2];
    };
}

export class Scene {
    constructor(width, height, res = 3) {
        Object.assign(this, { width, height, res, W: Math.round(width * res), H: Math.round(height * res), surfaces: [] });
    }

    /** fn(u, v) -> [x, y, z] u koordinatama slike (y prema dolje raste tek pri crtanju). */
    add(ramp, fn, { nu = 28, nv = 28, tex = () => 0, levels = 11 } = {}) {
        this.surfaces.push({ ramp, fn, nu, nv, tex, levels });
    }

    rasterize() {
        const { W, H, res } = this, n = W * H;
        this.id = new Int16Array(n).fill(-1);
        this.z = new Float32Array(n).fill(-1e9);
        this.nrm = new Float32Array(n * 3);
        this.tx = new Float32Array(n);
        this.surfaces.forEach((s, id) => {
            const { nu, nv } = s, w = nu + 1, count = w * (nv + 1);
            const P = new Float32Array(count * 3), N = new Float32Array(count * 3), T = new Float32Array(count);
            for (let j = 0; j <= nv; j++) for (let i = 0; i <= nu; i++) {
                const u = (i / nu) * 2 - 1, v = j / nv, k = j * w + i, p = s.fn(u, v);
                P[k * 3] = p[0] * res; P[k * 3 + 1] = (this.height - p[1]) * res; P[k * 3 + 2] = p[2] * res;
                T[k] = s.tex(u, v);
            }
            const at = (i, j, c) => P[(clamp(j, 0, nv) * w + clamp(i, 0, nu)) * 3 + c];
            for (let j = 0; j <= nv; j++) for (let i = 0; i <= nu; i++) {
                const a = [0, 1, 2].map((c) => at(i + 1, j, c) - at(i - 1, j, c));
                const b = [0, 1, 2].map((c) => at(i, j + 1, c) - at(i, j - 1, c));
                let nx = a[1] * b[2] - a[2] * b[1], ny = a[2] * b[0] - a[0] * b[2], nz = a[0] * b[1] - a[1] * b[0];
                const l = Math.hypot(nx, ny, nz) || 1, k = (j * w + i) * 3;
                N[k] = nx / l; N[k + 1] = ny / l; N[k + 2] = nz / l;
            }
            for (let j = 0; j < nv; j++) for (let i = 0; i < nu; i++) {
                const a = j * w + i;
                this.triangle(id, P, N, T, a, a + 1, a + w);
                this.triangle(id, P, N, T, a + 1, a + w + 1, a + w);
            }
        });
    }

    triangle(id, P, N, T, a, b, c) {
        const { W, H } = this, A = a * 3, B = b * 3, C = c * 3;
        const x0 = P[A], y0 = P[A + 1], x1 = P[B], y1 = P[B + 1], x2 = P[C], y2 = P[C + 1];
        const area = (x1 - x0) * (y2 - y0) - (x2 - x0) * (y1 - y0);
        if (Math.abs(area) < 1e-6) return;
        const xa = Math.max(0, Math.floor(Math.min(x0, x1, x2))), xb = Math.min(W - 1, Math.ceil(Math.max(x0, x1, x2)));
        const ya = Math.max(0, Math.floor(Math.min(y0, y1, y2))), yb = Math.min(H - 1, Math.ceil(Math.max(y0, y1, y2)));
        for (let y = ya; y <= yb; y++) for (let x = xa; x <= xb; x++) {
            const w1 = ((x - x0) * (y2 - y0) - (x2 - x0) * (y - y0)) / area, w2 = ((x1 - x0) * (y - y0) - (x - x0) * (y1 - y0)) / area, w0 = 1 - w1 - w2;
            if (w0 < -1e-4 || w1 < -1e-4 || w2 < -1e-4) continue;
            const z = w0 * P[A + 2] + w1 * P[B + 2] + w2 * P[C + 2], k = y * W + x;
            if (z <= this.z[k]) continue;
            this.z[k] = z; this.id[k] = id;
            for (let q = 0; q < 3; q++) this.nrm[k * 3 + q] = w0 * N[A + q] + w1 * N[B + q] + w2 * N[C + q];
            this.tx[k] = w0 * T[a] + w1 * T[b] + w2 * T[c];
        }
    }

    shade() {
        const { W, H, res, z: Z } = this, tone = new Float32Array(W * H);
        const len = Math.hypot(-0.5, -0.72, 0.62), L = [-0.5 / len, -0.72 / len, 0.62 / len];
        const dirs = Array.from({ length: 12 }, (_, i) => [Math.cos(i * 2.399), Math.sin(i * 2.399)]);
        const radii = [2, 5, 10, 18].map((r) => r * res);
        for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
            const k = y * W + x;
            if (this.id[k] < 0) continue;
            let nx = this.nrm[k * 3], ny = this.nrm[k * 3 + 1], nz = this.nrm[k * 3 + 2];
            const l = (Math.hypot(nx, ny, nz) || 1) * (nz < 0 ? -1 : 1);
            nx /= l; ny /= l; nz /= l;
            let occ = 0;
            for (const r of radii) for (const [dx, dy] of dirs) {
                const px = Math.round(x + dx * r), py = Math.round(y + dy * r);
                if (px < 0 || py < 0 || px >= W || py >= H) continue;
                const d = Z[py * W + px] - Z[k] - r * 0.12;
                if (d > 0) occ += clamp(d / r) * clamp(3.2 - d / (22 * res));
            }
            occ = clamp(occ / (dirs.length * radii.length) * 1.75);
            let blocked = 0;
            for (let s = 2; s < 26; s++) {
                const t = s * 0.9 * res, px = Math.round(x + L[0] * t), py = Math.round(y + L[1] * t);
                if (px < 0 || py < 0 || px >= W || py >= H) break;
                const d = Z[py * W + px] - Z[k] - L[2] * t;
                if (d > 0.8 * res && d < 40 * res) blocked = Math.max(blocked, clamp(d / (7 * res)) * (1 - s / 30));
            }
            const dot = nx * L[0] + ny * L[1] + nz * L[2];
            const light = clamp((dot + 0.35) / 1.35) * (1 - 0.62 * blocked);
            const through = 0.16 * clamp(-dot + 0.25);
            tone[k] = (0.2 + 0.72 * light + through) * (1 - 0.82 * occ) + this.tx[k];
        }
        this.tone = tone;
    }

    toSvg(ramps, extra = '') {
        const { W, H, res } = this, boxes = this.surfaces.map(() => [1e9, 1e9, -1, -1, 0, 0]);
        for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) {
            const k = y * W + x, i = this.id[k];
            if (i < 0) continue;
            const b = boxes[i];
            b[0] = Math.min(b[0], x); b[1] = Math.min(b[1], y); b[2] = Math.max(b[2], x); b[3] = Math.max(b[3], y); b[4]++; b[5] += this.z[k];
        }
        const order = boxes.map((b, i) => [b[5] / b[4], i]).filter(([, i]) => boxes[i][4] > 5 * res * res).sort((a, b) => a[0] - b[0]);
        let clips = '', body = '', under = { main: '', accent: '' };
        for (const [, i] of order) {
            const s = this.surfaces[i], [bx, by, ex, ey] = boxes[i], pad = 6, w = ex - bx + 1 + 2 * pad, h = ey - by + 1 + 2 * pad;
            const mask = new Float32Array(w * h), F = new Float32Array(w * h);
            for (let y = by; y <= ey; y++) for (let x = bx; x <= ex; x++) {
                const k = y * W + x;
                if (this.id[k] !== i) continue;
                const q = (y - by + pad) * w + x - bx + pad;
                mask[q] = 1; F[q] = this.tone[k];
            }
            spread(F, Float32Array.from(mask), w, h, 5);
            const soft = blur(mask, w, h, 0.9), tone = blur(F, w, h, 1.5);
            const near = blur(mask, w, h, 2.2).map((m) => (m > 0.02 ? 1 : 0));
            const outline = contours(soft, w, h, 0.5, 14, 0.2 * res), off = [bx - pad, by - pad];
            if (!outline) continue;
            const ramp = ramps[s.ramp] ?? ramps.main, steps = s.levels, d = pathOf(outline, off);
            const base = colorAt(ramp, 0.5 / steps);
            let layers = '';
            for (let n = 1; n < steps; n++) {
                const g = tone.map((t, q) => (near[q] ? t : -1));
                const c = contours(g, w, h, n / steps, 9 * res * res, 0.45 * res);
                if (c) layers += `<path fill="${colorAt(ramp, (n + 0.5) / steps)}" d="${pathOf(c, off)}"/>`;
            }
            clips += `<clipPath id="c${i}"><path d="${d}"/></clipPath>`;
            body += `<g clip-path="url(#c${i})"><path fill="${base}" d="M${bx - 2} ${by - 2}H${ex + 3}V${ey + 3}H${bx - 2}z"/>${layers}</g>`;
        }
        for (const ramp of Object.keys(under)) {
            const all = new Float32Array(W * H);
            for (let k = 0; k < all.length; k++) all[k] = this.surfaces[this.id[k]]?.ramp === ramp ? 1 : 0;
            under[ramp] = pathOf(contours(blur(all, W, H, 0.7), W, H, 0.5, 14, 0.4 * res, 160 * res * res), [0, 0]);
        }
        return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${this.width} ${this.height}" width="${this.width}" height="${this.height}"><defs>${clips}</defs>${extra}<g transform="scale(${+(1 / res).toFixed(5)})">${Object.entries(under).filter(([, d]) => d).map(([r, d]) => `<path fill="${colorAt(ramps[r], 0.14)}" d="${d}"/>`).join('')}<g fill-rule="evenodd">${body}</g></g></svg>`;
    }
}

function spread(F, M, w, h, times) {
    for (let t = 0; t < times; t++) {
        const next = [];
        for (let y = 1; y < h - 1; y++) for (let x = 1; x < w - 1; x++) {
            const k = y * w + x;
            if (M[k]) continue;
            let s = 0, c = 0;
            for (const o of [-1, 1, -w, w, -w - 1, -w + 1, w - 1, w + 1]) if (M[k + o]) { s += F[k + o]; c++; }
            if (c) next.push([k, s / c]);
        }
        for (const [k, v] of next) { F[k] = v; M[k] = 1; }
    }
}

function blur(src, w, h, sigma) {
    const r = Math.ceil(sigma * 2.5), kernel = [];
    let sum = 0;
    for (let i = -r; i <= r; i++) { const g = Math.exp(-(i * i) / (2 * sigma * sigma)); kernel.push(g); sum += g; }
    const pass = (a, dx, dy) => {
        const out = new Float32Array(w * h);
        for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) {
            let s = 0;
            for (let i = -r; i <= r; i++) s += a[clamp(y + i * dy, 0, h - 1) * w + clamp(x + i * dx, 0, w - 1)] * kernel[i + r];
            out[y * w + x] = s / sum;
        }
        return out;
    };
    return pass(pass(src, 1, 0), 0, 1);
}

/** Marching squares: zatvorene, pojednostavljene konture područja F >= level; rupe manje od `fill` se popunjavaju. */
function contours(F, w, h, level, minArea, tolerance, fill = 0) {
    const f = (x, y) => (x < 0 || y < 0 || x >= w || y >= h ? -1 : F[y * w + x]) - level;
    const next = new Map(), key = (x, y, d) => ((y + 1) * (w + 2) + x + 1) * 2 + d;
    const pt = new Map();
    const cross = (x0, y0, x1, y1, d) => {
        const a = f(x0, y0), b = f(x1, y1), t = clamp(a / (a - b), 0.02, 0.98), k = key(x0, y0, d);
        pt.set(k, [x0 + (x1 - x0) * t, y0 + (y1 - y0) * t]);
        return k;
    };
    for (let y = -1; y < h; y++) for (let x = -1; x < w; x++) {
        const code = (f(x, y) >= 0 ? 1 : 0) | (f(x + 1, y) >= 0 ? 2 : 0) | (f(x + 1, y + 1) >= 0 ? 4 : 0) | (f(x, y + 1) >= 0 ? 8 : 0);
        if (code === 0 || code === 15) continue;
        const T = () => cross(x, y, x + 1, y, 0), B = () => cross(x, y + 1, x + 1, y + 1, 0), l = () => cross(x, y, x, y + 1, 1), R = () => cross(x + 1, y, x + 1, y + 1, 1);
        const link = (a, b) => next.set(a, b);
        switch (code) {
            case 1: link(l(), T()); break; case 2: link(T(), R()); break; case 3: link(l(), R()); break;
            case 4: link(R(), B()); break; case 5: link(l(), T()); link(R(), B()); break; case 6: link(T(), B()); break;
            case 7: link(l(), B()); break; case 8: link(B(), l()); break; case 9: link(B(), T()); break;
            case 10: link(T(), R()); link(B(), l()); break; case 11: link(B(), R()); break; case 12: link(R(), l()); break;
            case 13: link(R(), T()); break; case 14: link(T(), l()); break;
        }
    }
    const loops = [];
    while (next.size) {
        const start = next.keys().next().value, loop = [];
        let k = start;
        while (next.has(k)) { loop.push(pt.get(k)); const n = next.get(k); next.delete(k); k = n; }
        let area = 0;
        loop.forEach((p, i) => { const q = loop[(i + 1) % loop.length]; area += p[0] * q[1] - q[0] * p[1]; });
        if (loop.length > 5 && Math.abs(area / 2) >= minArea && !(area < 0 && -area / 2 < fill)) loops.push(simplify(loop, tolerance));
    }
    return loops.length ? loops : null;
}

function simplify(loop, tol) {
    const mid = loop.length >> 1;
    return [...dp(loop.slice(0, mid + 1), tol).slice(0, -1), ...dp([...loop.slice(mid), loop[0]], tol).slice(0, -1)];
}

function dp(p, tol) {
    if (p.length < 3) return p;
    const [a, b] = [p[0], p[p.length - 1]], dx = b[0] - a[0], dy = b[1] - a[1], l = Math.hypot(dx, dy);
    let best = 0, at = 0;
    for (let i = 1; i < p.length - 1; i++) {
        const d = l < 1e-6 ? Math.hypot(p[i][0] - a[0], p[i][1] - a[1]) : Math.abs((p[i][0] - a[0]) * dy - (p[i][1] - a[1]) * dx) / l;
        if (d > best) { best = d; at = i; }
    }
    return best <= tol ? [a, b] : [...dp(p.slice(0, at + 1), tol).slice(0, -1), ...dp(p.slice(at), tol)];
}

/** Točke postaju kontrole kvadratnih krivulja; koordinate su relativne i cjelobrojne. */
function pathOf(loops, [ox, oy]) {
    if (!loops) return '';
    let out = '';
    for (const loop of loops) {
        if (loop.length < 3) continue;
        const n = loop.length, m = (i) => [0, 1].map((c) => Math.round((loop[i % n][c] + loop[(i + 1) % n][c]) / 2 + (c ? oy : ox)));
        let cur = m(n - 1);
        out += `M${cur[0]} ${cur[1]}q`;
        const nums = [];
        for (let i = 0; i < n; i++) {
            const e = m(i), c = [Math.round(loop[i][0] + ox), Math.round(loop[i][1] + oy)];
            nums.push(c[0] - cur[0], c[1] - cur[1], e[0] - cur[0], e[1] - cur[1]);
            cur = e;
        }
        out += nums.map((v, i) => (i && v >= 0 ? ' ' : '') + v).join('') + 'z';
    }
    return out;
}

const toLab = (hex) => {
    const [r, g, b] = [1, 3, 5].map((i) => { const c = parseInt(hex.slice(i, i + 2), 16) / 255; return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; });
    const l = Math.cbrt(0.4122214708 * r + 0.5363325363 * g + 0.0514459929 * b), m = Math.cbrt(0.2119034982 * r + 0.6806995451 * g + 0.1073969566 * b), s = Math.cbrt(0.0883024619 * r + 0.2817188376 * g + 0.6299787005 * b);
    return [0.2104542553 * l + 0.793617785 * m - 0.0040720468 * s, 1.9779984951 * l - 2.428592205 * m + 0.4505937099 * s, 0.0259040371 * l + 0.7827717662 * m - 0.808675766 * s];
};
const toHex = ([L, a, b]) => {
    const l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3, m = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3, s = (L - 0.0894841775 * a - 1.291485548 * b) ** 3;
    return '#' + [4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s, -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s, -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s]
        .map((c) => Math.round(255 * clamp(c <= 0.0031308 ? 12.92 * c : 1.055 * c ** (1 / 2.4) - 0.055)).toString(16).padStart(2, '0')).join('');
};
/** Boja na ljestvici od sjene prema svjetlu. */
export function colorAt(stops, t) {
    const x = clamp(t) * (stops.length - 1), i = Math.min(stops.length - 2, Math.floor(x)), a = toLab(stops[i]), b = toLab(stops[i + 1]);
    return toHex(a.map((v, c) => lerp(v, b[c], x - i)));
}
