/* oxlint-disable */
/* The scenes. Each gets { t, length, lines, voice } and returns the whole picture. */

/** Blink now and then, never in step with a loop. */
const blinks = (t, seed = 1) => {
    const slot = Math.floor(t / 2.7);
    const start = slot * 2.7 + 0.5 + rnd(slot, seed) * 1.7;
    const k = Math.abs(t - start - 0.08) / 0.09;
    return clamp(1 - k);
};
const breathe = (t) => Math.sin(t * 1.9) * 0.5 + 0.5;
const fade = (t, length, before = 0.5, after = 0.5) => {
    const dark = Math.max(1 - clamp(t / before), 1 - clamp((length - t) / after));
    return dark > 0 ? `<path d="M0 0H1920V1080H0Z" fill="#050a14" opacity="${smooth(dark)}"/>` : '';
};
const vignette = (strength = 0.55) => {
    const [fill, def] = gradient([[0.55, '#030711', 0], [1, '#030711', strength]], 'r=".72"', 'radial');
    return `${def}<path d="M0 0H1920V1080H0Z" fill="${fill}"/>`;
};

const WALL = [860, 40, 1300, 840];
const PAPER = [1290, 430];
const GROUND = 880;

/** The lane at dusk: far blocks, lamp, wall with the paper, wet road. `front` is drawn on the road. */
function lane(t, cam, { wash = 0, front = '', wet = 1, lit = 0.4, day = 0, paper = null } = {}) {
    const [sky, a] = gradient([[0, blend('#101c3a', '#6fb4e0', day)], [0.55, blend('#2b3d6b', '#b9dcec', day)], [0.85, blend('#7a5a78', '#ffe2b0', day)], [1, blend('#c9785a', '#ffd08a', day)]]);
    const [road, b] = gradient([[0, '#31405c'], [1, '#141d30']]);
    const [streak, c] = gradient([[0, '#ffc873', 0.5 * wet], [1, '#ffc873', 0]]);
    const far = many(11, (i) => {
        const w = 120 + rnd(i, 31) * 90;
        const h = 330 + rnd(i, 32) * 260;
        const x = i * 175 - 120;
        return `<path d="M${x} 860v${-h}h${w}v${h}Z" fill="#26365c"/>${many(12, (k) => (rnd(i * 12 + k, 33) < 0.4 ? `<path d="M${x + 18 + (k % 3) * (w / 3.4)} ${860 - h + 34 + Math.floor(k / 3) * 62}h20v26h-20Z" fill="#f2b866" opacity=".6"/>` : ''))}`;
    });
    const sun = day > 0 ? `<g style="filter:brightness(${1 + day * 0.75}) saturate(${1 + day * 0.1}) sepia(${day * 0.18})">` : '<g>';
    return `${a}${b}${c}
        <path d="M0 0H1920V1080H0Z" fill="${sky}"/>
        ${sun}${cam.layer(far, 0.35)}</g>
        ${sun}${cam.layer(`${block({ x: 20, y: GROUND, w: 330, h: 760, wall: '#5a6a93', dark: '#33416a', seed: 7, lit, t, line: true })}${block({ x: 372, y: GROUND, w: 270, h: 560, wall: '#8a5f6d', dark: '#573a50', seed: 12, lit, cols: 2 })}${block({ x: 640, y: GROUND, w: 250, h: 700, wall: '#4f6a7e', dark: '#2d4257', seed: 18, lit, cols: 2, t, line: true })}`, 0.8)}</g>
        ${cam.layer(`
            ${sun}${plasterWall(...WALL)}
            <path d="M${WALL[0]} ${WALL[1] - 24}h1320v30h-1320Z" fill="#24314b"/>
            <path d="M${WALL[0] - 26} ${WALL[1] - 30}h40v${GROUND - WALL[1] + 30}h-40Z" fill="#2c3a55"/>
            <path d="M-600 ${GROUND}H2700V1500H-600Z" fill="${road}"/><path d="M-600 ${GROUND}H2700v18H-600Z" fill="#3e4d6b"/>
            <path d="M300 940q160 -26 330 0t60 46q-200 40 -400 10t10 -56ZM1180 1000q180 -24 330 4t-40 40q-230 20 -320 -6t30 -38Z" fill="#5a7199" opacity="${0.5 * wet}"/>
            <path d="M640 ${GROUND + 18}h110l60 220h-230Z" fill="${streak}"/></g>
            ${paper !== null ? paper : at(PAPER[0], PAPER[1], toLetPaper({ wash, t, corner: Math.sin(t * 3) * 0.5 + 0.5 }), 1, -2.4)}
            ${lamp(600, GROUND + 14, 690, 1 - day)}
            ${front}
            ${wet > 0 ? splashes(t, -100, 2000, GROUND + 22, 1080) : ''}
        `)}
        ${cam.layer(cables(-80, 60, 990, 150, 8) + cables(560, 190, 2100, 40, 6, 9), 0.9)}`;
}

