/* oxlint-disable */
/* The cast. One rig draws everybody: feet at y = 0, about 440 units tall, facing the viewer. */

/** Two-part limb from a to b (elbow or knee on side `dir`). */
function limb(a, b, l1, l2, dir, colour, width, hem) {
    const dx = b[0] - a[0];
    const dy = b[1] - a[1];
    const d = clamp(Math.hypot(dx, dy), Math.abs(l1 - l2) + 1, l1 + l2 - 0.5);
    const base = Math.atan2(dy, dx);
    const bend = Math.acos(clamp((l1 * l1 + d * d - l2 * l2) / (2 * l1 * d), -1, 1)) * dir;
    const j = [a[0] + Math.cos(base + bend) * l1, a[1] + Math.sin(base + bend) * l1];
    const end = [a[0] + Math.cos(base) * d, a[1] + Math.sin(base) * d];
    // Round the joint a little: rubbery sleeves, no sharp elbow.
    const p = [mix(a[0], j[0], 0.72), mix(a[1], j[1], 0.72)];
    const q = [mix(j[0], end[0], 0.28), mix(j[1], end[1], 0.28)];
    return `<path d="M${a} L${p} Q${j} ${q} L${end}" fill="none" stroke="${colour}" stroke-width="${width}" stroke-linecap="${hem ?? 'round'}" stroke-linejoin="round"/>`;
}

const FACE = 'M-45 -18C-48 -66 48 -66 45 -18C45 16 25 45 0 47C-25 45 -45 16 -45 -18Z';

const HAIR = {
    short: (c, hi) => ({
        back: `<path d="M-49 -10C-60 -72 -28 -92 6 -88C48 -88 60 -52 49 -8Z" fill="${c}"/>`,
        front: `<path d="M-49 -12C-58 -70 -26 -90 8 -86C46 -86 58 -50 48 -12L44 -20C44 -36 36 -47 24 -51C2 -42 -20 -44 -32 -52C-42 -44 -45 -30 -45 -16Z" fill="${c}"/><path d="M-20 -76q24 -10 44 2" stroke="${hi}" stroke-width="5" stroke-linecap="round" fill="none" opacity=".7"/>`,
    }),
    parted: (c, hi) => ({
        back: `<path d="M-50 14C-64 -74 -30 -92 0 -92C30 -92 64 -74 50 14Z" fill="${c}"/>`,
        front: `<path d="M-50 6C-60 -66 -34 -90 0 -90C34 -90 60 -66 50 6C48 -26 30 -48 0 -62C-30 -48 -48 -26 -50 6Z" fill="${c}"/><path d="M0 -88V-62" stroke="${hi}" stroke-width="2.4"/><path d="M-34 -62q12 -16 26 -18M12 -80q16 4 26 20" stroke="${hi}" stroke-width="4" stroke-linecap="round" fill="none" opacity=".7"/>`,
    }),
    cap: (c) => ({
        back: `<path d="M-50 6C-58 -50 -30 -70 0 -70C30 -70 58 -50 50 6Z" fill="${c}"/>`,
        front: `<path d="M-48 -34C-46 -84 -22 -92 0 -92C22 -92 46 -84 48 -34Q0 -52 -48 -34Z" fill="#f6f2e8"/><path d="M-48 -34Q0 -52 48 -34L47 -46Q0 -63 -47 -46Z" fill="#dcd5c4"/>`,
    }),
};
/** A plait over the shoulder, a bun, or two bunches with ribbons; drawn with the head so they follow it. */
const plait = `${Array.from({ length: 6 }, (_, i) => `<ellipse cx="${46 - i * 1.5}" cy="${26 + i * 23}" rx="${15 - i}" ry="15" fill="${i % 2 ? '#2c1b15' : '#1f130f'}"/>`).join('')}<path d="M29 160h20l-3 12h-14Z" fill="#c94b6a"/><path d="M31 172q-4 22 8 30q10 -10 8 -30Z" fill="#1f130f"/>`;
const bun = `<circle cx="-34" cy="-66" r="27" fill="#231713"/><circle cx="-34" cy="-66" r="27" fill="none" stroke="#4a332a" stroke-width="4" stroke-dasharray="40 26"/>`;
const bunches = `<path d="M-46 -30q-46 -8 -44 46q18 22 32 -6q10 -22 12 -40ZM46 -30q46 -8 44 46q-18 22 -32 -6q-10 -22 -12 -40Z" fill="#231713"/><circle cx="-50" cy="-28" r="9" fill="#c94b6a"/><circle cx="50" cy="-28" r="9" fill="#c94b6a"/>`;
const spectacles = (dx) => `<g fill="#cfe6ff" fill-opacity=".18" stroke="#1c1715" stroke-width="4"><circle cx="${dx - 19}" cy="-3" r="16"/><circle cx="${dx + 19}" cy="-3" r="16"/></g><path d="M${dx - 3} -5q3 -4 6 0M${dx - 35} -6L-45 -8M${dx + 35} -6L45 -8" stroke="#1c1715" stroke-width="4" fill="none"/>`;
const fullBeard = (c) => (dx) => `<path d="M-45 -8C-46 24 -26 56 0 58C26 56 46 24 45 -8C40 14 30 16 ${dx + 18} 15Q${dx} 9 ${dx - 18} 15C-30 16 -40 14 -45 -8Z" fill="${c}"/>`;
const moustache = (dx) => `<path d="M${dx - 17} 21Q${dx - 9} 12 ${dx} 16Q${dx + 9} 12 ${dx + 17} 21Q${dx} 17 ${dx - 17} 21Z" fill="#231713"/>`;

