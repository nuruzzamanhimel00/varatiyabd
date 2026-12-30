/* Scenes 2b to 9; see scenes.js for the first ones and the lane they share. */

const sky = (stops) => {
    const [fill, def] = gradient(stops);
    return `${def}<path d="M-400 -300H2320V1380H-400Z" fill="${fill}"/>`;
};
const cloud = (x, y, s, o = 0.8) => `<path transform="translate(${x} ${y}) scale(${s})" d="M-90 20q-40 0 -40 -30t44 -30q10 -44 58 -40q34 -30 70 2q50 -6 52 38q34 6 30 32t-40 28Z" fill="#fff" opacity="${o}"/>`;
const tree = (x, y, s, sway = 0) => at(x, y, `<path d="M-10 0q6 -70 0 -120h22q-4 60 4 120Z" fill="#6a4527"/><g transform="rotate(${sway})"><circle cx="0" cy="-170" r="72" fill="#2f8f4e"/><circle cx="-50" cy="-130" r="50" fill="#2a8046"/><circle cx="54" cy="-134" r="54" fill="#37a05a"/><circle cx="20" cy="-205" r="42" fill="#46b069"/></g>`, s);

/** The field on a Friday afternoon. `hit` is when the bat meets the ball. */
function field(t, cam, hit, colours = {}) {
    const swing = during(t, hit - 0.16, hit + 0.12);
    const back = during(t, hit - 1.1, hit - 0.5) * (1 - swing);
    const flown = t - hit;
    const bowled = clamp((t - hit + 0.75) / 0.75);
    const bx = 1180;
    const ball = flown < 0 ? [mix(560, bx - 52, bowled), 850 - Math.sin(bowled * Math.PI) * 150 + bowled * 40] : [bx - 52 - flown * 620, 880 - flown * 760 + flown * flown * 210];
    const angle = mix(mix(18, -140, back), 100, swing);
    const bat = ([x, y]) => `<g transform="translate(${x} ${y}) rotate(${angle})"><path d="M-6 -20h12v52h-12Z" fill="#1c1715"/><path d="M-15 30h30v112q0 14 -15 14t-15 -14Z" fill="#e8c98a"/><path d="M4 32h11v108q0 12 -11 14Z" fill="#cfa866"/></g>`;
    const cheer = during(t, hit + 0.25, hit + 0.6);
    const hands = [mix(mix(-34, 40, back), -78, swing), mix(mix(-196, -262, back), -262, swing)];
    const batter = person(CAST.batsman, alive(t, 3, {
        turn: -0.7, lean: mix(6, -9, swing), tilt: mix(3, -7, cheer), gaze: [-0.8, -0.5 * cheer], lid: 0.12, raise: cheer, smile: mix(0.35, 1, cheer), mouth: cheer * 0.7, brow: -0.1,
        left: [hands[0] - 10, hands[1] + 4, 1], right: [hands[0] + 14, hands[1] - 6, -1], held: bat,
    }));
    const boy = (x, y, s, look, phase, lift) => at(x, y, person(look, { ...alive(t, x), step: lift ? null : t * 7 + phase, turn: x < bx ? 0.6 : -0.6, smile: 0.8, mouth: lift * 0.5, left: lift ? [-104, mix(-180, -396, lift), lift > 0.4 ? -1 : 1] : [-54, -210, 1], right: lift ? [104, mix(-180, -396, lift), lift > 0.4 ? 1 : -1] : [54, -210, -1] }), s);
    const kid = { ...CAST.passer, headScale: 1.12, top: '#c94b6a', topDark: '#9f2f4d', body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="#c94b6a"/></g>` };
    const kid2 = { ...kid, top: '#3d8db5', topDark: '#1f5f80', body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="#3d8db5"/></g>` };
    return `${sky([[0, colours.top ?? '#5fb0e6'], [0.55, colours.low ?? '#ffe6b8'], [1, '#ffe6b8']])}
        ${cam.layer(`<circle cx="1500" cy="250" r="78" fill="#fff3cf"/><circle cx="1500" cy="250" r="150" fill="#fff3cf" opacity=".3"/>${cloud(420 + t * 9, 200, 1.1)}${cloud(1050 + t * 6, 130, 0.8, 0.6)}${many(12, (i) => `<path d="M${i * 175 - 100} 660v${-120 - rnd(i, 61) * 190}h${110 + rnd(i, 62) * 50}v400Z" fill="${['#c79a86', '#a9b9cf', '#d8b98d'][i % 3]}" opacity=".75"/>`)}`, 0.4)}
        ${cam.layer(`<path d="M-300 640Q960 590 2300 640V1500H-300Z" fill="#6bb35a"/>${tree(140, 690, 1.25, Math.sin(t) * 1.2)}${tree(1720, 680, 1.4, Math.sin(t + 1) * 1.2)}${tree(1480, 660, 0.9, Math.sin(t + 2))}
            <path d="M-300 780Q960 720 2300 780V1500H-300Z" fill="#7cc267"/><path d="M420 880L1360 860L1500 1010L360 1040Z" fill="#dcc48d"/>
            ${boy(760, 800, 0.62, kid2, 1, cheer)}${boy(520, 960, 0.86, kid, 0, during(t, hit + 0.5, hit + 0.9))}
            ${at(1300, 960, '<path d="M-26 0v-120h8v120ZM-4 0v-120h8v120ZM18 0v-120h8v120Z" fill="#fdf1d3"/>', 1)}
            ${at(bx, 985, batter, 1.12)}
            <circle cx="${ball[0]}" cy="${ball[1]}" r="12" fill="#c2321f"/>`)}`;
}

