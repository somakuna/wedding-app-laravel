import { clamp, lerp, noise, place, rad, rng, smooth } from './engine.mjs';

const GOLDEN = 137.508;

/**
 * Latica u valjkastim koordinatama oko osi cvijeta. Kut `bend` određuje otklon od osi
 * pri dnu, sredini i vrhu (0 = uspravno, 90 = vodoravno, više = izvijeno prema van).
 */
function petal({ angle, len, half, bend, base = 0.04, drop = 0, round = 3, ruffle = 0, notch = 0, seed = 0, point = 0, cup = 0 }) {
    const steps = 24, prof = [[base, drop]];
    for (let i = 1; i <= steps; i++) {
        const v = i / steps, [b, m, e] = bend, a = rad(v < 0.5 ? lerp(b, m, smooth(0, 0.5, v)) : lerp(m, e, smooth(0.45, 1, v)));
        prof.push([prof[i - 1][0] + Math.sin(a) / steps, prof[i - 1][1] + Math.cos(a) / steps]);
    }
    return (u, v) => {
        const edge = 1 - 0.3 * Math.abs(u) ** round - notch * Math.exp(-u * u * 40) + point * (1 - Math.abs(u)) ** 2
            + ruffle * 0.5 * noise(u * 4 + seed * 7, seed);
        const t = clamp(v * edge, 0, 1.25) * steps, i = Math.min(steps - 1, Math.floor(t));
        let r = lerp(prof[i][0], prof[i + 1][0], t - i) , h = lerp(prof[i][1], prof[i + 1][1], t - i);
        const wave = ruffle * v * v * (noise(u * 5 + seed * 3, seed * 5 + v) + 0.6 * noise(u * 11 + seed, seed * 2 + v * 2));
        r = r * len + wave * len * 0.55 - cup * len * u * u * v * 0.3;
        h = h * len + wave * len * 0.35 + cup * len * u * u * v;
        const a = rad(angle) + u * half * Math.sin(Math.PI * clamp(0.12 + 0.62 * v ** 0.7)) ;
        return [r * Math.cos(a), h, r * Math.sin(a)];
    };
}

const veins = (amount, seed, freq = 16) => (u, v) =>
    amount * (0.7 * noise(u * freq * (0.6 + 0.4 * v) + seed * 9, v * 1.3 + seed) + 0.5 * noise(u * 4 + seed, v * 3 + seed * 2)) * smooth(0, 0.3, v);

export function rose(scene, at, { seed = 1, count = 23, open = 1, ramp = 'main' } = {}) {
    const R = rng(seed), P = place(at);
    for (let i = 0; i < count; i++) {
        const t = i / (count - 1), q = t ** 0.85;
        const fn = petal({
            angle: i * GOLDEN + R.range(-9, 9), len: lerp(0.62, 1.08, q) * R.range(0.94, 1.06), half: lerp(2, 1.3, q), round: 3.2, point: 0.07 * q,
            base: 0.025 + 0.1 * q, drop: lerp(0.14, -0.14, q),
            bend: [lerp(10, 86, q), lerp(-4, 34, q ** 1.6) * open, lerp(4, 138, q ** 1.15) * open + R.range(-10, 10)],
            ruffle: lerp(0.015, 0.042, q), cup: 0.12 * q, seed: seed + i * 1.37,
        });
        const vein = veins(0.05, seed + i, 13), shift = R.range(-0.035, 0.035);
        scene.add(ramp, (u, v) => P(fn(u, v)), { nu: 44, nv: 36, tex: (u, v) => vein(u, v) + shift + 0.1 * smooth(0.82, 1, v) - 0.12 * (1 - smooth(0, 0.5, v)) });
    }
    sepals(scene, P, R);
    core(scene, P, at, ramp, 0.2);
}

/** Ispuna dna čaške, da se između latica ne vidi podloga. */
function core(scene, P, at, ramp, r) {
    tube(scene, ramp, (v) => P([0, -0.12 + 0.3 * v, 0]), (v) => at.scale * r * Math.sqrt(clamp(1 - v * v)), { nv: 10, levels: 4, tex: () => -0.3 });
}

function sepals(scene, P, R) {
    for (let i = 0; i < 5; i++) {
        const fn = petal({ angle: i * 72 + R.range(-8, 8), len: 0.72, half: 0.34, bend: [95, 100, 130], drop: -0.2, round: 1.2, point: 0.3, seed: i });
        scene.add('leaf', (u, v) => P(fn(u * (1 - v * 0.8), v)), { nu: 10, nv: 18, levels: 7 });
    }
}