/** Head around its own middle; `dx` shifts the features to turn the face. */
function head(look, pose) {
    const { skin, shade, hair = 'short', hairColour = '#231713', shine = '#4a332a' } = look;
    const { turn = 0, gaze = [0, 0], lid = 0.28, blink = 0, brow = 0, raise = 0, mouth = 0, smile = 0.2 } = pose;
    const dx = turn * 13;
    const style = HAIR[hair](hairColour, shine);
    const clip = uid('face');
    const open = 1 - blink;
    const eye = (side) => {
        const x = dx + side * (19 - Math.abs(turn) * (side === Math.sign(turn) ? 3 : 0));
        const id = uid('eye');
        const r = 9.4;
        const ry = Math.max(0.7, 8.8 * open);
        const inner = x - side * 11;
        const outer = x + side * 13;
        const by = -23 - raise * 6;
        return `<clipPath id="${id}"><ellipse cx="${x}" cy="-3" rx="${r}" ry="${ry}"/></clipPath>
            <ellipse cx="${x}" cy="-3" rx="${r}" ry="${ry}" fill="#fffaf0"/>
            <g clip-path="url(#${id})"><circle cx="${x + gaze[0] * 4.4}" cy="${-2 + gaze[1] * 4}" r="5.7" fill="#20130f"/><circle cx="${x + gaze[0] * 4.4 - 1.8}" cy="${-4.4 + gaze[1] * 4}" r="1.7" fill="#fff"/><path d="M${x - 12} -14h24v${3 + lid * 16}h-24Z" fill="${shade}"/></g>
            <path d="M${x - r - 1} ${-3 - ry * 0.25 + blink * 2}Q${x} ${-3 - ry * (1.35 - lid * 0.95) + blink * 4} ${x + r + 1} ${-3 - ry * 0.25 + blink * 2}" stroke="#20130f" stroke-width="2.8" fill="none" stroke-linecap="round"/>
            <path d="M${outer} ${by + brow * 5 + 2}Q${mix(outer, inner, 0.45)} ${by - 6 - brow * 1.5} ${inner} ${by - brow * 7}" stroke="${hairColour}" stroke-width="5.4" fill="none" stroke-linecap="round"/>`;
    };
    const mx = dx * 1.05;
    const curve = smile * 9;
    const w = 13 - mouth * 2.5;
    const lips = mouth < 0.06
        ? `<path d="M${mx - w} ${26 - curve * 0.35}Q${mx} ${26 + curve} ${mx + w} ${26 - curve * 0.35}" stroke="#6d2f26" stroke-width="3.4" fill="none" stroke-linecap="round"/>`
        : `<path d="M${mx - w} ${25 - curve * 0.3}Q${mx} ${22 + curve * 0.5} ${mx + w} ${25 - curve * 0.3}Q${mx} ${28 + mouth * 25 + curve * 0.6} ${mx - w} ${25 - curve * 0.3}Z" fill="#561c1b" stroke="#6d2f26" stroke-width="2.4" stroke-linejoin="round"/>${mouth > 0.3 ? `<path d="M${mx - w * 0.62} ${24.4 + curve * 0.1}Q${mx} ${23.6 + curve * 0.5} ${mx + w * 0.62} ${24.4 + curve * 0.1}l-2 3.4h${-w * 1.24 + 4}Z" fill="#fff7ea"/>` : ''}`;
    return `${look.behindHead ?? ''}${style.back}
        <ellipse cx="${-46 + turn * 5}" cy="-1" rx="9" ry="12" fill="${skin}"/><ellipse cx="${46 + turn * 5}" cy="-1" rx="9" ry="12" fill="${shade}"/>
        <clipPath id="${clip}"><path d="${FACE}"/></clipPath><path d="${FACE}" fill="${skin}"/>
        <g clip-path="url(#${clip})"><path d="M${16 + dx} -70Q${34 + dx} -10 ${4 + dx} 52H60V-70Z" fill="${shade}" opacity=".42"/><ellipse cx="${dx - 26}" cy="14" rx="10" ry="6" fill="#d9603f" opacity=".2"/><ellipse cx="${dx + 27}" cy="14" rx="10" ry="6" fill="#d9603f" opacity=".2"/></g>
        ${eye(-1)}${eye(1)}
        <path d="M${dx * 1.3 + 1} 0q${5 + turn * 5} 9 ${turn >= 0 ? 4 : -5} 13q-3 2 -7 0" stroke="${blend(shade, '#5a2c1a', 0.45)}" stroke-width="3" fill="none" stroke-linecap="round"/>
        ${look.beard ? look.beard(dx) : ''}${lips}${style.front}${look.hairFront ?? ''}${look.glasses ? look.glasses(dx) : ''}`;
}

