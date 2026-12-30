/* oxlint-disable */
/* Small helpers and the scenery. Every function returns SVG markup. */
let ids = 0;
const uid = (name) => `${name}${ids++}`;
const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const mix = (a, b, k) => a + (b - a) * k;
const smooth = (k) => k * k * (3 - 2 * k);
/** Eased 0 to 1 while t goes from a to b. */
const during = (t, a, b) => smooth(clamp((t - a) / (b - a)));
/** A repeatable "random" number for an index. */
const rnd = (i, salt = 0) => {
    const v = Math.sin(i * 127.1 + salt * 311.7 + 1.3) * 43758.5453;
    return v - Math.floor(v);
};
const many = (n, draw) => Array.from({ length: n }, (_, i) => draw(i)).join('');
const at = (x, y, inner, scale = 1, rotate = 0) =>
    `<g transform="translate(${x} ${y}) scale(${scale}) rotate(${rotate})">${inner}</g>`;
const gradient = (stops, attrs = 'x2="0" y2="1"', type = 'linear') => {
    const id = uid('g');
    return [`url(#${id})`, `<${type}Gradient id="${id}" ${attrs}>${stops.map(([o, c, a = 1]) => `<stop offset="${o}" stop-color="${c}" stop-opacity="${a}"/>`).join('')}</${type}Gradient>`];
};
const hex = (c) => [1, 3, 5].map((i) => parseInt(c.slice(i, i + 2), 16));
const blend = (a, b, k) => {
    const [p, q] = [hex(a), hex(b)];
    return `#${p.map((v, i) => Math.round(mix(v, q[i], k)).toString(16).padStart(2, '0')).join('')}`;
};

/** Camera: look at a point of the scene with a zoom; `keys` are [time, x, y, zoom]. */
function camera(t, keys) {
    let now = keys[0];
    for (let i = 1; i < keys.length; i++) {
        const [a, b] = [keys[i - 1], keys[i]];
        if (t >= a[0]) {
            const k = during(t, a[0], b[0]);
            // Zoom in proportion, so a push does not race at its end.
            now = [t, mix(a[1], b[1], k), mix(a[2], b[2], k), a[3] * (b[3] / a[3]) ** k];
        }
    }
    const [, x, y, z] = now;
    return { x, y, z, layer: (inner, depth = 1) => {
        const zoom = 1 + (z - 1) * depth;
        const cx = 960 + (x - 960) * depth;
        const cy = 540 + (y - 540) * depth;
        return `<g transform="translate(960 540) scale(${zoom}) translate(${-cx} ${-cy})">${inner}</g>`;
    } };
}

function rain(t, amount = 1, count = 190) {
    return `<g stroke="#cfe3ff" stroke-linecap="round" opacity="${amount}">${many(count, (i) => {
        const near = rnd(i, 1);
        const length = 26 + near * 62;
        const speed = 1500 + near * 1300;
        const y = ((rnd(i, 2) * 1400 + t * speed) % 1400) - 160;
        const x = rnd(i, 3) * 2200 - 60 - y * 0.12;
        return `<path d="M${x.toFixed(1)} ${y.toFixed(1)}l${(-length * 0.12).toFixed(1)} ${length.toFixed(1)}" stroke-width="${(1 + near * 1.8).toFixed(1)}" opacity="${(0.1 + near * 0.26).toFixed(2)}"/>`;
    })}</g>`;
}