export function peony(scene, at, { seed = 1, count = 52, ramp = 'main' } = {}) {
    const R = rng(seed), P = place(at);
    for (let i = 0; i < count; i++) {
        const t = i / (count - 1), guard = t > 0.8;
        const fn = petal({
            angle: i * GOLDEN + R.range(-20, 20), len: guard ? R.range(0.98, 1.12) : lerp(0.5, 0.9, t) * R.range(0.88, 1.12), half: guard ? 0.85 : lerp(1.2, 0.8, t),
            base: 0.02 + 0.06 * t, drop: guard ? -0.08 : lerp(0.1, 0, t),
            bend: guard ? [88, 66, R.range(56, 92)] : [lerp(16, 80, t), lerp(4, 46, t) + R.range(-6, 6), lerp(-34, 22, t) + R.range(-16, 18)],
            ruffle: guard ? 0.075 : 0.12, notch: guard ? 0.05 : R.range(0.02, 0.12), round: 4, seed: seed + i * 2.11,
        });
        const vein = veins(0.06, seed + i, 15), shift = R.range(-0.05, 0.05);
        scene.add(ramp, (u, v) => P(fn(u, v)), { nu: 40, nv: 30, levels: 9, tex: (u, v) => vein(u, v) + shift + 0.13 * smooth(0.72, 1, v) - 0.1 * (1 - smooth(0, 0.5, v)) });
    }
    sepals(scene, P, R);
    core(scene, P, at, ramp, 0.24);
}

export function lily(scene, at, { seed = 1, ramp = 'main', open = 1 } = {}) {
    const R = rng(seed), P = place(at);
    for (let i = 0; i < 6; i++) {
        const inner = i % 2 === 0, tip = R.range(108, 150) * open;
        const fn = petal({ angle: i * 60 + R.range(-6, 6), len: inner ? 1.2 : 1.16, half: 0.1, bend: [22 * open, 52 * open, tip], base: 0.012, seed: seed + i });
        const width = inner ? 0.27 : 0.2, a = rad(i * 60), vein = veins(0.05, seed + i, 12);
        scene.add(ramp, (u, v) => {
            const [x, y, z] = fn(0, v), w = width * Math.sin(Math.PI * clamp(v ** 0.8) ) ** 0.75 * (1 + 0.1 * noise(v * 7, seed + i + (u > 0 ? 9 : 0)));
            const wave = 0.035 * noise(v * 9 + seed, i * 3 + (u > 0 ? 5 : 0)) * u * u, fold = 0.07 * Math.abs(u) ** 1.4 * Math.sin(Math.PI * v);
            return P([x - Math.sin(a) * u * w - Math.cos(a) * fold, y + fold + wave, z + Math.cos(a) * u * w - Math.sin(a) * fold]);
        }, { nu: 26, nv: 44, levels: 12, tex: (u, v) => vein(u, v) - 0.13 * Math.exp(-u * u * 90) * smooth(0.95, 0.4, v) + 0.07 * smooth(0.6, 1, Math.abs(u)) - 0.14 * (1 - smooth(0, 0.35, v)) });
    }
    for (let i = 0; i < 6; i++) {
        const a = rad(i * 60 + 30 + R.range(-10, 10)), s = R.range(0.3, 0.42), h = R.range(0.7, 0.82), end = [Math.cos(a) * s, h, Math.sin(a) * s];
        tube(scene, 'stem', (v) => P([end[0] * v * v, 0.05 + h * v - 0.05 * v, end[2] * v * v]), () => 0.016 * at.scale, { nv: 12 });
        const t = a + 1.4;
        tube(scene, 'anther', (v) => P([end[0] + Math.cos(t) * (v - 0.5) * 0.17, h + 0.02 * Math.sin(v * 3), end[2] + Math.sin(t) * (v - 0.5) * 0.17]), (v) => at.scale * 0.036 * Math.sin(Math.PI * clamp(v, 0.06, 0.94)) ** 0.5, { nv: 10 });
    }
    tube(scene, 'stem', (v) => P([0.03 * v, 0.95 * v, 0]), (v) => at.scale * (v > 0.9 ? 0.045 : 0.022), { nv: 20 });
}