const hand = ([x, y], look, r = 14) => `<circle cx="${x}" cy="${y}" r="${r}" fill="${look.skin}"/><path d="M${x - 6} ${y - 10}q8 -8 13 1" stroke="${look.shade}" stroke-width="3" fill="none" stroke-linecap="round" opacity=".6"/>`;

/**
 * pose: turn, tilt, nod, lean, step (walking phase or null), left/right (hand targets [x, y, elbow side]),
 * plus the face values of `head`. `held(point)` draws what the right hand holds, `behind(point)` the left one.
 */
function person(look, pose = {}) {
    const { step = null, lean = 0, tilt = 0, nod = 0, breath = 0, legs = true, held, behind, over } = pose;
    const left = pose.left ?? [-62, -168, 1];
    const right = pose.right ?? [62, -168, -1];
    const bob = step === null ? 0 : -Math.abs(Math.cos(step)) * 7;
    const leg = (k, colour) => {
        const phase = step === null ? null : step + k * Math.PI;
        const side = k ? 1 : -1;
        const foot = phase === null ? [side * 21, -10] : [Math.sin(phase) * 50, -10 - Math.max(0, Math.cos(phase)) * 20];
        const way = Math.sign(pose.way ?? 1);
        return `${limb([side * 17, -176], foot, 87, 87, phase === null ? -side * 0.3 : -way, colour, 38)}<path d="M${foot[0] - 17} ${foot[1] + 11}q0 -20 18 -20q${way * 4} 4 ${way * 18} 8q${way * 10} 2 ${way * 10} 12Z" fill="${look.shoe ?? '#1c1715'}"/>`;
    };
    const shoulder = [[-45, -289], [45, -289]];
    const chest = -breath * 2.2;
    const body = look.body(chest);
    return `<g transform="translate(0 ${bob})">
        ${legs ? leg(1, look.bottomDark) + leg(0, look.bottom) : ''}
        <g transform="translate(0 -176) rotate(${lean}) translate(0 176)">
            ${behind ? behind(left) : ''}
            ${pose.leftBehind ? limb(shoulder[0], left, 66, 64, left[2] ?? 1, look.topDark, 33) + hand(left, look) : ''}
            <path d="M-15 -342h30v44q-15 14 -30 0Z" fill="${look.shade}"/>
            ${body}
            <g transform="translate(0 ${-318 + chest + nod * 4}) rotate(${tilt}) translate(${(pose.turn ?? 0) * 4} -52) scale(${look.headScale ?? 1})">${head(look, pose)}</g>
            ${pose.leftBehind ? '' : limb(shoulder[0], left, 66, 64, left[2] ?? 1, look.top, 33) + hand(left, look)}
            ${over ?? ''}
            ${look.sash ?? ''}
            ${held && !pose.heldOver ? held(right) : ''}
            ${limb(shoulder[1], right, 66, 64, right[2] ?? -1, look.topDark, 33)}${hand(right, look)}
            ${held && pose.heldOver ? held(right) : ''}
        </g>
    </g>`;
}