const SCENES = {
    s1({ t, length, lines }) {
        const [show, pass, hope, lost] = [lines['102'].start, lines['103'].start, lines['104'].start, lines['105'].start];
        const cam = camera(t, [
            [0, 900, 520, 1], [show - 1.2, 1010, 505, 1.16], [show + 0.7, PAPER[0], 462, 2.6], [pass - 0.7, PAPER[0], 462, 2.7],
            [pass + 0.8, 1080, 560, 1.32], [hope + 2.2, 1060, 545, 1.42], [lost - 0.1, 1080, 535, 1.52], [lost + 1.6, PAPER[0] + 4, 520, 3.9], [length, PAPER[0] + 4, 532, 4.3],
        ]);
        const wash = during(t, lost + 0.9, length - 0.9);
        let front = '';
        if (t < show) front += at(-300 + t * 330, 1012, rickshaw(t, 1.15), 1.02);
        // Someone for whom it is just paper: walks by without a look.
        const go = t - pass + 1.2;
        if (go > 0 && t < lost) {
            const x = 760 + go * 270;
            front += at(x, 1050, person(CAST.passer, { step: go * 6.6, turn: 0.9, gaze: [0.7, 0.1], lid: 0.4, smile: -0.1, brow: -0.1, blink: blinks(t, 5), right: [68, -236, -1], left: [-40 + Math.sin(go * 6.6) * 34, -176, 1], leftBehind: true, held: umbrella('#27364f', '#1d2940', -8) }), 1.36);
        }
        // Someone who is looking for a home: stops, and looks up.
        const come = t - hope + 1.3;
        if (come > 0 && t < length) {
            const k = clamp(come / 1.9);
            const x = mix(430, 850, 1 - (1 - k) ** 1.7);
            const seen = during(come, 1.7, 2.6);
            front += at(x, 1062, person(CAST.rashed, { step: k < 1 ? come * 6 : null, turn: 0.95, tilt: mix(3, -5, seen), gaze: [0.9, mix(0.4, -0.35, seen)], lid: mix(0.42, 0.12, seen), raise: seen * 0.9, brow: 0.35 * seen, smile: mix(-0.3, 0.45, seen), breath: breathe(t), blink: blinks(t, 2), right: [70, -236, -1], left: [-56, -178, 1], over: satchel, held: umbrella('#1a7a49', '#125a36', -9) }), 1.42);
        }
        return `${lane(t, cam, { wash, front })}${rain(t, mix(1, 0.55, during(t, lost, lost + 1.6)))}${vignette()}${fade(t, length, 1.4, 0.8)}`;
    },

    s2a({ t, length, lines }) {
        const dusk = during(t, 0.6, lines['202'].start + 0.9);
        const tired = during(t, lines['202'].start - 0.5, lines['202'].start + 0.5);
        const [sky, a] = gradient([[0, blend('#5f8fc4', '#0f1a38', dusk)], [0.7, blend('#ffd28a', '#33406f', dusk)], [1, blend('#ff9d5c', '#7a4a66', dusk)]]);
        const [glow, b] = gradient([[0, '#bfe0ff', 0.24 * dusk + 0.05], [1, '#bfe0ff', 0]], '', 'radial');
        const cam = camera(t, [[0, 990, 545, 1.03], [length, 930, 560, 1.17]]);
        const wall = blend('#dfe3ea', '#38456a', dusk);
        const wallDark = blend('#c3cad6', '#2a3556', dusk);
        const pane = (x) => `<g><path d="M${x} 90h330v440h-330Z" fill="${sky}"/>${many(5, (i) => {
            const h = 120 + rnd(i + x, 41) * 190;
            return `<path d="M${x + i * 66} 530v${-h}h60v${h}Z" fill="${blend('#a07a86', '#1c294d', dusk)}"/>${many(8, (k) => (rnd(i * 8 + k + x, 42) < dusk * 0.75 ? `<path d="M${x + i * 66 + 10 + (k % 2) * 24} ${530 - h + 18 + Math.floor(k / 2) * 32}h14v16h-14Z" fill="#ffd27a"/>` : ''))}`;
        })}<path d="M${x} 90h330v440h-330Z" fill="none" stroke="${wallDark}" stroke-width="16"/><path d="M${x + 165} 90v440" stroke="${wallDark}" stroke-width="9"/></g>`;
        const colleague = (x, s, i) => {
            const gone = during(t, 1 + i * 0.7, 1.7 + i * 0.7);
            return at(x, 800, `<path d="M-150 0h300v14h-300ZM-140 14h14v130h-14ZM126 14h14v130h-14Z" fill="${blend('#a98b6d', '#2c3350', dusk)}"/><path d="M-46 -84h92v62h-92ZM-8 -22h16v22h-16Z" fill="${blend('#4a5568', '#161f38', dusk)}"/><g opacity="${1 - gone}" transform="translate(${gone * -70} 0)"><circle cx="0" cy="-122" r="28" fill="${blend('#7b6257', '#2a3150', dusk)}"/><path d="M-46 -30q0 -66 46 -66t46 66Z" fill="${blend(['#8fa6bd', '#b58f8f'][i % 2], '#2d3658', dusk)}"/></g>`, s);
        };
        const hour = mix(5, 8.25, dusk);
        const clockFace = at(1010, 210, `<circle r="70" fill="${blend('#ffffff', '#c9d3e8', dusk)}" stroke="#22304c" stroke-width="10"/>${many(12, (i) => `<path d="M0 -54v9" stroke="#22304c" stroke-width="4" transform="rotate(${i * 30})"/>`)}<path d="M0 6V-32" stroke="#22304c" stroke-width="8" stroke-linecap="round" transform="rotate(${hour * 30})"/><path d="M0 8V-48" stroke="#c2562f" stroke-width="5" stroke-linecap="round" transform="rotate(${hour * 360})"/><circle r="6" fill="#22304c"/>`);
        const type = tired > 0.4 ? 0 : 1;
        const rub = tired;
        const rashed = person(CAST.rashed, {
            legs: false, lean: mix(1.5, -2, tired), tilt: mix(4, -9, tired), turn: mix(0.25, -0.35, tired), nod: 1 - tired,
            gaze: [mix(0.25, 0.6, tired), mix(0.75, -0.6, tired)], lid: mix(0.42, 0.5, tired), brow: 0.35 + tired * 0.35, smile: -0.35, breath: breathe(t * (1 + tired * 0.4)), blink: Math.max(blinks(t, 3), during(t, 0.9, 1) - during(t, 1.05, 1.15)),
            left: [mix(-38, -34, rub), mix(-172 + Math.sin(t * 21) * 3 * type, -322, rub), 1],
            right: [44, -172 + Math.sin(t * 17 + 1) * 3 * type, -1],
            leftBehind: false,
        });
        return `${a}${b}<path d="M0 0H1920V1080H0Z" fill="${wall}"/>
            ${cam.layer(`<path d="M-200 -100H2200V700H-200Z" fill="${wall}"/><path d="M-200 760H2200V1300H-200Z" fill="${wallDark}"/>${pane(120)}${pane(480)}${pane(1240)}${pane(1600)}${clockFace}${colleague(300, 1.75, 0)}${colleague(1610, 1.75, 1)}`, 0.7)}
            ${cam.layer(`
                <path d="M700 1100V640q0 -40 40 -40h330q40 0 40 40v460Z" fill="#1d2740"/>
                ${at(905, 1330, rashed, 2.35)}
                <path d="M-200 936H2200V1300H-200Z" fill="${blend('#b07a4a', '#5a4048', dusk)}"/><path d="M-200 936H2200v20H-200Z" fill="${blend('#c99561', '#75545a', dusk)}"/>
                <ellipse cx="905" cy="770" rx="420" ry="300" fill="${glow}"/>
                <path d="M700 742h410q14 0 14 14v196h-438v-196q0 -14 14 -14Z" fill="#27324c"/><path d="M700 742h410q14 0 14 14v8h-438v-8q0 -14 14 -14Z" fill="#3b4a6c"/><circle cx="905" cy="856" r="17" fill="#53648a"/><path d="M650 948h510l22 20h-554Z" fill="#1a2338"/>
                ${at(1390, 938, `${many(5, (i) => `<path d="M${-120 + rnd(i, 51) * 14} ${-26 - i * 27}h220v24h-220Z" fill="${['#c2562f', '#f3ead2', '#1f5f80', '#f3ead2', '#2f8f5b'][i]}"/><path d="M${-108 + rnd(i, 51) * 14} ${-14 - i * 27}h196" stroke="#fff" stroke-width="3" opacity=".35"/>`)}`)}
                ${at(500, 938, `<path d="M-38 -86h76v72q0 14 -14 14h-48q-14 0 -14 -14Z" fill="#f4f1ea"/><path d="M38 -68q34 2 30 28t-32 22" stroke="#f4f1ea" stroke-width="11" fill="none"/><path d="M-38 -86h76v14h-76Z" fill="#d8d2c4"/>${tired < 0.5 ? `<path d="M-10 -96q-14 -18 0 -36t0 -34" stroke="#fff" stroke-width="5" fill="none" opacity="${0.4 * (1 - tired)}" stroke-linecap="round"/>` : ''}`)}
            `)}
            <path d="M0 0H1920V1080H0Z" fill="#0b1430" opacity="${0.24 * dusk}"/>${vignette(0.5)}${fade(t, length, 0.5, 0.5)}`;
    },

    s2c({ t, length, lines, voice }) {
        const [ask, bad, after] = [lines['205'], lines['206'], lines['207']];
        const news = during(t, ask.end + 0.35, bad.start);
        const drop = during(t, bad.end + 0.3, bad.end + 1.3);
        const cam = camera(t, [[0, 1040, 640, 1.72], [after.start - 0.5, 1050, 632, 1.86], [after.start + 2.6, 960, 540, 1.04], [length, 950, 535, 1]]);
        const say = voice('rashed');
        const nod = Math.sin(t * 7) * 0.3 * (say > 0.1 ? 1 : 0);
        const rashed = person(CAST.rashed, {
            turn: mix(0.35, -0.25, drop), tilt: mix(-4, 7, news) + drop * 4, nod: nod + drop * 1.2, lean: drop * 1.5,
            gaze: [mix(0.4, -0.4, drop), mix(-0.15, 0.7, Math.max(news * 0.5, drop))], lid: mix(0.14, 0.48, Math.max(news * 0.6, drop)), raise: mix(0.7, 0.1, news), brow: mix(0.15, 1, news), smile: mix(0.5, -0.75, news), mouth: say, breath: breathe(t), blink: blinks(t, 8),
            right: [mix(66, 72, drop), mix(-352, -190, drop), mix(1, -1, drop > 0.5 ? 1 : 0)], left: [-52, -214, 1], over: satchel,
            held: (p) => phone(p, mix(14, 30, drop)), heldOver: true,
        });
        return `${lane(t, cam, { wash: 1, front: at(1050, 1048, rashed, 1.42), wet: 0.8, lit: mix(0.4, 0.55, drop) })}${rain(t, 0.5, 110)}${vignette()}${fade(t, length, 0.6, 1.1)}`;
    },
};