/** Bus terminal, forenoon. */
function terminal(t, cam, front) {
    const leave = during(t, 2.4, 7) * 900;
    const bus = `<g transform="translate(${Math.sin(t * 23) * 0.8 - leave} ${Math.sin(t * 31) * 0.8})"><path d="M0 -330q0 -34 34 -34h690q46 0 52 46l18 128v130h-794Z" fill="#c2562f"/><path d="M0 -150h794v52h-794Z" fill="#fdf1d3"/><path d="M0 -126h794v12h-794Z" fill="#15803d"/>${many(6, (i) => `<path d="M${30 + i * 106} -324h92v110h-92Z" fill="#24364f"/><path d="M${38 + i * 106} -316h30l-22 94h-8Z" fill="#fff" opacity=".12"/>`)}<path d="M678 -324h52q18 0 22 18l14 92h-88Z" fill="#24364f"/><path d="M200 -364h330v-34h-330Z" fill="#8a3b1f"/>${txt(365, -372, 'ঢাকা', 30, { fill: '#fff3cf', w: 700, anchor: 'middle' })}${txt(390, -112, '', 20)}${[150, 640].map((x) => `<circle cx="${x}" cy="-52" r="56" fill="#0b1220"/><circle cx="${x}" cy="-52" r="26" fill="#94a3b8"/>`).join('')}<path d="M780 -120h16v26h-16Z" fill="#ffd27a"/></g>`;
    const arrow = (x, y, label, colour, right, seed) => `<g transform="translate(${x} ${y}) rotate(${(rnd(seed) - 0.5) * 4})"><path d="${right ? 'M-140 -34h250l40 34l-40 34h-250Z' : 'M140 -34h-250l-40 34l40 34h250Z'}" fill="${colour}"/>${txt(0, 13, label, 38, { fill: '#fff', w: 700, anchor: 'middle' })}</g>`;
    const crowd = many(6, (i) => at(((i * 390 + t * (i % 2 ? 60 : -55) + 2400) % 2400) - 200, 838, person({ ...CAST.passer, ...[{ top: '#7d8fab', topDark: '#64748b' }, { top: '#a98774', topDark: '#8a6b5a' }][i % 2], body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="${['#7d8fab', '#a98774'][i % 2]}"/></g>` }, { ...walk(t + i, 5.4), turn: i % 2 ? 0.8 : -0.8, way: i % 2 ? 1 : -1 }), 0.72));
    return `${sky([[0, '#9cc3dc'], [1, '#f6e3c0']])}
        ${cam.layer(many(9, (i) => `<path d="M${i * 230 - 150} 800v${-280 - rnd(i, 71) * 260}h${150 + rnd(i, 72) * 60}v700Z" fill="#a9b6c6" opacity=".7"/>`), 0.4)}
        ${cam.layer(`<path d="M-400 800H2400V1500H-400Z" fill="#9a9488"/><path d="M-400 800H2400v14H-400Z" fill="#827c70"/>
            <path d="M-300 250H1000v36H-300Z" fill="#3b5570"/><path d="M-300 286H1000l-40 40H-260Z" fill="#2c4159"/>${[-60, 420, 900].map((x) => `<path d="M${x} 320h22v490h-22Z" fill="#4b6580"/>`).join('')}
            <g opacity=".85">${crowd}</g>${at(60, 860, bus)}
            <path d="M1500 180h20v660h-20Z" fill="#4b5563"/>${arrow(1512, 236, 'মিরপুর', '#15803d', true, 1)}${arrow(1506, 322, 'যাত্রাবাড়ী', '#1f5f80', false, 2)}${arrow(1514, 408, 'উত্তরা', '#9a3b1b', true, 3)}${arrow(1504, 494, 'ফার্মগেট', '#7a4a24', false, 4)}
            ${front}`)}`;
}

/** The flat the family lives in: evening, one lamp over the table. */
function dining(t, cam, people, table) {
    const swing = Math.sin(t * 0.9) * 1.4;
    const [light, def] = gradient([[0, '#ffe3a1', 0.75], [0.45, '#ffc873', 0.22], [1, '#ffb84d', 0]], '', 'radial');
    return `${def}<path d="M0 0H1920V1080H0Z" fill="#7b5a52"/>
        ${cam.layer(`<path d="M-300 -200H2200V1300H-300Z" fill="#8a6558"/>${many(16, (i) => `<path d="M${-200 + i * 150} -200v1000" stroke="#7d5a4f" stroke-width="5"/>`)}<path d="M-300 800H2200V1300H-300Z" fill="#5d433d"/>
            <path d="M180 130h380v400h-380Z" fill="#4c3630"/><path d="M200 150h340v360h-340Z" fill="#16243d"/>${many(9, (i) => `<path d="M${216 + rnd(i, 81) * 290} ${290 + rnd(i, 82) * 180}h18v22h-18Z" fill="#ffd27a" opacity=".8"/>`)}<path d="M370 150v360M200 330h340" stroke="#4c3630" stroke-width="12"/><path d="M160 120h120q-10 210 -60 410h-60ZM580 120h-120q10 210 60 410h60Z" fill="#c2562f"/>
            <path d="M1330 210h360v20h-360Z" fill="#4c3630"/>${['#c94b6a', '#e8c98a', '#3d8db5', '#2f8f5b', '#c94b6a'].map((c, i) => `<path d="M${1356 + i * 34} ${120 + (i % 2) * 14}h26v${90 - (i % 2) * 14}h-26Z" fill="${c}"/>`).join('')}<path d="M1580 210q-34 -60 10 -76q44 16 10 76Z" fill="#2f8f5b"/>
            <path d="M1400 330h220v170h-220Z" fill="#e8c98a"/><path d="M1414 344h192v142h-192Z" fill="#9cc3dc"/><path d="M1414 486v-40q50 -50 96 -10t96 -26v76Z" fill="#6bb35a"/><circle cx="1560" cy="382" r="18" fill="#fff3cf"/>`, 0.7)}
        ${cam.layer(`${people}<path d="M160 850H1760l90 330H70Z" fill="#8a5a34"/><path d="M160 850H1760l6 24H154Z" fill="#a8703f"/>${table}
            <g transform="translate(960 -60) rotate(${swing})"><path d="M0 -200V210" stroke="#1c1715" stroke-width="6"/><path d="M-110 290q10 -84 110 -84t110 84Z" fill="#15803d"/><path d="M-110 290h220v12h-220Z" fill="#0e5a2c"/><ellipse cx="0" cy="304" rx="54" ry="13" fill="#fff3cf"/></g><circle cx="960" cy="300" r="760" fill="${light}"/>`)}`;
}

/** Row of shops with one closed shutter in the middle. `open` lifts it. */
function bazaar(t, cam, front, { open = 0, day = 0 } = {}) {
    const slats = many(15, (i) => `<path d="M0 ${i * 32}h470v29h-470Z" fill="${i % 2 ? '#7e8b9e' : '#8b98ab'}"/>`);
    const clip = uid('shutter');
    const stall = (x, w, awning, stripe, name, wares) => `<path d="M${x} 300h${w}v580h${-w}Z" fill="#4b3a44"/><path d="M${x + 20} 400h${w - 40}v480h${40 - w}Z" fill="#ffcf82"/>${wares}<path d="M${x - 14} 340h${w + 28}l-22 74h${-w + 16}Z" fill="${awning}"/>${many(Math.floor(w / 80), (i) => `<path d="M${x + 14 + i * 80} 340h38l-6 74h-38Z" fill="${stripe}"/>`)}<path d="M${x + 10} 250h${w - 20}v76h${20 - w}Z" fill="#0b1f3a"/>${txt(x + w / 2, 304, name, 42, { fill: '#fcd34d', w: 700, anchor: 'middle' })}`;
    const shelf = (x, w, y, seed) => `<path d="M${x} ${y}h${w}v10h${-w}Z" fill="#7a4a24"/>${many(Math.floor(w / 46), (i) => `<path d="M${x + 8 + i * 46} ${y}v${-34 - rnd(i, seed) * 30}h34V${y}Z" fill="${['#c94b6a', '#3d8db5', '#2f8f5b', '#e58a4a', '#f3ead2'][Math.floor(rnd(i, seed + 1) * 5)]}"/>`)}`;
    return `${sky(day ? [[0, '#6fb4e0'], [1, '#ffe2b0']] : [[0, '#1a2850'], [1, '#a0647a']])}
        ${cam.layer(`<path d="M-300 120H2300V900H-300Z" fill="${day ? '#c9a58c' : '#5c4a63'}"/><path d="M-300 100H2300v36H-300Z" fill="${day ? '#a5806a' : '#40324a'}"/>
            ${stall(60, 470, '#c2562f', '#fdf1d3', 'চায়ের দোকান', `${shelf(90, 410, 560, 91)}${shelf(90, 410, 680, 93)}<path d="M80 740h430v140h-430Z" fill="#7a4a24"/><path d="M150 740v-46q0 -26 40 -26t40 26v46Z" fill="#94a3b8"/><path d="M190 660q-12 -20 0 -40t0 -36" stroke="#fff" stroke-width="6" fill="none" opacity=".4"/>`)}
            ${stall(1380, 480, '#1f5f80', '#fdf1d3', 'মুদি দোকান', `${shelf(1410, 420, 540, 95)}${shelf(1410, 420, 650, 97)}<path d="M1400 740h440v140h-440Z" fill="#6b4428"/>${many(4, (i) => `<ellipse cx="${1460 + i * 104}" cy="742" rx="44" ry="18" fill="${['#e8c98a', '#c2562f', '#6bb35a', '#fcd34d'][i]}"/>`)}`)}
            <path d="M690 250h530v630h-530Z" fill="${day ? '#8c6f5e' : '#372c40'}"/><path d="M720 400h470v480h-470Z" fill="#ffcf82"/>${open > 0 ? `${shelf(750, 410, 590, 98)}${shelf(750, 410, 710, 99)}<path d="M740 770h430v110h-430Z" fill="#c2562f"/>` : ''}
            <clipPath id="${clip}"><path d="M0 0h470v480h-470Z"/></clipPath><g transform="translate(720 400)" clip-path="url(#${clip})"><g transform="translate(0 ${-440 * open})">${slats}<path d="M200 440h70v18h-70Z" fill="#2c3548"/></g></g><path d="M706 366h498v40h-498Z" fill="#2c3548"/>
            <path d="M700 270h510v80h-510Z" fill="${open > 0.5 ? '#15803d' : '#64748b'}"/>${open > 0.5 ? txt(955, 326, 'জাহিদ স্টোর', 46, { fill: '#fff', w: 700, anchor: 'middle' }) : ''}
            <path d="M-300 880H2300V1500H-300Z" fill="${day ? '#b5a894' : '#3a3548'}"/><path d="M-300 880H2300v14H-300Z" fill="${day ? '#978a77' : '#4d475e'}"/>
            ${front}`)}`;
}

/** Inside the family's new flat: bare, sunny. */
function newHome(cam, front) {
    const [beam, def] = gradient([[0, '#fff3cf', 0.75], [1, '#fff3cf', 0]], 'x1="0" x2="1" y2="1"');
    return `${def}${cam.layer(`<path d="M-300 -200H2200V1300H-300Z" fill="#f2dfbd"/><path d="M-300 800H2200V1300H-300Z" fill="#c99561"/>${many(9, (i) => `<path d="M${-300 + i * 300} 800l-120 500" stroke="#b07f4c" stroke-width="4"/>`)}<path d="M-300 780H2200v24H-300Z" fill="#fff7e6"/>
        <path d="M250 150h470v470h-470Z" fill="#fff"/><path d="M270 170h430v430h-430Z" fill="#9fd3f2"/><path d="M270 600v-90q90 -70 200 -20t230 -30v140Z" fill="#6bb35a"/>${cloud(500, 270, 0.6)}<path d="M485 170v430M270 385h430" stroke="#fff" stroke-width="16"/><path d="M230 130h110q-6 260 -40 520h-70ZM740 130h-110q6 260 40 520h70Z" fill="#fcd34d" opacity=".85"/>
        <path d="M1420 180h330v620h-330Z" fill="#7a4a24"/><path d="M1440 200h290v600h-290Z" fill="#d9f0dd"/><path d="M1440 800v-180q70 -50 140 -10t150 -30v220Z" fill="#6bb35a"/>
        <path d="M270 170h430l900 1000H900Z" fill="${beam}"/>${front}`)}`;
}

const carton = (x, y, s, tilt = 0) => at(x, y, '<path d="M-70 -100h140v100h-140Z" fill="#a8703a"/><path d="M-70 -100h140v22h-140Z" fill="#8a5829"/><path d="M-14 -100h28v44h-28Z" fill="#fdf1d3"/>', s, tilt);
const trunk = '<path d="M-74 -86h148q12 0 12 12v62q0 12 -12 12h-148q-12 0 -12 -12v-62q0 -12 12 -12Z" fill="#1f5f80"/><path d="M-86 -56h172" stroke="#174a65" stroke-width="6"/><path d="M-14 -64h28v20h-28Z" fill="#e8c98a"/><path d="M-26 -86q0 -22 26 -22t26 22" stroke="#174a65" stroke-width="9" fill="none"/>';

/** A person beside a phone, on a colour of their own. */
function besideScreen(t, length, look, pose, screen, [wall, shape], right = false) {
    const inn = during(t, 0, 0.7);
    const out = during(t, length - 0.4, length);
    const px = right ? 620 : 1300;
    const cx = right ? 1330 : 600;
    const side = right ? -1 : 1;
    return `<path d="M0 0H1920V1080H0Z" fill="${wall}"/><circle cx="${cx}" cy="640" r="${430 + Math.sin(t) * 8}" fill="${shape}"/>
        ${at(cx - side * (1 - inn) * 260, 1390, person(look, { legs: false, ...pose }), 2.25)}
        ${at(px + side * ((1 - inn) * 700 + out * 60), 462 + Math.sin(t * 1.3) * 5, screen, 0.97, side * 2.5)}`;
}
/** Bust holding a phone low, looking at it. */
const reading = (t, seed, side = 1, extra = {}) => alive(t, seed, {
    turn: 0.45 * side, tilt: 3 * side, gaze: [0.5 * side, 0.75], lid: 0.34, smile: 0.55, brow: -0.1,
    left: [-14, -226, 1], right: [40, -222, -1], heldOver: true, held: (p) => phone([p[0] - 14, p[1] - 14], 8), ...extra,
});

Object.assign(SCENES, {
    s2b({ t, length, lines }) {
        const turn = lines['204'].start - 0.5;
        if (t < turn) {
            const cam = camera(t, [[0, 960, 560, 1.05], [turn, 1000, 590, 1.22]]);
            return `${field(t, cam, lines['203'].start + 1)}${vignette(0.3)}${fade(t, 99, 0.6)}<path d="M0 0H1920V1080H0Z" fill="#fff7e6" opacity="${during(t, turn - 0.35, turn)}"/>`;
        }
        // The month on the wall: every Friday gone.
        const since = t - turn;
        const cell = 150;
        const names = ['শনি', 'রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র'];
        const days = many(30, (i) => {
            const c = i % 7;
            const y = 330 + Math.floor(i / 7) * 122;
            const x = c * cell + cell / 2;
            const friday = c === 6;
            const cross = clamp((since - 0.9 - Math.floor(i / 7) * 0.62) / 0.24);
            return `${friday ? `<rect x="${x - 60}" y="${y - 52}" width="120" height="104" rx="16" fill="#fde2dc"/>` : ''}${txt(x, y + 18, bangla(i + 1), 50, { w: friday ? 700 : 500, fill: friday ? '#b3271e' : '#334155', anchor: 'middle' })}${friday && cross > 0 ? `<path d="M${x - 46} ${y - 40}l${92 * clamp(cross * 2)} ${80 * clamp(cross * 2)}${cross > 0.5 ? `M${x + 46} ${y - 40}l${-92 * (cross * 2 - 1)} ${80 * (cross * 2 - 1)}` : ''}" stroke="#23408e" stroke-width="11" stroke-linecap="round"/>` : ''}`;
        });
        const cam = camera(since, [[0, 960, 540, 1.02], [length - turn, 1040, 560, 1.12]]);
        return `<path d="M0 0H1920V1080H0Z" fill="#8093a8"/>${cam.layer(`<path d="M-300 -200H2200V1300H-300Z" fill="#8597ab"/><path d="M1180 -200H2200V1300H1500Z" fill="#7a8ca1"/>
            <g transform="translate(435 60) rotate(-1)"><path d="M14 20h1050v920h-1050Z" fill="#1c2940" opacity=".3"/><path d="M0 0h1050v920h-1050Z" fill="#fffaf0"/><path d="M0 0h1050v150h-1050Z" fill="#15803d"/>${txt(525, 98, 'এই মাস', 66, { fill: '#fff', w: 700, anchor: 'middle' })}<circle cx="525" cy="-6" r="13" fill="#1c1715"/>${names.map((n, i) => txt(i * cell + cell / 2, 228, n, 36, { w: 700, fill: i === 6 ? '#b3271e' : MUTED, anchor: 'middle' })).join('')}${days}</g>`)}
            ${vignette(0.45)}<path d="M0 0H1920V1080H0Z" fill="#fff7e6" opacity="${1 - during(since, 0, 0.35)}"/>${fade(t, length, 0.01, 0.5)}`;
    },

    s3({ t, length, lines, voice }) {
        const [lookUp, call, again] = [lines['302'].start, lines['303'].start - 0.7, lines['304'].start - 0.5];
        if (t < again) {
            const cam = camera(t, [[0, 900, 560, 1.02], [lookUp - 0.6, 1020, 560, 1.12], [lookUp + 0.9, 1270, 480, 1.5], [call - 0.3, 1270, 480, 1.56], [call + 0.7, 1190, 560, 2.05], [again, 1190, 555, 2.14]]);
            const come = clamp(t / 3.2);
            const x = mix(420, 1190, 1 - (1 - come) ** 1.5);
            const up = during(t, lookUp - 0.5, lookUp + 0.3) * (1 - during(t, call - 0.4, call + 0.2));
            const talk = during(t, call - 0.2, call + 0.5);
            const say = voice('nila');
            const pose = alive(t, 12, {
                step: come < 1 ? t * 6.2 : null, turn: mix(0.6, 0.15, talk), tilt: up * 5 - talk * 5, gaze: [mix(mix(0.3, 0.7, up), Math.sin(t * 0.8) * 0.4, talk), mix(0.1, -0.7, up)], lid: 0.12, raise: up * 0.8 + 0.2, brow: mix(0.35, 0.65, up),
                smile: mix(-0.15, say > 0.05 ? 0.35 : 0.45, talk), mouth: say, left: [-58, -178, 1], right: [mix(58, 60, talk), mix(-180, -350, talk), mix(-1, 1, talk > 0.5 ? 1 : 0)], held: (p) => (talk > 0.3 ? phone(p, 14) : ''), heldOver: true, over: rucksack,
            });
            const front = `${come < 1 ? at(x - 92, 1010 - Math.abs(Math.cos(t * 6.2)) * 5, trunk, 0.95) : at(x - 128, 1030, trunk, 0.95)}${at(x, 1030, person(CAST.nila, pose), 1.2)}`;
            return `${terminal(t, cam, front)}${vignette(0.35)}${fade(t, 99, 0.6)}<path d="M0 0H1920V1080H0Z" fill="#050a14" opacity="${during(t, again - 0.3, again)}"/>`;
        }
        const s = t - again;
        const cam = camera(s, [[0, 1130, 560, 1.4], [length - again, 1160, 540, 1.56]]);
        const pose = alive(t, 14, { turn: 0.95, tilt: -4, gaze: [mix(0.6, 1, Math.sin(s * 2.4) * 0.5 + 0.5), -0.25], lid: 0.2, brow: 0.6, smile: -0.35, left: [-58, -178, 1], right: [48, mix(-250, -196, during(s, 0.2, 1)), -1], held: (p) => phone(p, 24), heldOver: true, over: rucksack });
        return `${lane(t, cam, { wash: 1, wet: 0.5, front: `${at(830, 1052, trunk, 1.1)}${at(970, 1052, person(CAST.nila, pose), 1.38)}` })}${rain(t, 0.45, 100)}${vignette()}<path d="M0 0H1920V1080H0Z" fill="#050a14" opacity="${1 - during(s, 0, 0.3)}"/>${fade(t, length, 0.01, 0.6)}`;
    },

    s4a({ t, length, lines, voice }) {
        const [a, b, c, d] = ['401', '402', '403', '404'].map((id) => lines[id]);
        const cam = camera(t, [[0, 960, 560, 1.03], [a.start + 0.6, 800, 560, 1.32], [b.start - 0.4, 820, 560, 1.36], [b.start + 0.4, 1130, 560, 1.36], [c.start - 0.5, 1130, 560, 1.38], [c.start + 0.3, 970, 610, 1.62], [d.start - 0.4, 970, 610, 1.68], [d.start + 1.1, 960, 930, 2.05], [length, 960, 940, 2.3]]);
        const [sa, ha, mi] = ['salma', 'hasan', 'mitu'].map(voice);
        const asking = during(t, c.start - 0.3, c.start + 0.2);
        const people = `
            ${at(560, 1190, person(CAST.salma, alive(t, 21, { legs: false, turn: mix(0.5, 0.35, asking), tilt: Math.sin(t * 2.2) * 2 * (sa > 0.05 ? 1 : 0.2), gaze: [0.7, mix(0.45, 0.2, asking)], lid: 0.22, brow: 0.3, raise: sa * 0.8, smile: mix(-0.1, 0.3, asking), mouth: sa, left: [-46, -190, 1], right: [66 + Math.sin(t * 3) * 8 * (sa > 0.05 ? 1 : 0), -218 - sa * 26, -1] })), 1.75)}
            ${at(1370, 1190, person(CAST.hasan, alive(t, 22, { legs: false, turn: mix(-0.5, -0.4, asking), tilt: -2 - ha * 3, gaze: [-0.7, mix(0.55, 0.25, asking)], lid: 0.3, brow: 0.4, smile: mix(-0.35, 0.25, asking), mouth: ha, left: [-60, -206 - ha * 14, 1], right: [40, -186, -1] })), 1.75)}
            ${at(965, 1150, person(CAST.mitu, alive(t, 23, { legs: false, turn: mix(mix(-0.5, 0.5, during(t, b.start - 0.2, b.start + 0.2)), -0.2, asking), tilt: asking * 7, gaze: [mix(t < b.start ? -0.6 : 0.6, 0, asking), -0.2], lid: 0.05, raise: 0.5 + asking * 0.5, brow: asking * 0.4, smile: 0.35, mouth: mi, left: [-30, -188, 1], right: [30, -188, -1] })), 1.35)}`;
        const beat = (i) => 1 + Math.sin(clamp((t - d.start - 0.6 - i * 0.35) / 0.5) * Math.PI) * 0.35;
        const mark = (y, i) => `<g transform="translate(150 ${y - 9}) scale(${beat(i)})">${txt(0, 11, '?', 36, { w: 700, fill: '#b3271e', anchor: 'middle' })}</g>`;
        const table = `<g transform="translate(960 965)"><g transform="rotate(-1.5)"><path d="M-206 -84h412l24 180h-460Z" fill="#1c1715" opacity=".25"/><path d="M-200 -92H0V84H-218ZM0 -92H200L218 84H0Z" fill="#fffaf0"/><path d="M0 -92V84" stroke="#d8cdb4" stroke-width="5"/>${many(5, (i) => `<path d="M${-196 - i * 3} ${-58 + i * 32}H-12M12 ${-58 + i * 32}H${196 + i * 3}" stroke="#bcd3e6" stroke-width="2"/>`)}
            <g transform="translate(-196 0)">${txt(10, -64, 'ভাড়া', 27, { fill: '#23408e' })}${txt(176, -64, '১৮,০০০', 27, { fill: '#23408e', w: 700, anchor: 'end' })}${txt(6, -31, 'অগ্রিম', 27, { fill: '#23408e' })}${mark(-31, 0)}${txt(3, 1, 'সার্ভিস চার্জ', 25, { fill: '#23408e' })}${mark(1, 1)}</g>${txt(24, -62, 'স্কুল কত দূর', 27, { fill: '#23408e' })}<g transform="translate(16 -62)">${`<g transform="translate(160 -9) scale(${beat(2)})">${txt(0, 11, '?', 36, { w: 700, fill: '#b3271e', anchor: 'middle' })}</g>`}</g></g>
            <path d="M60 30l120 -46l8 10l-122 48l-16 0Z" fill="#c2562f"/></g>
            ${at(1330, 960, '<path d="M-40 -56h80l-8 56h-64Z" fill="#e9f4fb" opacity=".9"/><path d="M-36 -40h72l-6 40h-60Z" fill="#b4622d"/><path d="M-6 -64q-10 -16 0 -30t0 -28" stroke="#fff" stroke-width="5" fill="none" opacity=".45"/>')}${at(600, 965, '<path d="M-60 -20h120l-14 20h-92Z" fill="#f4f1ea"/><ellipse cx="0" cy="-22" rx="60" ry="14" fill="#f4f1ea"/><path d="M-34 -28h30v10h-30ZM4 -32h30v10h-30Z" fill="#d9a05b"/>')}`;
        return `${dining(t, cam, people, table)}${vignette(0.6)}${fade(t, length, 0.6, 0.5)}`;
    },

    s4b({ t, length, lines, voice }) {
        const ask = lines['407'].start;
        const cam = camera(t, [[0, 960, 540, 1.02], [ask - 0.8, 960, 570, 1.2], [ask + 0.3, 930, 600, 1.62], [length, 940, 600, 1.72]]);
        const say = voice('zahid');
        const k = during(t, ask - 0.7, ask);
        const zahid = person(CAST.zahid, alive(t, 31, { turn: mix(0.5, 0.75 * Math.sin(t * 0.9 + 1), k), tilt: mix(-5, 2, k), gaze: [mix(0.3, 0.6 * Math.sin(t * 0.9 + 1), k), mix(-0.55, 0.05, k)], lid: 0.14, raise: mix(0.2, 0.9, k), brow: mix(0.3, 0.45, k), smile: mix(0.1, 0.4, k), mouth: say, left: [-60, mix(-190, -214 - say * 30, k), 1], right: [mix(60, 92, k), mix(-190, -236 - Math.sin(t * 4) * 12, k), -1] }));
        const pass = (from, speed, look, y, s, i) => at(from + t * speed, y, person(look, { ...walk(t + i, 6), turn: Math.sign(speed) * 0.85, way: Math.sign(speed), smile: 0, lid: 0.35 }), s);
        const front = `<g opacity=".9">${pass(-250, 190, CAST.passer, 925, 1.02, 1)}${pass(2150, -170, { ...CAST.passer, top: '#7a6a8c', topDark: '#61536f', body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="#7a6a8c"/></g>` }, 930, 1.02, 2)}</g>${at(950, 1010, zahid, 1.28)}${pass(-900, 260, { ...CAST.passer, top: '#33415c', topDark: '#283449', body: (c) => `<g transform="translate(0 ${c})"><path d="${TORSO}" fill="#33415c"/></g>` }, 1130, 1.6, 3)}`;
        return `${bazaar(t, cam, front)}${vignette(0.5)}${fade(t, length, 0.5, 0.5)}`;
    },

    s5({ t, length, lines, voice }) {
        const wall = lines['502'].end + 0.45;
        if (t < wall) {
            // Every window lit but one flat.
            const cam = camera(t, [[0, 960, 560, 1], [lines['502'].start - 0.3, 960, 520, 1.12], [wall, 960, 470, 1.75]]);
            const flat = (x, y, w, h) => `<path d="M${x - 8} ${y - 8}h${w + 16}v${h + 16}h${-w - 16}Z" fill="#33416a"/><path d="M${x} ${y}h${w}v${h}h${-w}Z" fill="#0b1326"/><path d="M${x + w / 3} ${y}v${h}M${x + (2 * w) / 3} ${y}v${h}" stroke="#33416a" stroke-width="7"/><path d="M${x - 30} ${y + h - 46}h${w + 60}v72h${-w - 60}Z" fill="#33416a"/>${many(14, (i) => `<path d="M${x - 20 + i * ((w + 40) / 13)} ${y + h - 40}v60" stroke="#8d9cc7" stroke-width="5"/>`)}`;
            const building = `${block({ x: 520, y: 960, w: 880, h: 900, wall: '#6a78a6', dark: '#33416a', seed: 3, lit: 1, cols: 6 })}<path d="M810 378h300v196h-300Z" fill="#6a78a6"/>${flat(840, 392, 240, 120)}<g transform="translate(960 560)"><rect x="-62" y="-27" width="124" height="50" rx="8" fill="#f59e0b"/>${txt(0, 10, 'টু-লেট', 34, { w: 700, anchor: 'middle' })}</g>`;
            return `${sky([[0, '#101c3a'], [0.7, '#33406f'], [1, '#8a5f6d']])}${cam.layer(many(10, (i) => `<path d="M${i * 210 - 120} 1000v${-300 - rnd(i, 31) * 300}h${150 + rnd(i, 32) * 50}v800Z" fill="#26365c"/>`), 0.4)}${cam.layer(`${block({ x: 60, y: 960, w: 400, h: 620, wall: '#8a5f6d', dark: '#573a50', seed: 12, lit: 0.85, cols: 3 })}${block({ x: 1470, y: 960, w: 400, h: 720, wall: '#4f6a7e', dark: '#2d4257', seed: 18, lit: 0.85, cols: 3, t, line: true })}${building}<path d="M-300 960H2300V1500H-300Z" fill="#1b2740"/>${cables(-60, 640, 560, 560, 7)}${cables(1380, 600, 2000, 660, 7, 9)}`)}${rain(t, 0.5, 120)}${vignette()}${fade(t, 99, 0.6)}<path d="M0 0H1920V1080H0Z" fill="#050a14" opacity="${during(t, wall - 0.3, wall)}"/>`;
        }
        const s = t - wall;
        const parade = lines['504'].start - 0.9;
        const cam = camera(t, [[wall, 1190, 540, 1.62], [parade - 0.3, 1180, 545, 1.7], [parade + 1.2, 1040, 545, 1.1], [length, 1020, 540, 1.03]]);
        const say = voice('anwar');
        const fresh = during(s, 0.35, 1.1);
        const smear = Math.sin(s * 5) * 12;
        const talking = during(t, lines['503'].start - 0.2, lines['503'].start + 0.2) * (1 - during(t, parade, parade + 0.4));
        const pot = ([x, y]) => `<path d="M${x - 24} ${y + 4}h48l-6 46h-36Z" fill="#c2562f"/><path d="M${x - 24} ${y + 6}q24 -40 48 0" stroke="#1c1715" stroke-width="4" fill="none"/><path d="M${x - 24} ${y}h48v9h-48Z" fill="#fffaf0"/>`;
        const anwar = at(1118, 990, person(CAST.anwar, alive(t, 41, { turn: mix(0.95, 0.35, talking), tilt: -3 + say * 4, gaze: [mix(0.9, 0.2, talking), -0.1], lid: 0.3, brow: 0.6, smile: -0.4, mouth: say, right: [mix(84, 106, fresh), mix(-220, -300, fresh) + (talking > 0.5 ? 0 : smear), -1], left: [-54, -186, 1], behind: pot })), 1.24);
        const others = [['rashed', -260, 330, { over: satchel }], ['nila', 2140, -300, { over: rucksack }], ['zahid', -620, 345, {}], ['salma', 2480, -290, {}], ['hasan', 2640, -290, {}]];
        const sheets = at(PAPER[0], PAPER[1], toLetPaper({ wash: 1, t }), 1, 3) + at(mix(1236, PAPER[0], fresh), mix(700, PAPER[1], fresh), toLetPaper({ t }), mix(0.55, 1, fresh), mix(12, -2.4, fresh));
        const front = `${anwar}${others.map(([name, from, speed, more], i) => {
            const go = t - parade;
            return go > 0 ? at(from + go * speed, 1064 + (i % 3) * 14, person(CAST[name], { ...walk(go + i, 6.2), ...alive(t, i + 50), legs: name !== 'salma', turn: Math.sign(speed) * 0.8, way: Math.sign(speed), gaze: [Math.sign(speed) * 0.5, 0.5], lid: 0.34, brow: 0.35, smile: -0.25, ...more }), 1.32) : '';
        }).join('')}`;
        return `${lane(t, cam, { paper: sheets, wet: 0.7, front })}${rain(t, 0.45, 110)}${vignette()}<path d="M0 0H1920V1080H0Z" fill="#050a14" opacity="${1 - during(s, 0, 0.3)}"/>${fade(t, length, 0.01, 0.6)}`;
    },

    s6({ t, length, lines }) {
        const calm = during(t, 0.2, 1.8);
        const name = lines['601'].end - 1.25;
        const off = during(t, 1.7, 3.1);
        const fold = during(t, 2.9, 4.1);
        const bloom = during(t, 3.3, name);
        const cam = camera(t, [[0, 1020, 540, 1.03], [2, 1040, 540, 1.1], [4, 960, 540, 1]]);
        const [light, def] = gradient([[0, '#1f8a55', 0.95], [0.5, '#12294a', 0.95], [1, '#0b1f3a', 1]], 'r=".75"', 'radial');
        const where = cam.z * (PAPER[0] - cam.x) + 960;
        const above = cam.z * (PAPER[1] - cam.y) + 540;
        const x = mix(where, 960, off);
        const y = mix(above, 560, off) - Math.sin(off * Math.PI) * 130;
        // The paper folds shut and opens again as a phone.
        const flip = Math.cos(fold * Math.PI);
        const thing = flip > 0
            ? `<g transform="translate(${x} ${y}) rotate(${mix(-2.4, 0, off) + Math.sin(off * 9) * 5 * (1 - off)}) scale(${flip * mix(cam.z, 1.8, off)} ${mix(cam.z, 1.8, off)})">${toLetPaper({ wash: 0.75, t })}</g>`
            : `<g transform="translate(${mix(960, 960, bloom)} ${mix(560, 520, bloom)}) scale(${-flip * 0.92} 0.92)">${handset(`<path d="M0 0h400v840h-400Z" fill="#f0fdf4"/><g transform="translate(200 370) scale(${pop(t, name - 0.35, 0.6)})"><rect x="-82" y="-150" width="164" height="164" rx="40" fill="${GREEN}"/>${icon(HOUSE, -48, -116, 96, '#fff')}</g><g opacity="${during(t, name, name + 0.4)}"><text x="200" y="462" font-size="56" font-weight="700" fill="${INK}" text-anchor="middle">Varatiya<tspan fill="${GREEN}">BD</tspan></text>${txt(200, 520, 'খোঁজা থেকে ঠিকানা', 30, { fill: MUTED, anchor: 'middle' })}</g>`, false)}</g>`;
        const chips = [['বাসা', 'house', 430, 330], ['রুম', 'bed', 430, 690], ['দোকান', 'shop', 1490, 330], ['অফিস', 'office', 1490, 690]].map(([label, mark, cx, cy], i) => {
            const k = pop(t, lines['602'].start + 0.45 + i * 0.42);
            return k > 0 ? `<g transform="translate(${cx} ${cy + Math.sin(t * 1.6 + i) * 8}) scale(${k})"><rect x="-150" y="-112" width="300" height="224" rx="36" fill="#fff"/><circle cx="0" cy="-26" r="58" fill="#dcfce7"/>${icon(ICONS[mark], -34, -60, 68, GREEN)}${txt(0, 84, label, 46, { w: 700, anchor: 'middle' })}</g>` : '';
        }).join('');
        return `${def}${lane(t, cam, { lit: mix(0.4, 1, during(t, 0.6, 3)), wet: 0.8, paper: off > 0 ? '' : null, wash: 0.75 })}${rain(t, 0.5 * (1 - calm), 110)}${vignette()}
            <path d="M0 0H1920V1080H0Z" fill="${light}" opacity="${bloom}"/>${thing}${chips}${fade(t, length, 0.6, 0.35)}`;
    },

    s7a: ({ t, length, lines }) => besideScreen(t, length, CAST.rashed, reading(t, 61, 1, { over: satchel, smile: mix(0.3, 0.8, during(t, 3, 5)) }), UI.search(t, { a: lines['701'].start + 0.1, b: lines['701'].start + 0.75, s: lines['701'].end + 0.05, k: lines['702'].start + 0.9 }), ['#dbeafe', '#bcd6f5']) + fade(t, length, 0.35, 0.01),
    s7b: ({ t, length, lines }) => besideScreen(t, length, CAST.nila, reading(t, 62, -1, { over: rucksack, raise: 0.5 }), UI.map(t, { m: lines['703'].start + 0.6, r: lines['704'].end - 1.9 }), ['#fef3c7', '#fbdf8d'], true),
    s7c: ({ t, length, lines }) => besideScreen(t, length, CAST.salma, reading(t, 63, 1), UI.cost(t, { c: lines['705'].start + 0.3, v: lines['706'].start + 0.2 }), ['#dcfce7', '#b3ecc8']),
    s7d({ t, length, lines }) {
        const ring = lines['707'].end - 1.1;
        const k = during(t, ring + 0.2, ring + 0.8);
        return besideScreen(t, length, CAST.zahid, reading(t, 64, -1, { turn: mix(-0.45, -0.2, k), gaze: [mix(-0.5, -0.3, k), mix(0.75, -0.1, k)], tilt: mix(-3, 4, k), smile: 0.7, right: [mix(40, 64, k), mix(-222, -348, k), k > 0.5 ? 1 : -1] }), UI.shops(t, { p: lines['707'].start + 0.35, r: ring }), ['#ffedd5', '#fbcf9f'], true);
    },
    s7e({ t, length, lines }) {
        const flash = [0, 1, 2].map((i) => clamp(1 - Math.abs(t - lines['708'].start - 1.45 - i * 0.3) / 0.08)).reduce((a, b) => Math.max(a, b));
        const l = lines['708'];
        const next = lines['710'].start - 0.45;
        if (t >= next) return `${besideScreen(t - next, length - next, CAST.nila, reading(t, 66, -1, { over: rucksack, smile: -0.1, brow: 0.3 }), UI.report(t - next, 0.9), ['#fde8e4', '#f8cdc5'], true)}${fade(t, length, 0.01, 0.5)}`;
        const happy = during(t, lines['709'].end - 1.7, lines['709'].end - 1.2);
        return `${besideScreen(t, length, CAST.anwar, reading(t, 65, 1, { smile: mix(0.2, 0.95, happy), raise: happy * 0.8, tilt: 3 - happy * 6, gaze: [0.5, mix(0.75, 0.15, happy)] }), UI.post(t, { photo: l.start + 1.45, rent: l.start + 2.55, send: l.end - 0.75, ok: lines['709'].start + 1.35 }), ['#e0e7ef', '#c3d0de'])}<path d="M0 0H1920V1080H0Z" fill="#fff" opacity="${flash * 0.5}"/>${fade(t, length, 0.01, 0.5)}`;
    },

    s8({ t, length, lines, voice }) {
        const cuts = [lines['801'].end + 0.7, lines['802'].start - 0.5, lines['803'].start - 0.15];
        const third = (lines['803'].end - lines['803'].start) / 3;
        const [desk, dinner, friday] = [cuts[2], lines['803'].start + third * 0.98, lines['803'].start + third * 1.95];
        const white = (a) => `<path d="M0 0H1920V1080H0Z" fill="#fff7e6" opacity="${Math.max(0, 1 - Math.abs(t - a) / 0.22)}"/>`;
        const flashes = [...cuts, dinner, friday].map(white).join('');
        if (t < cuts[0]) {
            const peel = during(t, 1.1, 2.5);
            const say = voice('anwar');
            const cam = camera(t, [[0, 1020, 540, 1.1], [cuts[0], 1140, 550, 1.6]]);
            const paperAt = [mix(PAPER[0], 1212, peel), mix(PAPER[1], 742, peel)];
            const paper = at(...paperAt, toLetPaper({ wash: 0.85, t }), mix(1, 0.42, peel), mix(-2.4, 14, peel));
            const anwar = at(1118, 990, person(CAST.anwar, alive(t, 42, { turn: mix(0.9, 0.1, during(t, 2.2, 2.8)), tilt: -2 + say * 3, gaze: [mix(0.8, 0, during(t, 2.2, 2.8)), 0], lid: 0.2, raise: 0.4, smile: 0.9, mouth: say, right: [mix(112, 72, peel), mix(-372, -214, peel), peel < 0.4 ? 1 : -1], left: [-56, -178, 1] })), 1.24);
            return `${lane(t, cam, { day: 1, wet: 0, lit: 0.12, paper: '', front: peel < 0.6 ? `${paper}${anwar}` : `${anwar}${paper}` })}${vignette(0.25)}${flashes}${fade(t, 99, 0.7)}`;
        }
        if (t < cuts[1]) {
            const s = t - cuts[0];
            const open = during(s, 0.3, 1.3);
            const zahid = person(CAST.zahid, alive(t, 32, { turn: 0.1, gaze: [0, mix(0, -0.4, 1 - open)], lid: 0.1, raise: 0.6, smile: 1, mouth: open * 0.5, left: [mix(-40, -96, open), mix(-190, -384, open), open > 0.4 ? -1 : 1], right: [mix(40, 96, open), mix(-190, -384, open), open > 0.4 ? 1 : -1] }));
            return `${bazaar(t, camera(s, [[0, 955, 560, 1.25], [2.4, 955, 580, 1.36]]), at(955, 1010, zahid, 1.2), { open, day: 1 })}${vignette(0.2)}${flashes}`;
        }
        if (t < cuts[2]) {
            const s = t - cuts[1];
            const key = ([x, y]) => `<g transform="translate(${x} ${y - 14}) rotate(${Math.sin(t * 7) * 14}) scale(1.35)"><circle cx="0" cy="-16" r="15" fill="none" stroke="#e8b84a" stroke-width="8"/><path d="M0 0v50M0 30h16M0 46h12" stroke="#e8b84a" stroke-width="8" stroke-linecap="round"/></g>`;
            const front = `${carton(250, 960, 1.35)}${carton(290, 826, 1.05, -3)}${carton(1640, 980, 1.3)}
                ${at(1300, 1010, person(CAST.hasan, alive(t, 24, { turn: -0.35, gaze: [-0.5, 0.2], lid: 0.12, smile: 0.9, left: [-44, -216, 1], right: [44, -216, -1], held: () => at(0, -190, '<path d="M-62 -70h124v92h-124Z" fill="#c99561"/><path d="M-62 -70h124v18h-124Z" fill="#b07f4c"/>') })), 1.36)}
                ${at(740, 1010, person(CAST.salma, alive(t, 25, { legs: false, turn: 0.35, gaze: [0.6, 0.35], lid: 0.12, smile: 0.95, left: [-60, -186, 1], right: [66, -200, -1] })), 1.36)}
                ${at(975, 1010 - Math.abs(Math.sin(t * 6)) * 26, person(CAST.mitu, alive(t, 26, { turn: 0, lid: 0.02, raise: 1, smile: 1, mouth: 0.65, left: [-62, -230, 1], right: [122, -366, 1], held: key, heldOver: true, over: rucksack })), 0.98)}`;
            return `${newHome(camera(s, [[0, 960, 540, 1.04], [cuts[2] - cuts[1], 965, 590, 1.24]]), front)}${vignette(0.2)}${flashes}`;
        }
        if (t < dinner) {
            const s = t - desk;
            const front = `${at(1010, 1080, person(CAST.nila, alive(t, 13, { legs: false, turn: -0.35, tilt: 4, gaze: [-0.35, 0.75], lid: 0.3, smile: 0.5, left: [-52, -172, 1], right: [26, -172 + Math.sin(t * 9) * 3, -1] })), 1.6)}<path d="M560 800H1500v44H560Z" fill="#7a4a24"/><path d="M600 844h34v400h-34ZM1426 844h34v400h-34Z" fill="#5f3819"/><path d="M850 800l20 -26h260l20 26Z" fill="#fffaf0"/>${many(4, (i) => `<path d="M${1270 + (i % 2) * 8} ${772 - i * 28}h170v28h-170Z" fill="${['#c2562f', '#1f5f80', '#e8c98a', '#2f8f5b'][i]}"/>`)}<path d="M650 800v-20h70v20ZM682 780q-6 -80 30 -120l16 14q-30 40 -28 106Z" fill="#1f5f80"/><path d="M690 676q10 -44 60 -30l-24 50Z" fill="#1f5f80"/>`;
            return `${newHome(camera(s, [[0, 940, 560, 1.18], [2, 960, 570, 1.28]]), front)}${vignette(0.2)}${flashes}`;
        }
        if (t < friday) {
            const s = t - dinner;
            const people = `${at(560, 1190, person(CAST.salma, alive(t, 27, { legs: false, turn: 0.5, gaze: [0.6, 0.2], lid: 0.15, smile: 1, left: [-46, -190, 1], right: [64, -206, -1] })), 1.75)}${at(1370, 1190, person(CAST.hasan, alive(t, 28, { legs: false, turn: -0.5, gaze: [-0.6, 0.2], lid: 0.15, smile: 0.95, mouth: 0.35, left: [-60, -206, 1], right: [40, -186, -1] })), 1.75)}${at(965, 1150, person(CAST.mitu, alive(t, 29, { legs: false, tilt: Math.sin(t * 5) * 5, lid: 0.02, raise: 0.8, smile: 1, mouth: 0.5, left: [-30, -188, 1], right: [30, -188, -1] })), 1.35)}`;
            const plates = [620, 960, 1300].map((x) => at(x, 960, '<ellipse cx="0" cy="-12" rx="104" ry="26" fill="#fff"/><ellipse cx="0" cy="-20" rx="66" ry="20" fill="#fffaf0"/><path d="M-60 -22q60 -46 120 0q-60 20 -120 0Z" fill="#fdf1d3"/><path d="M10 -30q30 -18 48 6q-20 12 -44 6Z" fill="#c2562f"/>')).join('') + at(790, 930, '<path d="M-66 -44h132q-6 48 -66 48t-66 -48Z" fill="#94a3b8"/><ellipse cx="0" cy="-44" rx="66" ry="14" fill="#e58a4a"/>') + at(1130, 930, '<path d="M-66 -44h132q-6 48 -66 48t-66 -48Z" fill="#94a3b8"/><ellipse cx="0" cy="-44" rx="66" ry="14" fill="#6bb35a"/>');
            return `${dining(t, camera(s, [[0, 960, 590, 1.16], [2, 960, 600, 1.24]]), people, plates)}${vignette(0.4)}${flashes}`;
        }
        const s = t - friday;
        return `${field(t, camera(s, [[0, 1080, 610, 1.3], [length - friday, 960, 540, 1.04]]), friday + 1.15, { top: '#f2a65e', low: '#ffe0a6' })}${vignette(0.25)}${flashes}${fade(t, length, 0.01, 0.6)}`;
    },

    s9({ t, length, lines }) {
        const show = lines['901'].start - 0.5;
        const names = ['zahid', 'rashed', 'nila', 'salma', 'mitu', 'hasan', 'anwar'];
        const wave = during(t, lines['902'].start - 0.3, lines['902'].start + 0.2);
        const people = names.map((name, i) => {
            const waves = i % 2 === 0;
            return at(360 + i * 200, 1010 + (i % 2) * 16, person(CAST[name], alive(t, 70 + i, {
                legs: name !== 'salma', turn: (3 - i) * 0.09, tilt: Math.sin(t * 1.4 + i) * 1.6, lid: 0.08, raise: 0.4, smile: 1, mouth: name === 'mitu' ? 0.4 : 0,
                right: waves ? [mix(58, 98 + Math.sin(t * 8 + i) * 12, wave), mix(-180, -376, wave), wave > 0.4 ? 1 : -1] : [58, -180, -1], over: name === 'rashed' ? satchel : name === 'nila' || name === 'mitu' ? rucksack : '',
            })), name === 'mitu' ? 0.78 : 1.02);
        }).join('');
        const cam = camera(t, [[0, 960, 600, 1.12], [2.4, 960, 540, 1]]);
        const mark = pop(t, show, 0.6);
        const call = pop(t, lines['902'].start + 0.2);
        const city = many(13, (i) => `<g>${block({ x: i * 170 - 150, y: 900, w: 150, h: 260 + rnd(i, 101) * 240, wall: ['#e0a98f', '#a9c3dc', '#e6cf9c', '#a8d0b0'][i % 4], dark: ['#b57d64', '#7c9ab8', '#bda06a', '#76a583'][i % 4], seed: i + 40, lit: 0.55, cols: 2 })}</g>`);
        return `${sky([[0, '#6fb9e8'], [0.6, '#ffe9bf'], [1, '#ffd08a']])}${cam.layer(`<circle cx="960" cy="520" r="420" fill="#fff6d8" opacity=".55"/>${cloud(260 + t * 10, 170, 1.1)}${cloud(1620 - t * 8, 230, 0.9)}`, 0.3)}${cam.layer(city, 0.6)}<path d="M0 0H1920V1080H0Z" fill="#fff3d6" opacity=".34"/>
            ${cam.layer(`<path d="M-300 880H2300V1500H-300Z" fill="#8cc97a"/><path d="M-300 930H2300V1500H-300Z" fill="#d8c49a"/>${people}`)}
            <g transform="translate(960 190) scale(${mark})"><rect x="-470" y="-118" width="940" height="236" rx="46" fill="#fff" opacity=".95"/>${logo(-243, -84, 104)}${txt(0, 84, 'খোঁজা থেকে ঠিকানা', 50, { fill: MUTED, anchor: 'middle' })}</g>
            ${call > 0 ? `<g transform="translate(960 382) scale(${call * (1 + Math.sin(t * 3.4) * 0.012)})"><rect x="-225" y="-46" width="450" height="92" rx="46" fill="${GREEN}"/>${txt(0, 17, 'আজই খুঁজে দেখুন', 46, { fill: '#fff', w: 700, anchor: 'middle' })}</g>` : ''}${fade(t, length, 0.7, 1.2)}`;
    },
});