const TORSO = 'M-57 -286Q-56 -309 -30 -311L30 -311Q56 -309 57 -286L46 -168Q0 -154 -46 -168Z';

const CAST = {
    rashed: {
        skin: '#b87a4e', shade: '#96603b', top: '#4d86b8', topDark: '#3b6c99', bottom: '#2b3448', bottomDark: '#20283a',
        body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="#4d86b8"/><path d="M18 -311Q40 -240 26 -160L46 -168L57 -286Q56 -309 30 -311Z" fill="#3b6c99" opacity=".75"/><path d="M-20 -313L0 -286L20 -313L28 -304L12 -276L0 -288L-12 -276L-28 -304Z" fill="#6ba0cd"/><path d="M0 -284V-164" stroke="#33608a" stroke-width="2.6"/>${[-262, -234, -206].map((y) => `<circle cx="0" cy="${y}" r="3" fill="#e4eef8"/>`).join('')}<path d="M16 -262h22v24q-11 7 -22 0Z" fill="#437aaa" stroke="#33608a" stroke-width="2"/><path d="M-46 -172Q0 -158 46 -172L46 -160Q0 -146 -46 -160Z" fill="#1c1715"/></g>`,
    },
    // The same man on a Friday.
    batsman: {
        skin: '#b87a4e', shade: '#96603b', top: '#fdf6e6', topDark: '#e2d6bb', bottom: '#33507a', bottomDark: '#28405f', shoe: '#f4f1ea',
        body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="#fdf6e6"/><path d="M18 -311Q40 -240 26 -160L46 -168L57 -286Q56 -309 30 -311Z" fill="#e2d6bb"/><path d="M-18 -312L0 -290L18 -312" stroke="#15803d" stroke-width="7" fill="none"/><path d="M-54 -262Q0 -248 54 -262V-246Q0 -232 -54 -246Z" fill="#15803d"/></g>`,
    },
    nila: {
        skin: '#c78d62', shade: '#a56d45', hair: 'parted', top: '#f0b429', topDark: '#cf9415', bottom: '#fdf6e6', bottomDark: '#e2d6bb', shoe: '#8a4b2c', hairFront: plait,
        body: (c) => `<path d="M-46 -200L-66 -78Q0 -60 66 -78L46 -200Z" fill="#f0b429"/><path d="M22 -200L34 -68Q54 -72 66 -78L46 -200Z" fill="#cf9415"/><path d="M-65 -88Q0 -70 65 -88" stroke="#c2562f" stroke-width="7" fill="none"/><g transform="translate(0 ${c})"><path d="M-52 -286Q-50 -309 -28 -311H28Q50 -309 52 -286L44 -180Q0 -166 -44 -180Z" fill="#f0b429"/><path d="M18 -311Q36 -240 24 -174L44 -180L52 -286Q50 -309 28 -311Z" fill="#cf9415"/><path d="M-16 -312Q0 -282 16 -312" fill="#c78d62"/><path d="M-18 -312Q0 -276 18 -312" stroke="#c2562f" stroke-width="5" fill="none"/><path d="M-50 -304Q-30 -268 -22 -150L-44 -146Q-44 -240 -56 -286Z" fill="#fdf1d3"/></g>`,
    },
    salma: {
        skin: '#bd8056', shade: '#9a633d', hair: 'parted', top: '#125a36', topDark: '#0e4529', behindHead: bun, bottom: '#1f8a55', bottomDark: '#1f8a55',
        body: (c) => `<path d="M-46 -186L-60 -6Q0 8 60 -6L46 -186Z" fill="#1f8a55"/><path d="M6 -186L14 2Q42 0 60 -6L46 -186Z" fill="#187145"/><path d="M-60 -22Q0 -8 60 -22V-6Q0 8 -60 -6Z" fill="#e8b84a"/><g transform="translate(0 ${c})"><path d="M-52 -286Q-50 -309 -28 -311H28Q50 -309 52 -286L46 -176Q0 -162 -46 -176Z" fill="#125a36"/><path d="M-16 -312Q0 -284 16 -312" fill="#bd8056"/></g>`,
        sash: '<path d="M-54 -300Q-36 -316 -14 -308Q34 -250 50 -176L46 -150Q-6 -170 -46 -176Q-52 -240 -54 -300Z" fill="#23965d"/><path d="M-14 -308Q34 -250 50 -176L46 -160Q24 -238 -26 -306Z" fill="#e8b84a"/>',
    },
    hasan: {
        skin: '#a96c45', shade: '#885235', top: '#9f3f4f', topDark: '#81303f', bottom: '#4a4038', bottomDark: '#3b332c', beard: moustache, glasses: spectacles,
        body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="#9f3f4f"/><path d="M18 -311Q40 -240 26 -160L46 -168L57 -286Q56 -309 30 -311Z" fill="#81303f"/><path d="M-22 -313L0 -278L22 -313L30 -303L6 -268H-6L-30 -303Z" fill="#fdf1d3"/><path d="M-46 -172Q0 -158 46 -172L46 -160Q0 -146 -46 -160Z" fill="#1c1715"/></g>`,
    },
    mitu: {
        skin: '#c78d62', shade: '#a56d45', hair: 'parted', headScale: 1.34, behindHead: bunches, top: '#f4f1ea', topDark: '#dbd5c6', bottom: '#f4f1ea', bottomDark: '#dbd5c6',
        body: (c) => `<path d="M-42 -200L-60 -92Q0 -76 60 -92L42 -200Z" fill="#1f5f80"/><path d="M-26 -186L-34 -84M0 -186V-80M26 -186L34 -84" stroke="#174a65" stroke-width="5"/><g transform="translate(0 ${c})"><path d="M-50 -286Q-48 -309 -28 -311H28Q48 -309 50 -286L42 -180Q0 -166 -42 -180Z" fill="#f4f1ea"/><path d="M-32 -308L-24 -240H24L32 -308L20 -311L14 -262H-14L-20 -311Z" fill="#1f5f80"/><path d="M-40 -244H40L42 -180Q0 -166 -42 -180Z" fill="#1f5f80"/></g>`,
    },
    zahid: {
        skin: '#a3683f', shade: '#82502f', top: '#e9dcc0', topDark: '#cdbd9b', bottom: '#3d4c66', bottomDark: '#303c52', beard: fullBeard('#2a1c16'),
        body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="#e9dcc0"/><path d="M18 -311Q40 -240 26 -160L46 -168L57 -286Q56 -309 30 -311Z" fill="#cdbd9b"/><path d="M-20 -313L0 -286L20 -313L28 -304L10 -276H-10L-28 -304Z" fill="#f8efdb"/></g><path d="M-28 -262H28L34 -212L50 -200L54 -92Q0 -76 -54 -92L-50 -200L-34 -212Z" fill="#c2562f"/><path d="M22 -262H28L34 -212L50 -200L54 -92L30 -86Z" fill="#9a3b1b"/><path d="M-26 -262L-36 -308M26 -262L36 -308" stroke="#9a3b1b" stroke-width="7"/><path d="M-30 -168H30V-126Q0 -116 -30 -126Z" fill="#a94724"/>`,
    },
    anwar: {
        skin: '#a9714b', shade: '#875638', hair: 'cap', hairColour: '#e9e6de', top: '#f4efe2', topDark: '#d8d0bd', bottom: '#e6dfcf', bottomDark: '#cfc7b4', shoe: '#6b4428', beard: fullBeard('#f1eee6'),
        body: (c) => `<path d="M-48 -200L-58 -84Q0 -70 58 -84L48 -200Z" fill="#f4efe2"/><path d="M22 -200L30 -76Q48 -80 58 -84L48 -200Z" fill="#d8d0bd"/><g transform="translate(0 ${c})"><path d="M-59 -284Q-58 -309 -30 -311H30Q58 -309 59 -284L50 -176Q0 -162 -50 -176Z" fill="#f4efe2"/><path d="M18 -311Q42 -240 28 -168L50 -176L59 -284Q58 -309 30 -311Z" fill="#d8d0bd"/><path d="M-17 -312Q0 -296 17 -312" stroke="#c9bfa6" stroke-width="7" fill="none"/><path d="M0 -300V-216" stroke="#c9bfa6" stroke-width="10"/>${[-286, -262, -238].map((y) => `<circle cx="0" cy="${y}" r="3.4" fill="#8f7d55"/>`).join('')}</g>`,
    },
    passer: {
        skin: '#8f5f40', shade: '#724a31', top: '#5b6b84', topDark: '#4a586f', bottom: '#333d52', bottomDark: '#283145', hairColour: '#1b1412',
        body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="#5b6b84"/><path d="M18 -311Q40 -240 26 -160L46 -168L57 -286Q56 -309 30 -311Z" fill="#4a586f"/><path d="M-16 -312Q0 -292 16 -312" stroke="#3b475c" stroke-width="6" fill="none"/></g>`,
    },
};

/** Shoulder bag of the office worker: strap in front, bag at the hip. */
const satchel = `<path d="M34 -308Q0 -240 -50 -176" stroke="#5b3a22" stroke-width="9" fill="none"/><path d="M-84 -190h56q8 0 8 8v46q0 10 -10 10h-52q-10 0 -10 -10v-46q0 -8 8 -8Z" fill="#7a4a24"/><path d="M-92 -182h72l-6 26q-30 12 -60 0Z" fill="#8f5a2e"/><path d="M-61 -162h12v12h-12Z" fill="#e8c98a"/>`;

/** Umbrella in a hand; the canopy covers the head. */
const umbrella = (colour, dark, lean = 0) => ([x, y]) => `<g transform="translate(${x} ${y}) rotate(${lean})"><path d="M0 26V-262" stroke="#2a2320" stroke-width="7" stroke-linecap="round"/><path d="M0 26q0 18 14 16" stroke="#2a2320" stroke-width="8" fill="none" stroke-linecap="round"/><path d="M-168 -206Q-150 -324 0 -330Q150 -324 168 -206Q140 -226 112 -206Q84 -226 56 -206Q28 -226 0 -206Q-28 -226 -56 -206Q-84 -226 -112 -206Q-140 -226 -168 -206Z" fill="${colour}"/><path d="M0 -330Q150 -324 168 -206Q140 -226 112 -206Q96 -300 0 -330Z" fill="${dark}"/><path d="M0 -330Q-54 -290 -56 -206M0 -330Q54 -290 56 -206" stroke="${dark}" stroke-width="3" fill="none"/><path d="M0 -344v16" stroke="#2a2320" stroke-width="6" stroke-linecap="round"/></g>`;

const phone = ([x, y], tilt = 12) => `<g transform="translate(${x} ${y}) rotate(${tilt})"><path d="M-10 -34h20q5 0 5 5v52q0 5 -5 5h-20q-5 0 -5 -5v-52q0 -5 5 -5Z" fill="#111a2b"/><path d="M-10 -29h20v46h-20Z" fill="#2f4669"/></g>`;

/** Eyes, breath and voice every shot needs. */
const alive = (t, seed, extra = {}) => ({ breath: breathe(t + seed), blink: blinks(t, seed), ...extra });
const walk = (t, pace = 6.4) => ({ step: t * pace, left: [-40 + Math.sin(t * pace) * 32, -176, 1], right: [44 - Math.sin(t * pace) * 32, -176, -1] });
const rucksack = '<path d="M-36 -306Q-44 -260 -38 -200M36 -306Q44 -260 38 -200" stroke="#1f5f80" stroke-width="13" fill="none" stroke-linecap="round"/>';