/** Rings where drops hit the wet ground. */
const splashes = (t, x0, x1, y0, y1, count = 46) =>
    `<g fill="none" stroke="#dbe9ff">${many(count, (i) => {
        const clock = t * 1.7 + rnd(i, 4) * 9;
        const k = clock % 1;
        const turn = Math.floor(clock);
        const x = mix(x0, x1, rnd(i + turn * 13, 5));
        const y = mix(y0, y1, rnd(i + turn * 7, 6));
        const r = k * 15 * (0.6 + (y - y0) / (y1 - y0));
        return `<ellipse cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" rx="${r.toFixed(1)}" ry="${(r * 0.3).toFixed(1)}" stroke-width="1.6" opacity="${((1 - k) * 0.4).toFixed(2)}"/>`;
    })}</g>`;

/** A Dhaka apartment block: plaster, windows with grilles, balconies, a cooler, clothes on a line. */
function block({ x, y, w, h, wall, dark, lit = 0.35, seed = 1, cols = 3, t = 0, line = false }) {
    const floors = Math.max(1, Math.round(h / 150));
    const cell = w / cols;
    const floor = h / floors;
    let s = `<path d="M${x} ${y}V${y - h}H${x + w}V${y}Z" fill="${wall}"/><path d="M${x + w * 0.72} ${y}V${y - h}H${x + w}V${y}Z" fill="${dark}" opacity=".45"/>`;
    s += `<path d="M${x - 10} ${y - h}h${w + 20}v-16h${-w - 20}Z" fill="${dark}"/>`;
    for (let f = 0; f < floors; f++) {
        const top = y - h + f * floor;
        s += `<path d="M${x} ${top + floor}h${w}" stroke="${dark}" stroke-width="5" opacity=".5"/>`;
        for (let c = 0; c < cols; c++) {
            const i = f * cols + c;
            const on = rnd(i, seed) < lit;
            const wx = x + c * cell + cell * 0.2;
            const ww = cell * 0.6;
            const wy = top + floor * 0.2;
            const wh = floor * 0.52;
            s += `<path d="M${wx - 4} ${wy - 4}h${ww + 8}v${wh + 8}h${-ww - 8}Z" fill="${dark}"/><path d="M${wx} ${wy}h${ww}v${wh}h${-ww}Z" fill="${on ? '#ffd27a' : '#16243d'}"/>`;
            if (on) s += `<path d="M${wx} ${wy}h${ww * 0.34}q-4 ${wh * 0.5} 2 ${wh}h${-ww * 0.34 - 2}Z" fill="#e58a4a" opacity=".75"/>`;
            s += `<path d="M${wx + ww / 3} ${wy}v${wh}M${wx + (ww * 2) / 3} ${wy}v${wh}M${wx} ${wy + wh / 2}h${ww}" stroke="${dark}" stroke-width="2.4"/>`;
            if (rnd(i, seed + 5) < 0.4) s += `<path d="M${wx - 10} ${wy + wh * 0.62}h${ww + 20}v${wh * 0.5}h${-ww - 20}Z" fill="${dark}"/>${many(6, (k) => `<path d="M${wx - 6 + (k * (ww + 12)) / 5} ${wy + wh * 0.64}v${wh * 0.44}" stroke="${wall}" stroke-width="2.6" opacity=".8"/>`)}`;
            else if (rnd(i, seed + 6) < 0.3) s += `<path d="M${wx + ww * 0.3} ${wy + wh + 8}h${ww * 0.7}v${floor * 0.16}h${-ww * 0.7}Z" fill="#b9c1cc"/><circle cx="${wx + ww * 0.65}" cy="${wy + wh + 8 + floor * 0.08}" r="${floor * 0.055}" fill="#7e8794"/>`;
        }
    }
    if (line) {
        const ly = y - h + floor * 1.02;
        const colours = ['#c94b6a', '#3d8db5', '#e8c98a', '#2f8f5b'];
        s += `<path d="M${x} ${ly}q${w / 2} 16 ${w} 0" stroke="#1a2438" stroke-width="2" fill="none"/>${many(4, (k) => {
            const sway = Math.sin(t * 1.6 + k) * 4;
            return `<path d="M${x + w * (0.14 + k * 0.2)} ${ly + 7}h${w * 0.13}l${sway} 44h${-w * 0.13}Z" fill="${colours[k]}"/>`;
        })}`;
    }
    return s;
}

/** The knot of cables every lane has. */
const cables = (x0, y0, x1, y1, n = 7, seed = 3) =>
    `<g fill="none" stroke="#0a1222" stroke-linecap="round">${many(n, (i) => `<path d="M${x0} ${y0 + i * 7}Q${mix(x0, x1, 0.3 + rnd(i, seed) * 0.4)} ${Math.max(y0, y1) + 40 + rnd(i, seed + 1) * 90} ${x1} ${y1 + i * 6}" stroke-width="${2 + rnd(i, seed + 2) * 2.4}"/>`)}</g>`;

function lamp(x, y, h, glow = 1) {
    const [light, def] = gradient([[0, '#ffdf9a', 0.75 * glow], [0.3, '#ffb84d', 0.3 * glow], [1, '#ff9a3d', 0]], '', 'radial');
    const [cone, def2] = gradient([[0, '#ffd891', 0.34 * glow], [1, '#ffd891', 0]]);
    const hx = x + 92;
    const hy = y - h + 26;
    return `${def}${def2}<path d="M${hx - 26} ${hy}h52l210 ${h - 30}h-472Z" fill="${cone}"/><path d="M${x} ${y}V${y - h + 40}q0 -40 46 -40h40" fill="none" stroke="#0c1526" stroke-width="13" stroke-linecap="round"/><path d="M${hx - 30} ${hy}q4 -34 30 -34t30 34Z" fill="#131f36"/><ellipse cx="${hx}" cy="${hy + 2}" rx="25" ry="9" fill="#fff3cf"/><circle cx="${hx}" cy="${hy + 4}" r="330" fill="${light}"/>`;
}

/** The hand-written "to let" paper; `wash` 0 to 1 is how far the rain has taken the number. */
function toLetPaper({ wash = 0, t = 0, corner = 0 }) {
    const w = 236;
    const h = 306;
    const run = uid('run');
    const cut = uid('cut');
    const number = '০১৭০০-০০০০০০';
    const drips = many(17, (i) => {
        const own = clamp(wash * 1.7 - rnd(i, 21) * 0.7);
        const x = 26 + i * 11.6 + rnd(i, 22) * 5;
        const length = own * (34 + rnd(i, 23) * 72);
        const wobble = (rnd(i, 24) - 0.5) * 7;
        return own > 0 ? `<path d="M${x} 246q${wobble} ${length * 0.5} ${wobble * 0.4} ${length}" stroke="#23408e" stroke-width="${(1.6 + rnd(i, 25) * 2.6) * (1 - own * 0.25)}" stroke-linecap="round" fill="none" opacity="${0.62 - own * 0.2}"/><circle cx="${x + wobble * 0.4}" cy="${246 + length}" r="${2.6 * (1 - own * 0.4)}" fill="#23408e" opacity=".55"/>` : '';
    });
    return `<g transform="translate(${-w / 2} ${-h / 2})">
        <defs>
            <filter id="${run}" x="-20%" y="-60%" width="140%" height="320%"><feTurbulence type="fractalNoise" baseFrequency=".045 .012" numOctaves="2" seed="4"/><feDisplacementMap in="SourceGraphic" scale="${wash * 26}" yChannelSelector="G" xChannelSelector="A"/><feGaussianBlur stdDeviation="${wash * 1.6} ${wash * 7}"/></filter>
            <clipPath id="${cut}"><path d="M0 4 L70 0 L160 5 L${w} 1 L${w - 2} 120 L${w + 2} 230 L${w - 1} ${h - 2} L130 ${h + 2} L40 ${h - 3} L1 ${h} L-2 150Z"/></clipPath>
        </defs>
        <path d="M6 12H${w + 8}V${h + 10}H6Z" fill="#04080f" opacity=".35"/>
        <g clip-path="url(#${cut})">
            <path d="M-5 -5H${w + 5}V${h + 5}H-5Z" fill="#f3ead2"/>
            <path d="M-5 ${h * 0.66}q60 -26 120 -4t130 -10V${h + 5}H-5Z" fill="#d9c9a4" opacity="${0.35 + wash * 0.4}"/>
            <path d="M${w * 0.5} -5V${h + 5}M-5 ${h * 0.5}H${w + 5}" stroke="#d6c7a3" stroke-width="2"/>
            <text x="${w / 2}" y="62" text-anchor="middle" style="font-family:Galada" font-size="58" fill="#b3271e">টু-লেট</text>
            <path d="M46 76q70 8 146 -2" stroke="#b3271e" stroke-width="4" fill="none" stroke-linecap="round"/>
            <text x="${w / 2}" y="123" text-anchor="middle" style="font-family:Galada" font-size="38" fill="#1f2a44">বাসা ভাড়া হবে</text>
            <text x="${w / 2}" y="160" text-anchor="middle" style="font-family:Galada" font-size="25" fill="#1f2a44">২ রুম, ১ বারান্দা</text>
            <text x="${w / 2}" y="206" text-anchor="middle" style="font-family:Galada" font-size="22" fill="#1f2a44">যোগাযোগ</text>
            <g filter="${wash > 0.01 ? `url(#${run})` : ''}" opacity="${1 - wash * 0.86}"><text x="${w / 2}" y="246" text-anchor="middle" style="font-family:Galada" font-size="35" fill="#23408e">${number}</text></g>
            ${drips}
            <path d="M-5 -5H${w + 5}V${h + 5}H-5Z" fill="#23408e" opacity="${wash * 0.07}"/>
        </g>
        <path d="M${w} ${h}l-34 -4 q14 ${-14 - corner * 10} ${30 - corner * 8} ${-32 - corner * 6}Z" fill="#fff8e6"/>
        ${[[14, 14, -38], [w - 14, 12, 40], [16, h - 14, 34]].map(([x, y, r]) => `<g transform="translate(${x} ${y}) rotate(${r})"><path d="M-22 -9h44v18h-44Z" fill="#e9dfc0" opacity=".78"/></g>`).join('')}
    </g>`;
}

/** Old plaster wall with bricks showing through, faded papers and a damp edge. */
function plasterWall(x, y, w, h) {
    const [wash, def] = gradient([[0, '#566a86'], [0.55, '#4c5e79'], [1, '#2b3850']]);
    const bricks = (bx, by, cols, rows) => many(cols * rows, (i) => {
        const r = Math.floor(i / cols);
        const c = i % cols;
        if (rnd(i, bx) < 0.16 && (r === 0 || r === rows - 1 || c === 0 || c === cols - 1)) return '';
        return `<path d="M${bx + c * 50 + (r % 2) * 25} ${by + r * 24}h46v20h-46Z" fill="${['#7d4a3d', '#8a5343', '#6f4136'][i % 3]}"/>`;
    });
    return `${def}<path d="M${x} ${y}h${w}v${h}h${-w}Z" fill="${wash}"/>
        <path d="M${x + 60} ${y + 60}q120 -30 210 20t160 60q-40 80 -180 60t-190 -140Z" fill="#647997" opacity=".5"/>
        <path d="M${x + 590} ${y + 470}q130 -40 260 0v150h-280Z" fill="#647997" opacity=".35"/>
        <g opacity=".85">${bricks(x + 40, y + h - 170, 5, 5)}${bricks(x + 690, y + 40, 4, 4)}</g>
        <path d="M${x} ${y + h}v-70q90 -36 200 -10t240 -8t240 4t${w - 680} -8v92Z" fill="#1c2940" opacity=".7"/>
        ${[[470, 150, -4, '#a9a48f'], [118, 250, 5, '#8f9aa8'], [560, 330, 3, '#9c9683'], [138, 420, -3, '#a39c86']].map(([px, py, r, c], i) => at(x + px, y + py, `<path d="M-46 -60h92l-3 88l-20 10l-22 -6l-26 14l-22 -8Z" fill="${c}" opacity=".55"/>${many(4, (k) => `<path d="M-32 ${-40 + k * 18}h${40 + rnd(k, i) * 24}" stroke="#46526a" stroke-width="5" opacity=".45"/>`)}`, 1, r)).join('')}`;
}

/** Cycle rickshaw, side view, heading right; the ground is at y = 0. */
function rickshaw(t, speed = 1) {
    const turn = t * 260 * speed;
    const wheel = (x) => `<g transform="translate(${x} -58) rotate(${turn})"><circle r="55" fill="none" stroke="#0b1220" stroke-width="7"/><circle r="50" fill="none" stroke="#9fb0c6" stroke-width="2.4"/>${many(9, (i) => `<path d="M0 0L${50 * Math.cos((i * Math.PI) / 4.5)} ${50 * Math.sin((i * Math.PI) / 4.5)}" stroke="#8ea0b8" stroke-width="1.6"/>`)}<circle r="7" fill="#c9d4e3"/></g>`;
    const phase = (turn * Math.PI) / 180 / 1.6;
    const pedal = (k) => [118 + Math.cos(phase + k) * 22, -62 + Math.sin(phase + k) * 22];
    const leg = (k, c) => {
        const foot = pedal(k);
        return `${limb([92, -176], foot, 66, 66, 1, c, 22)}<path d="M${foot[0] - 10} ${foot[1] - 4}h30v11h-30Z" fill="#241a18"/>`;
    };
    return `${wheel(-70)}<path d="M-70 -58L120 -62L176 -150L214 -58M96 -160L118 -62" stroke="#1a6b43" stroke-width="8" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
        ${leg(Math.PI, '#3b4a66')}
        <path d="M-132 -110h118l-12 48h-92Z" fill="#c2562f"/><path d="M-128 -104h106M-122 -86h96" stroke="#fcd34d" stroke-width="5" stroke-dasharray="9 7"/>
        <path d="M-134 -112q-12 -138 72 -146q50 0 66 38l-16 6q-32 -18 -56 10t-26 92Z" fill="#c94b6a"/><path d="M-122 -120q-2 -104 58 -122M-98 -118q0 -84 52 -110" stroke="#fdf1d3" stroke-width="5" fill="none"/><path d="M-116 -150l14 -10l8 14l-14 8Z M-104 -196l14 -8l8 14l-14 8Z" fill="#fcd34d"/>
        <path d="M-118 -118h100v-26q-50 -12 -100 0Z" fill="#1f5f80"/>
        ${wheel(214)}
        <path d="M82 -186h34q8 0 6 10h-46q0 -10 6 -10Z" fill="#241a18"/>
        <path d="M80 -182q-10 -86 26 -104q30 -6 36 22q2 48 -22 84Z" fill="#5d7f9b"/>
        ${limb([126, -262], [182, -176], 54, 54, -1, '#5d7f9b', 20)}<circle cx="184" cy="-174" r="10" fill="#8a5a3a"/><path d="M168 -182h34" stroke="#0b1220" stroke-width="7" stroke-linecap="round"/>
        <circle cx="136" cy="-312" r="27" fill="#8a5a3a"/><path d="M106 -316q2 -36 36 -34q26 4 22 28q-30 -8 -58 6Z" fill="#fdf1d3"/><path d="M107 -318l-14 26l18 -8Z" fill="#fdf1d3"/><circle cx="150" cy="-310" r="3" fill="#1c1210"/>
        ${leg(0, '#4a5b7a')}`;
}