/** Kala: jedan ovojni list omotan oko klipa, s izvijenim vrhom. */
export function calla(scene, at, { seed = 1, ramp = 'main' } = {}) {
    const P = place(at), vein = veins(0.045, seed, 9);
    scene.add(ramp, (u, v) => {
        const a = u * Math.PI * 1.04, front = Math.abs(u) ** 2.2;                // u = 0 je straga, gdje se list izdužuje u vrh
        const reach = lerp(1.42 + 0.34 * Math.max(0, 1 - Math.abs(u) * 5) ** 1.6, 0.92, front ** 0.8);
        const h = v * reach, flare = smooth(0.42, 1, v);
        let r = 0.045 + 0.23 * h ** 1.15 + flare ** 2 * lerp(0.2, 0.36, Math.sin(Math.abs(u) * Math.PI) ** 0.8);
        r += 0.02 * noise(u * 5 + seed, v * 3) * v;
        const curl = flare ** 3 * lerp(0.1, 0.24, Math.sin(Math.abs(u) * Math.PI)), tipBack = Math.max(0, 1 - Math.abs(u) * 4) * flare ** 3;
        return P([Math.sin(a) * r + 0.05 * u * v, h - curl + 0.02 * u, -Math.cos(a) * r * 0.95 - tipBack * 0.3]);
    }, { nu: 110, nv: 60, levels: 18, tex: (u, v) => vein(u * 2, v) + 0.12 * smooth(0.9, 1, v) - 0.1 * (1 - smooth(0.1, 0.55, v)) });
    tube(scene, 'spadix', (v) => P([0.02 * Math.sin(v * 3), 0.62 + 0.5 * v, 0.03 * v]), (v) => at.scale * 0.052 * (1 - 0.35 * v) * Math.sqrt(clamp((1 - v) * 12)), { nv: 40, tex: (u, v) => 0.09 * noise(u * 9, v * 34) });
}

export function star(scene, at, { seed = 1, ramp = 'main', petals = 5 } = {}) {
    const R = rng(seed), P = place(at), spin = R.range(0, 72);
    for (let i = 0; i < petals; i++) {
        const a = rad(spin + (i * 360) / petals + R.range(-5, 5)), len = R.range(0.92, 1.06), bow = R.range(0.04, 0.24), vein = veins(0.04, seed + i, 6);
        scene.add(ramp, (u, v) => {
            const w = 0.28 * Math.sin(Math.PI * clamp(0.06 + 0.94 * v) ** 1.15) ** 0.9 + 0.035 * (1 - v), r = 0.05 + v * len;
            const y = 0.1 * Math.sin(v * 2.4) - bow * v * v + 0.09 * u * Math.sin(Math.PI * v) - 0.05 * u * u, s = u * w + 0.1 * v * v;
            return P([Math.cos(a) * r - Math.sin(a) * s, y + i * 0.004, Math.sin(a) * r + Math.cos(a) * s]);
        }, { nu: 14, nv: 22, levels: 7, tex: (u, v) => vein(u, v) - 0.1 * Math.exp(-u * u * 40) * (1 - v) - 0.16 * (1 - smooth(0, 0.3, v)) + 0.05 });
    }
    tube(scene, 'spadix', (v) => P([0, 0.05 + 0.1 * v, 0]), (v) => at.scale * 0.07 * Math.sqrt(1 - v * v * 0.98), { nv: 8, levels: 5 });
    tube(scene, 'bud', (v) => P([0, 0.06 - 0.8 * v, 0]), (v) => at.scale * lerp(0.075, 0.05, v), { nv: 10, levels: 7 });
}

/** Zatvoreni pupoljak; `green` je udio čašice. */
export function bud(scene, at, { ramp = 'bud', fat = 0.2, len = 1 } = {}) {
    const P = place(at);
    tube(scene, ramp, (v) => P([0, v * len, 0]), (v) => at.scale * fat * (0.22 + 0.78 * Math.sin(Math.PI * clamp(v) ** 1.5) ** 0.8) * Math.sqrt(clamp((1 - v) * 8)), { nv: 24, levels: 9, tex: (u, v) => 0.06 * Math.sin(u * 9 + v * 5) });
    tube(scene, 'leaf', (v) => P([0, -0.06 + v * 0.24, 0]), (v) => at.scale * fat * lerp(0.5, 0.62, v), { nv: 8, levels: 6 });
}

export function tube(scene, ramp, path, radius, { nu = 14, nv = 40, tex, levels = 7 } = {}) {
    scene.add(ramp, (u, v) => {
        const a = path(Math.max(0, v - 0.01)), b = path(Math.min(1, v + 0.01)), c = path(v);
        let dx = b[0] - a[0], dy = b[1] - a[1], dz = b[2] - a[2];
        const l = Math.hypot(dx, dy, dz) || 1; dx /= l; dy /= l; dz /= l;
        const sl = Math.hypot(dx, dy) || 1, side = sl > 0.01 ? [-dy / sl, dx / sl, 0] : [1, 0, 0];
        const up = [dy * side[2] - dz * side[1], dz * side[0] - dx * side[2], dx * side[1] - dy * side[0]];
        const t = u * Math.PI, r = radius(v);
        return [0, 1, 2].map((i) => c[i] + r * (Math.cos(t) * side[i] + Math.sin(t) * up[i]));
    }, { nu, nv, levels, tex });
}

