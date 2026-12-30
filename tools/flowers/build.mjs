// Izrada ilustracija: node tools/flowers/build.mjs [cvijet ...] [--out=mapa]
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { Scene, lerp } from './engine.mjs';
import { bez, bud, calla, leaf, lily, peony, rose, spray, star, stem } from './flowers.mjs';

const GREENS = {
    leaf: ['#1f2a18', '#3f4f30', '#66774f', '#93a27a', '#c3cca9'],
    pale: ['#44513f', '#74836a', '#9dab90', '#c4cfb6', '#e2e8d6'],
    stem: ['#33402a', '#5f6f47', '#8f9d72', '#bcc79c'],
    spadix: ['#7a4a14', '#b9812c', '#e0b256', '#f6dc98'],
    anther: ['#3a1408', '#7a3414', '#b5622a'],
};
const TONES = {
    bordo: ['#1a0308', '#480d1a', '#741d30', '#9c3a4c', '#c97a84'],
    ruzicasta: ['#7a3a40', '#bf7c7e', '#dfaaa5', '#f2d0c8', '#fdeee8'],
    breskva: ['#8a4526', '#cf8a62', '#ebb591', '#f8d9c0', '#fff1e4'],
    bijela: ['#6f6145', '#b7a783', '#ddd0b4', '#f4ecdb', '#fffdf8'],
};
const BUDS = ['#8a5a52', '#c99a92', '#ecd3c8', '#fbf0e8'];

/** Raspored ruža i božura: glavni cvijet, naglasak desno niže, manji lijevo, pupoljci i zelenilo. */
const round = (flower, budFat) => ({
    bouquet(s) {
        spray(s, [[215, 330, -90], [190, 440, -95], [120, 540, -90], [70, 625, -80]], { pairs: 8, size: 46, seed: 3 });
        spray(s, [[290, 330, -90], [345, 420, -90], [400, 480, -90], [440, 560, -80]], { pairs: 7, size: 42, seed: 8 });
        spray(s, [[150, 230, -80], [70, 230, -80], [40, 170, -70], [20, 90, -60]], { pairs: 6, size: 40, seed: 14 });
        stem(s, [[232, 0, -80], [225, 120, -80], [250, 260, -80], [240, 380, -70]], 6, 5);
        stem(s, [[196, 0, -90], [215, 90, -90], [300, 160, -90], [335, 240, -80]], 5, 4);
        stem(s, [[262, 0, -90], [240, 90, -90], [150, 150, -90], [120, 220, -80]], 5, 4);
        stem(s, [[240, 380, -100], [270, 470, -100], [300, 530, -95], [306, 560, -90]], 3.4, 2.6);
        bud(s, { x: 306, y: 556, z: -80, scale: 62, roll: -8 }, { ramp: 'main', fat: budFat });
        for (const [x, y, len, width, dir, seed] of [[180, 330, 175, 82, 152, 2], [310, 330, 160, 76, 38, 5], [150, 190, 150, 72, 232, 7], [330, 180, 160, 76, -58, 9], [235, 210, 150, 70, -96, 12], [215, 440, 130, 60, 98, 15]])
            leaf(s, { x, y, z: -70, len, width, dir, seed, serrate: 0.13, bend: seed % 2 ? 24 : -24, twist: seed % 2 ? 26 : -26 });
        flower(s, { x: 222, y: 362, z: 0, scale: 118, tilt: 50, roll: 6 }, { seed: 3 });
        flower(s, { x: 330, y: 232, z: -8, scale: 92, tilt: 46, roll: -24 }, { seed: 11, ramp: 'accent' });
        flower(s, { x: 126, y: 218, z: -4, scale: 84, tilt: 44, roll: 26 }, { seed: 19 });
    },
    sprig(s) {
        for (const d of [-1, 1]) {
            spray(s, [[180 + d * 20, 46, -30], [180 + d * 60, 58, -30], [180 + d * 100, 34, -30], [180 + d * 150, 50, -30]], { pairs: 7, size: 22, seed: 5 + d });
            leaf(s, { x: 180 + d * 14, y: 48, z: -24, len: 62, width: 28, dir: d > 0 ? 16 : 164, seed: 4 + d, serrate: 0.13, bend: d * 18, twist: d * 20 });
            leaf(s, { x: 180 + d * 14, y: 40, z: -26, len: 50, width: 24, dir: d > 0 ? -28 : 208, seed: 8 + d, serrate: 0.13, bend: -d * 18, twist: -d * 20 });
        }
        flower(s, { x: 180, y: 42, scale: 38, tilt: 58 }, { seed: 3 });
    },
});

const FLOWERS = {
    ruze: round(rose, 0.27),
    bozuri: round(peony, 0.34),
    ljiljani: {
        bouquet(s) {
            spray(s, [[220, 300, -90], [170, 420, -95], [110, 500, -90], [60, 610, -80]], { pairs: 8, size: 44, seed: 3 });
            spray(s, [[170, 200, -90], [90, 220, -90], [50, 150, -80], [14, 90, -70]], { pairs: 6, size: 40, seed: 6 });
            stem(s, [[232, 0, -60], [225, 120, -60], [240, 260, -50], [228, 390, -40]], 6, 5);
            stem(s, [[196, 0, -70], [215, 90, -70], [300, 150, -70], [338, 230, -60]], 5, 4);
            stem(s, [[262, 0, -70], [240, 90, -70], [150, 130, -70], [122, 190, -60]], 5, 4);
            stem(s, [[236, 330, -80], [290, 420, -80], [350, 470, -80], [366, 500, -70]], 3.6, 3);
            stem(s, [[236, 340, -80], [250, 460, -80], [270, 510, -80], [262, 540, -70]], 3.4, 2.6);
            bud(s, { x: 364, y: 494, z: -60, scale: 108, roll: -20 }, { ramp: 'main', fat: 0.15 });
            bud(s, { x: 262, y: 530, z: -60, scale: 84, roll: 6 }, { ramp: 'main', fat: 0.15 });
            for (const [x, y, len, width, dir, seed] of [[215, 330, 200, 36, 158, 2], [245, 300, 210, 38, 30, 5], [225, 170, 190, 36, 214, 7], [235, 150, 200, 38, -38, 9], [228, 220, 180, 36, -108, 12], [232, 380, 190, 34, 84, 15]])
                leaf(s, { x, y, z: -70, len, width, dir, seed, ribs: 0, bend: seed % 2 ? 34 : -34, twist: seed % 2 ? 30 : -30 });
            lily(s, { x: 216, y: 360, z: 0, scale: 142, tilt: 56, roll: 8 }, { seed: 5 });
            lily(s, { x: 336, y: 212, z: 20, scale: 102, tilt: 50, roll: -26 }, { seed: 12, ramp: 'accent' });
            lily(s, { x: 118, y: 176, z: 24, scale: 96, tilt: 52, roll: 24 }, { seed: 21 });
        },
        sprig(s) {
            for (const d of [-1, 1]) {
                for (const [len, dir, seed] of [[118, 6, 3], [84, 24, 5], [84, -20, 7]])
                    leaf(s, { x: 180 + d * 12, y: 42, z: -28, len, width: 14, dir: d > 0 ? dir : 180 - dir, seed: seed + d, ribs: 0, bend: d * (dir > 0 ? -20 : 20), twist: d * 24 });
                bud(s, { x: 180 + d * 62, y: 45, z: -14, scale: 52, roll: -d * 82 }, { ramp: 'main', fat: 0.15 });
            }
            lily(s, { x: 180, y: 40, scale: 46, tilt: 62 }, { seed: 5 });
        },
    },
    kale: {
        bouquet(s) {
            spray(s, [[222, 250, -90], [320, 340, -95], [370, 450, -90], [420, 560, -80]], { pairs: 8, size: 42, seed: 3 });
            spray(s, [[222, 250, -90], [150, 340, -90], [90, 440, -90], [50, 550, -80]], { pairs: 8, size: 42, seed: 6 });
            stem(s, [[200, 0, -20], [214, 100, -20], [226, 200, -10], [222, 330, 0]], 9, 8);
            stem(s, [[236, 0, -30], [240, 80, -30], [296, 120, -30], [308, 202, -20]], 8, 7);
            stem(s, [[168, 0, -30], [172, 60, -30], [148, 110, -30], [134, 184, -20]], 8, 6.5);
            for (const [x, y, len, width, dir, seed] of [[190, 60, 330, 96, 124, 2], [240, 70, 300, 90, 48, 5], [180, 60, 190, 70, 172, 7], [250, 50, 190, 72, 8, 9]])
                leaf(s, { x, y, z: -80, len, width, dir, seed, ribs: 11, shape: 0.62, bend: seed % 2 ? 26 : -26, twist: seed % 2 ? 24 : -24 });
            calla(s, { x: 222, y: 322, z: 0, scale: 142, tilt: 20, spin: 24, roll: -2 }, { seed: 5 });
            calla(s, { x: 306, y: 196, z: 10, scale: 116, tilt: 24, spin: -6, roll: -20 }, { seed: 9, ramp: 'accent' });
            calla(s, { x: 136, y: 178, z: 10, scale: 108, tilt: 22, spin: 8, roll: 20 }, { seed: 14 });
        },
        sprig(s) {
            for (const d of [-1, 1]) {
                spray(s, [[180 + d * 6, 44, -30], [180 + d * 60, 54, -30], [180 + d * 110, 32, -30], [180 + d * 158, 48, -30]], { pairs: 8, size: 21, seed: 5 + d });
                stem(s, [[180 - d * 40, 26, -10], [180 - d * 20, 30, -8], [180, 40, -6], [180 + d * 12, 44, -4]], 2.4, 2.2);
            }
            calla(s, { x: 190, y: 43, z: 4, scale: 41, tilt: 24, spin: -28, roll: -82 }, { seed: 5 });
            calla(s, { x: 170, y: 43, z: 0, scale: 41, tilt: 24, spin: 28, roll: 82 }, { seed: 9, ramp: 'accent' });
        },
    },
    jasmin: {
        only: 'bijela',
        bouquet(s) {
            const twigs = [
                [[210, 0, -60], [200, 160, -60], [130, 380, -60], [90, 600, -50]], [[230, 0, -70], [240, 200, -70], [270, 380, -70], [240, 590, -60]],
                [[240, 0, -60], [280, 140, -60], [360, 300, -60], [420, 480, -50]], [[220, 0, -80], [260, 120, -80], [360, 160, -80], [430, 240, -70]], [[215, 0, -80], [170, 110, -80], [90, 170, -80], [24, 270, -70]],
            ];
            twigs.forEach((t, i) => spray(s, t, { pairs: 8, size: 74, wide: 0.42, seed: 3 + i * 5, ramp: 'leaf', r: 3.4, ribs: 6, from: 0.14 }));
            const spots = [[112, 498, 40], [158, 440, 46], [92, 420, 42], [142, 362, 48], [262, 520, 40], [226, 468, 46], [288, 452, 44], [244, 396, 50], [312, 372, 48], [198, 330, 50], [270, 316, 54], [372, 412, 40], [346, 334, 46], [398, 338, 38], [140, 280, 46], [334, 262, 50], [214, 250, 52], [390, 232, 40], [72, 254, 40], [278, 226, 46], [146, 200, 46], [96, 182, 36], [346, 186, 40], [220, 170, 42]];
            spots.forEach(([x, y, scale], i) => star(s, { x, y, z: (i * 37) % 60, scale, tilt: 48 + ((i * 29) % 38), roll: ((i * 47) % 70) - 35 }, { seed: 20 + i, petals: i % 4 ? 5 : 6 }));
            [[80, 590, 14], [104, 560, -30], [128, 548, 30], [232, 584, 6], [262, 570, -28], [414, 470, -18], [428, 440, -50], [394, 470, 20], [30, 268, 40], [44, 292, 10], [424, 262, -36], [440, 222, -70], [300, 540, -40], [180, 520, 20]]
                .forEach(([x, y, roll], i) => {
                    // Peteljka vodi od pupoljka do najbliže grančice.
                    const from = twigs.flatMap((t) => Array.from({ length: 40 }, (_, k) => bez(t, k / 40))).filter((p) => p[1] < y - 14)
                        .reduce((a, b) => (Math.hypot(b[0] - x, b[1] - y) < Math.hypot(a[0] - x, a[1] - y) ? b : a));
                    const a = (roll * Math.PI) / 180, dx = Math.sin(a) * 26, dy = -Math.cos(a) * 26;
                    stem(s, [from, [lerp(from[0], x, 0.4), lerp(from[1], y, 0.3), -40], [x + dx, y + dy, -30], [x, y, -20]], 1.9, 1.5);
                    bud(s, { x, y, z: -20 + (i % 3) * 8, scale: 44 + (i % 3) * 6, roll }, { fat: 0.15 });
                });
        },
        sprig(s) {
            for (const d of [-1, 1]) {
                spray(s, [[180, 40, -30], [180 + d * 60, 58, -30], [180 + d * 105, 30, -30], [180 + d * 160, 50, -30]], { pairs: 7, size: 32, wide: 0.42, seed: 5 + d, ramp: 'leaf', ribs: 5 });
                star(s, { x: 180 + d * 36, y: 48, z: -4, scale: 20, tilt: 60, roll: -d * 24 }, { seed: 8 + d });
                star(s, { x: 180 + d * 68, y: 42, z: -6, scale: 16, tilt: 52, roll: -d * 34 }, { seed: 14 + d });
                bud(s, { x: 180 + d * 92, y: 46, z: -6, scale: 20, roll: -d * 62 }, { fat: 0.17 });
                bud(s, { x: 180 + d * 108, y: 38, z: -6, scale: 18, roll: -d * 100 }, { fat: 0.17 });
            }
            star(s, { x: 180, y: 44, z: 8, scale: 27, tilt: 68 }, { seed: 5 });
        },
    },
};

const args = process.argv.slice(2), out = args.find((a) => a.startsWith('--out='))?.slice(6) ?? path.join(path.dirname(fileURLToPath(import.meta.url)), '../../public/cvijece');
const wanted = args.filter((a) => !a.startsWith('--'));
fs.mkdirSync(out, { recursive: true });

for (const [name, def] of Object.entries(FLOWERS).filter(([n]) => !wanted.length || wanted.includes(n))) {
    for (const [shape, scene] of [['buket', new Scene(470, 636, 2)], ['grancica', new Scene(360, 90, 4)]]) {
        def[shape === 'buket' ? 'bouquet' : 'sprig'](scene);
        scene.rasterize();
        scene.shade();
        for (const tone of def.only ? [def.only] : Object.keys(TONES)) {
            const svg = scene.toSvg({ ...GREENS, bud: BUDS, main: TONES[tone], accent: TONES.bijela });
            fs.writeFileSync(path.join(out, `${name}-${shape}-${tone}.svg`), svg);
            if (tone === 'bijela') console.log(name, shape, `${Math.round(svg.length / 1024)} kB`);
        }
    }
}