export const bez = (p, t) => { const s = 1 - t; return [0, 1, 2].map((i) => s * s * s * p[0][i] + 3 * s * s * t * p[1][i] + 3 * s * t * t * p[2][i] + t * t * t * p[3][i]); };
export const stem = (scene, pts, r, r2 = r) => tube(scene, 'stem', (v) => bez(pts, v), (v) => lerp(r, r2, v), { nv: 50, levels: 6 });

/** List: od (x, y) u smjeru `dir`, s pregibom uz žilu, valovitim rubom i pobočnim žilama. */
export function leaf(scene, { x, y, z = -20, len, width, dir, bend = 20, twist = 20, seed = 1, fold = 0.35, serrate = 0, ribs = 8, ramp = 'leaf', shape = 0.8, lean = 0, levels = 8 }) {
    const path = [[x, y, z]], n = 40;
    for (let i = 1; i <= n; i++) {
        const a = rad(dir + bend * (i / n - 0.3)), p = path[i - 1];
        path.push([p[0] + (Math.cos(a) * len) / n, p[1] + (Math.sin(a) * len) / n, p[2] + (lean * len) / n - (0.5 * len * (i / n)) / n]);
    }
    scene.add(ramp, (u, v) => {
        const t = v * n, i = Math.min(n - 1, Math.floor(t)), c = [0, 1, 2].map((k) => lerp(path[i][k], path[i + 1][k], t - i));
        const a = rad(dir + bend * (v - 0.3)) + Math.PI / 2, tw = rad(twist * (0.4 + v));
        let w = (width / 2) * Math.sin(Math.PI * clamp(v ** shape)) ** 0.85 + 0.6;
        w *= 1 + serrate * (Math.abs(((v * 22) % 1) - 0.5) - 0.25) * smooth(0.5, 1, Math.abs(u)) + 0.08 * noise(v * 6 + seed, u > 0 ? seed : seed + 4);
        const s = u * w, up = Math.abs(u) * w * fold + 0.1 * width * noise(v * 5 + seed * 3, u * 1.5 + seed) * Math.abs(u);
        const side = s * Math.cos(tw) - up * Math.sin(tw), depth = s * Math.sin(tw) + up * Math.cos(tw);
        return [c[0] + Math.cos(a) * side, c[1] + Math.sin(a) * side, c[2] + depth];
    }, {
        nu: 30, nv: 56, levels,
        tex: (u, v) => {
            const rib = Math.abs((((v - Math.abs(u) * 0.16) * ribs) % 1 + 1) % 1 - 0.5);
            return 0.17 * Math.exp(-u * u * 260) * (1 - v * 0.6) + (ribs ? 0.1 * smooth(0.1, 0, rib) * (1 - Math.abs(u)) * smooth(1, 0.8, v) : 0) + 0.07 * noise(u * 3 + seed, v * 6 + seed);
        },
    });
}

/** Grančica s nasuprotnim listićima (eukaliptus ili jasmin). */
export function spray(scene, pts, { pairs = 7, size = 30, wide = 0.75, seed = 1, ramp = 'pale', r = 1.6, ribs = 0, from = 0.18, angle = 58 }) {
    const R = rng(seed);
    stem(scene, pts, r, r * 0.45);
    for (let i = 0; i <= pairs; i++) {
        const t = lerp(from, 1, i / pairs), p = bez(pts, t), q = bez(pts, Math.max(0, t - 0.03)), dir = (Math.atan2(p[1] - q[1], p[0] - q[0]) * 180) / Math.PI;
        const s = size * lerp(1, 0.5, t) * R.range(0.85, 1.12);
        for (const side of i === pairs ? [0] : [-1, 1])
            leaf(scene, { x: p[0], y: p[1], z: p[2] + side * 2, len: s, width: s * wide, dir: dir + side * (angle + R.range(-14, 14)), bend: -side * 22, twist: R.range(-42, 42), seed: seed + i * 3 + side, fold: 0.22, ribs, ramp, shape: 0.75, levels: 6, lean: R.range(-0.3, 0.6) });
    }
}
