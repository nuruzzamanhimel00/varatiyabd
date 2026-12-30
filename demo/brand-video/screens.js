/* oxlint-disable */
/* The site as it looks on a phone, redrawn simply. Only things the site really does. */
const GREEN = '#15803d';
const INK = '#0f172a';
const MUTED = '#475569';
const txt = (x, y, text, size = 26, { fill = INK, w = 500, anchor = 'start', extra = '' } = {}) =>
    `<text x="${x}" y="${y}" font-size="${size}" font-weight="${w}" fill="${fill}" text-anchor="${anchor}" ${extra}>${text}</text>`;
const box = (x, y, w, h, r = 14, fill = '#fff', stroke = '') => `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${r}" fill="${fill}" ${stroke ? `stroke="${stroke}" stroke-width="2"` : ''}/>`;
const bangla = (n) => {
    const s = String(Math.round(n));
    const last = s.slice(-3);
    const rest = s.slice(0, -3).replace(/\B(?=(\d\d)+$)/g, ',');
    return (rest ? `${rest},${last}` : last).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
};
const taka = (n) => `৳ ${bangla(n)}`;
/** Overshoot a little and settle: for things that pop up. */
const pop = (t, a, d = 0.45) => {
    const k = clamp((t - a) / d);
    return k === 0 ? 0 : 1 + 2.4 * (k - 1) ** 3 + 1.4 * (k - 1) ** 2;
};
const tap = (t, a, x, y) => {
    const k = clamp((t - a) / 0.55);
    return k > 0 && k < 1 ? `<circle cx="${x}" cy="${y}" r="${14 + k * 38}" fill="${GREEN}" opacity="${0.4 * (1 - k)}"/><circle cx="${x}" cy="${y}" r="15" fill="#0f172a" opacity="${0.45 * (1 - k)}"/>` : '';
};
const HOUSE = 'M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z';
const icon = (path, x, y, size, colour, width = 2.25) => `<g transform="translate(${x} ${y}) scale(${size / 24})" fill="none" stroke="${colour}" stroke-width="${width}" stroke-linecap="round" stroke-linejoin="round"><path d="${path}"/></g>`;
const ICONS = {
    house: HOUSE,
    bed: 'M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9',
    shop: 'M3 9l2-6h14l2 6M3 9a3 3 0 0 0 6 0a3 3 0 0 0 6 0a3 3 0 0 0 6 0M5 13v8h14v-8M9 21v-5h6v5',
    office: 'M5 21V3h14v18M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1M3 21h18',
    bell: 'M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a2 2 0 0 0 3.4 0',
    check: 'M20 6L9 17l-5-5',
    phone: 'M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.700A2 2 0 0 1 4.100 2h3a2 2 0 0 1 2 1.700c.1 1 .4 1.900.7 2.800a2 2 0 0 1-.5 2.100L8.100 9.900a16 16 0 0 0 6 6l1.300-1.300a2 2 0 0 1 2.100-.4c.9.3 1.800.5 2.800.700a2 2 0 0 1 1.700 2z',
    flag: 'M4 22V4s1-1 4-1 5 2 8 2 4-1 4-1v11s-1 1-4 1-5-2-8-2-4 1-4 1',
    camera: 'M14.500 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3zM12 10a3 3 0 1 0 0 6a3 3 0 0 0 0-6',
    calendar: 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2',
    school: 'M22 10L12 5 2 10l10 5zM6 12v5c3 3 9 3 12 0v-5M22 10v6',
};
/** The site's own mark; `size` is the tile. Its text starts right of the tile. */
const logo = (x, y, size, dark = false) => `<rect x="${x}" y="${y}" width="${size}" height="${size}" rx="${size * 0.24}" fill="${GREEN}"/>${icon(HOUSE, x + size * 0.21, y + size * 0.21, size * 0.58, '#fff')}<text x="${x + size * 1.24}" y="${y + size * 0.72}" font-size="${size * 0.68}" font-weight="700" fill="${dark ? '#fff' : INK}">Varatiya<tspan fill="${dark ? '#4ade80' : GREEN}">BD</tspan></text>`;
const button = (x, y, w, label, fill = GREEN) => `${box(x, y, w, 62, 31, fill)}${txt(x + w / 2, y + 41, label, 27, { fill: '#fff', w: 700, anchor: 'middle' })}`;

/** A phone, 440 x 880, around its middle; the screen is 400 x 840 from (0, 0). */
function handset(inner, header = true) {
    const clip = uid('screen');
    return `<g transform="translate(-220 -440)"><rect x="10" y="16" width="440" height="880" rx="58" fill="#050a14" opacity=".28"/><rect width="440" height="880" rx="58" fill="#0b1220"/><clipPath id="${clip}"><rect width="400" height="840" rx="42"/></clipPath><g transform="translate(20 20)"><g clip-path="url(#${clip})"><path d="M0 0h400v840h-400Z" fill="#f8fafc"/>${inner}${header ? `<path d="M0 0h400v96h-400Z" fill="#fff"/><path d="M0 96h400" stroke="#e2e8f0" stroke-width="2"/>${logo(24, 40, 38)}` : ''}</g><rect x="150" y="12" width="100" height="16" rx="8" fill="#0b1220"/></g></g>`;
}

/** Listing card, 352 wide, with a drawn front instead of a photo. */
const listing = (x, y, wall, title, rent, note) => `<g transform="translate(${x} ${y})">${box(0, 0, 352, 128, 16, '#fff', '#e2e8f0')}<g><rect x="10" y="10" width="108" height="108" rx="10" fill="#cfe3f3"/><path d="M28 118v-70h72v70Z" fill="${wall}"/><path d="M38 58h20v20h-20ZM70 58h20v20h-20ZM38 88h20v18h-20Z" fill="#fff3cf"/><path d="M70 88h20v30h-20Z" fill="#7a4a24"/><path d="M22 48h84v-9h-84Z" fill="#0f172a" opacity=".45"/></g>${txt(132, 44, title, 24, { w: 700 })}${txt(132, 76, note, 20, { fill: MUTED })}${txt(132, 109, rent, 25, { w: 700, fill: GREEN })}</g>`;

const UI = {
    /** Budget and area, results, saved search. a: area, b: budget, s: search, k: save. */
    search(t, { a, b, s, k }) {
        const typed = 'মিরপুর';
        const shown = during(t, a, a + 0.15);
        const rent = mix(40000, 15000, during(t, b, b + 1));
        const knob = 24 + 352 * (rent / 40000) * 0.94;
        const up = during(t, s + 0.3, s + 1);
        const saved = t > k + 0.15;
        const toast = pop(t, k + 0.4);
        return handset(`
            <g transform="translate(0 ${-250 * up})">
                ${txt(24, 146, 'কোথায় থাকতে চান?', 30, { w: 700 })}
                ${txt(24, 192, 'এলাকা', 22, { fill: MUTED })}${box(24, 204, 352, 60, 14, '#fff', shown ? GREEN : '#78889f')}${txt(42, 243, shown ? typed : 'এলাকা বাছুন', 26, { fill: shown ? INK : '#64748b' })}
                ${txt(24, 306, 'সর্বোচ্চ ভাড়া', 22, { fill: MUTED })}${txt(376, 308, taka(Math.round(rent / 1000) * 1000), 28, { w: 700, fill: GREEN, anchor: 'end' })}
                <path d="M24 344h352" stroke="#e2e8f0" stroke-width="10" stroke-linecap="round"/><path d="M24 344H${knob}" stroke="${GREEN}" stroke-width="10" stroke-linecap="round"/><circle cx="${knob}" cy="344" r="19" fill="#fff" stroke="${GREEN}" stroke-width="7"/>
                ${tap(t, a, 200, 234)}
            </g>
            <g opacity="${1 - up}">${button(24, 392, 352, 'খুঁজুন')}</g>${tap(t, s, 200, 424)}
            <g transform="translate(0 ${mix(420, 0, up)})" opacity="${up}">
                <path d="M0 170h400v700h-400Z" fill="#f8fafc"/>
                ${txt(24, 206, 'মিলে যাওয়া বাসা', 27, { w: 700 })}
                ${listing(24, 226, '#c2562f', '২ রুমের বাসা', '৳ ১৪,০০০ / মাস', 'মিরপুর ১০')}${listing(24, 368, '#3d8db5', 'ছোট ফ্ল্যাট', '৳ ১৫,০০০ / মাস', 'মিরপুর ২')}${listing(24, 510, '#c94b6a', '১ রুম, বারান্দা', '৳ ৯,৫০০ / মাস', 'মিরপুর ১১')}
                <g>${box(24, 660, 352, 62, 31, saved ? '#dcfce7' : '#fff', GREEN)}${icon(saved ? ICONS.check : ICONS.bell, saved ? 58 : 44, 677, 28, GREEN)}${txt(214, 700, saved ? 'সংরক্ষিত' : 'এই সার্চ সংরক্ষণ করুন', 24, { w: 700, fill: GREEN, anchor: 'middle' })}</g>
            </g>${tap(t, k, 200, 691)}
            ${toast > 0 ? `<g transform="translate(200 784) scale(${toast})">${box(-182, -34, 364, 68, 18, '#0b1f3a')}${icon(ICONS.bell, -164, -14, 28, '#fcd34d')}${txt(-124, 9, 'নতুন মিল পেলে জানানো হবে', 23, { fill: '#fff' })}</g>` : ''}`);
    },

    /** Map with rents and a route. m: markers, r: route. */
    map(t, { m, r }) {
        const pins = [[92, 262, '৳ ৬,৫০০'], [292, 236, '৳ ৮,০০০'], [318, 432, '৳ ৫,৫০০'], [96, 474, '৳ ৭,০০০'], [252, 610, '৳ ৯,০০০']];
        const way = during(t, r + 0.2, r + 1.6);
        const drift = Math.sin(t * 0.5) * 6;
        return handset(`
            <g transform="translate(${drift} 0)">
                <path d="M-30 90h460v760h-460Z" fill="#eaf0e4"/>
                <path d="M-30 640q120 -40 190 30t260 40v150h-460Z" fill="#b5dcef"/><path d="M160 300h110v90h-110Z" fill="#c3e3b4"/><path d="M20 340h70v60h-70ZM300 520h80v70h-80ZM30 540h80v50h-80Z" fill="#dcd9cd"/>
                <path d="M-30 300h460M-30 420h460M130 90v560M290 90v600M-30 520L430 480M40 90L60 660" stroke="#fff" stroke-width="16" fill="none"/><path d="M-30 180L430 210" stroke="#ffe3a1" stroke-width="22"/>
                ${way > 0 ? `<path d="M318 446V420H130V384" pathLength="1" fill="none" stroke="#2563eb" stroke-width="11" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="${way} 1"/>` : ''}
                <g transform="translate(130 366)"><circle r="${46 + Math.sin(t * 3) * 5}" fill="#2563eb" opacity=".16"/><circle r="28" fill="#0b1f3a"/>${icon(ICONS.school, -17, -17, 34, '#fff')}</g>${txt(130, 422, 'ক্যাম্পাস', 21, { w: 700, anchor: 'middle', extra: 'stroke="#fff" stroke-width="5" paint-order="stroke"' })}
                ${pins.map(([x, y, rent], i) => {
                    const k = pop(t, m + i * 0.22);
                    const chosen = i === 2 && t > r;
                    return k > 0 ? `<g transform="translate(${x} ${y + 24}) scale(${k * (chosen ? 1.16 : 1)})"><path d="M-54 -58h108q12 0 12 12v24q0 12 -12 12h-42l-12 12l-12 -12h-42q-12 0 -12 -12v-24q0 -12 12 -12Z" fill="${chosen ? '#0b1f3a' : GREEN}" stroke="#fff" stroke-width="3"/>${txt(0, -26, rent, 23, { fill: '#fff', w: 700, anchor: 'middle' })}</g>` : '';
                }).join('')}
            </g>${tap(t, r - 0.1, 318, 424)}
            ${way > 0 ? `<g transform="translate(0 ${mix(150, 0, way)})">${box(20, 706, 360, 112, 22, '#fff', '#e2e8f0')}${txt(44, 752, 'হেঁটে ১২ মিনিট', 30, { w: 700 })}${txt(44, 792, '৯০০ মিটার, ক্যাম্পাস পর্যন্ত', 22, { fill: MUTED })}</g>` : ''}`);
    },

    /** Everything to pay, then a time to see the place. c: count, v: visit. */
    cost(t, { c, v }) {
        const rows = [['ভাড়া', 18000], ['সার্ভিস চার্জ', 2000], ['অগ্রিম', 36000], ['জামানত', 10000]];
        const sum = rows.reduce((n, [, amount], i) => n + amount * during(t, c + i * 0.55, c + i * 0.55 + 0.4), 0);
        const sheet = during(t, v, v + 0.6);
        const sent = pop(t, v + 1.75);
        return handset(`
            ${txt(24, 146, 'সব মিলিয়ে কত খরচ?', 30, { w: 700 })}
            ${rows.map(([name, amount], i) => {
                const k = during(t, c + i * 0.55, c + i * 0.55 + 0.35);
                return `<g opacity="${0.25 + k * 0.75}" transform="translate(${(1 - k) * 22} 0)">${box(24, 172 + i * 78, 352, 66, 14, '#fff', '#e2e8f0')}${txt(44, 214 + i * 78, name, 25, { fill: MUTED })}${txt(356, 214 + i * 78, taka(amount), 26, { w: 700, anchor: 'end' })}</g>`;
            }).join('')}
            ${box(24, 494, 352, 100, 18, '#dcfce7')}${txt(44, 532, 'শুরুতে, প্রথম মাসসহ', 22, { fill: MUTED })}${txt(356, 574, taka(sum), 36, { w: 700, fill: '#166534', anchor: 'end' })}
            ${button(24, 626, 352, 'ভিজিটের অনুরোধ করুন')}${tap(t, v - 0.15, 200, 656)}
            ${sheet > 0 ? `<path d="M0 0h400v840h-400Z" fill="#0b1f3a" opacity="${0.45 * sheet}"/><g transform="translate(0 ${mix(480, 0, sheet)})">${box(0, 390, 400, 500, 34)}${icon(ICONS.calendar, 24, 420, 34, GREEN)}${txt(70, 447, 'কখন দেখতে যাবেন?', 28, { w: 700 })}
                ${['বৃহঃ', 'শুক্র', 'শনি'].map((day, i) => `${box(24 + i * 120, 480, 110, 84, 16, i === 1 && t > v + 0.8 ? GREEN : '#f1f5f9')}${txt(79 + i * 120, 531, day, 27, { w: 700, anchor: 'middle', fill: i === 1 && t > v + 0.8 ? '#fff' : INK })}`).join('')}
                ${['সকাল ১০টা', 'বিকেল ৪টা'].map((hour, i) => `${box(24 + i * 180, 582, 170, 62, 16, i === 1 && t > v + 1.1 ? GREEN : '#f1f5f9')}${txt(109 + i * 180, 622, hour, 24, { anchor: 'middle', fill: i === 1 && t > v + 1.1 ? '#fff' : INK })}`).join('')}
                ${tap(t, v + 0.7, 199, 522)}${tap(t, v + 1, 289, 613)}
                ${sent > 0 ? `<g transform="translate(200 726) scale(${sent})">${box(-176, -36, 352, 72, 36, GREEN)}${icon(ICONS.check, -152, -16, 32, '#fff', 3)}${txt(16, 10, 'অনুরোধ পাঠানো হয়েছে', 25, { fill: '#fff', w: 700, anchor: 'middle' })}</g>` : button(24, 690, 352, 'পাঠান')}</g>` : ''}`);
    },

    /** Shops, then the call. p: pick the category, r: ring. */
    shops(t, { p, r }) {
        const on = t > p;
        const show = during(t, p + 0.1, p + 0.6);
        const calling = during(t, r, r + 0.4);
        return handset(`
            ${['বাসা', 'দোকান', 'অফিস'].map((name, i) => `${box(24 + i * 120, 120, 112, 56, 28, i === 1 && on ? GREEN : '#fff', i === 1 && on ? GREEN : '#cbd5e1')}${txt(80 + i * 120, 157, name, 25, { w: 700, anchor: 'middle', fill: i === 1 && on ? '#fff' : INK })}`).join('')}${tap(t, p - 0.1, 200, 148)}
            <g opacity="${show}" transform="translate(0 ${(1 - show) * 40})">
                ${box(24, 200, 352, 424, 22, '#fff', '#e2e8f0')}
                <g transform="translate(24 200)"><path d="M0 22q0 -22 22 -22h308q22 0 22 22v208h-352Z" fill="#cfe3f3"/><path d="M50 230V90h252v140Z" fill="#e8c98a"/><path d="M70 230v-92h120v92Z" fill="#7e8794"/>${many(6, (i) => `<path d="M70 ${150 + i * 14}h120" stroke="#5d6673" stroke-width="3"/>`)}<path d="M208 138h76v60h-76Z" fill="#fff3cf"/><path d="M38 90h276l-18 -40h-240Z" fill="#c2562f"/>${many(5, (i) => `<path d="M${64 + i * 48} 50l-10 40h24l6 -40Z" fill="#fdf1d3"/>`)}</g>
                ${txt(44, 476, 'রাস্তার পাশে দোকান', 28, { w: 700 })}${txt(44, 514, '১৮০ বর্গফুট, নিচতলা', 22, { fill: MUTED })}${txt(44, 562, '৳ ১২,০০০ / মাস', 30, { w: 700, fill: GREEN })}
                ${button(24, 652, 352, 'কল করুন')}${icon(ICONS.phone, 92, 669, 28, '#fff')}
                ${txt(200, 752, 'নম্বর শুধু অনুমোদিত সদস্যরা দেখেন', 20, { fill: MUTED, anchor: 'middle' })}
            </g>${tap(t, r - 0.2, 200, 682)}
            ${calling > 0 ? `<g opacity="${calling}"><path d="M0 0h400v840h-400Z" fill="#0b1f3a"/>${many(3, (i) => {
                const k = (t * 0.8 + i / 3) % 1;
                return `<circle cx="200" cy="330" r="${70 + k * 110}" fill="none" stroke="#4ade80" stroke-width="5" opacity="${(1 - k) * 0.7}"/>`;
            })}<circle cx="200" cy="330" r="78" fill="${GREEN}"/>${icon(ICONS.phone, 162, 292, 76, '#fff')}${txt(200, 560, 'দোকানের মালিক', 34, { fill: '#fff', w: 700, anchor: 'middle' })}${txt(200, 606, 'কল যাচ্ছে...', 26, { fill: '#cbd5e1', anchor: 'middle' })}</g>` : ''}`, calling < 0.5);
    },

    /** Post, wait, approved. */
    post(t, { photo, rent, send, ok }) {
        const shots = [0, 1, 2].map((i) => pop(t, photo + i * 0.3));
        const typed = during(t, rent, rent + 0.7);
        const status = during(t, send + 0.2, send + 0.7);
        const seal = pop(t, ok, 0.5);
        return handset(`
            <g transform="translate(${-420 * status} 0)">
                ${txt(24, 146, 'নতুন বিজ্ঞাপন', 30, { w: 700 })}${txt(24, 190, 'ছবি', 22, { fill: MUTED })}
                ${shots.map((k, i) => `<rect x="${24 + i * 120}" y="204" width="112" height="112" rx="14" fill="#fff" stroke="#78889f" stroke-width="2" stroke-dasharray="8 6"/>${icon(ICONS.camera, 62 + i * 120, 242, 36, '#78889f')}<g transform="translate(${80 + i * 120} 260) scale(${k})"><rect x="-56" y="-56" width="112" height="112" rx="14" fill="${['#8fc1de', '#e8c98a', '#a9d7b6'][i]}"/>${['<path d="M-30 56v-70h60v70Z" fill="#c2562f"/><path d="M-20 -4h16v18h-16ZM4 -4h16v18h-16Z" fill="#fff3cf"/>', '<path d="M-40 20h80v20h-80Z" fill="#7a4a24"/><path d="M-34 -4h68v24h-68Z" fill="#c94b6a"/>', '<path d="M-34 -40h68v50h-68Z" fill="#fff"/><path d="M0 -40v50M-34 -15h68" stroke="#3d8db5" stroke-width="4"/>'][i]}</g>`).join('')}
                ${txt(24, 362, 'মাসিক ভাড়া', 22, { fill: MUTED })}${box(24, 376, 352, 64, 14, '#fff', typed > 0 && typed < 1 ? GREEN : '#78889f')}${typed > 0 ? txt(44, 417, `৳ ${'১৮,০০০'.slice(0, Math.ceil(typed * 6))}`, 28, { w: 700 }) : ''}
                ${txt(24, 486, 'এলাকা', 22, { fill: MUTED })}${box(24, 500, 352, 64, 14, '#fff', '#78889f')}${txt(44, 541, 'মিরপুর ১০', 26)}
                ${button(24, 610, 352, 'অনুমোদনের জন্য জমা দিন')}${tap(t, send, 200, 641)}
            </g>
            <g transform="translate(${420 * (1 - status)} 0)">
                ${txt(24, 146, 'আমার বিজ্ঞাপন', 30, { w: 700 })}${listing(24, 170, '#c2562f', '২ রুমের ফ্ল্যাট', '৳ ১৮,০০০ / মাস', 'মিরপুর ১০')}
                ${['জমা হয়েছে', 'অ্যাডমিন দেখছেন', 'সবার জন্য প্রকাশিত'].map((name, i) => {
                    const done = i === 0 || t > ok - (i === 1 ? 0.25 : 0);
                    return `${i < 2 ? `<path d="M52 ${382 + i * 88}v62" stroke="${t > ok ? GREEN : '#cbd5e1'}" stroke-width="6"/>` : ''}<circle cx="52" cy="${368 + i * 88}" r="22" fill="${done ? GREEN : '#fff'}" stroke="${done ? GREEN : '#cbd5e1'}" stroke-width="5"/>${done ? icon(ICONS.check, 38, 354 + i * 88, 28, '#fff', 3) : ''}${txt(94, 377 + i * 88, name, 26, { w: done ? 700 : 500, fill: done ? INK : MUTED })}`;
                }).join('')}
                ${seal > 0 ? `<g transform="translate(200 690) rotate(-8) scale(${mix(1.9, 1, clamp(seal))})" opacity="${clamp(seal * 1.4)}"><rect x="-140" y="-48" width="280" height="96" rx="16" fill="#f0fdf4" stroke="${GREEN}" stroke-width="7"/>${txt(0, 17, 'অনুমোদিত', 50, { w: 700, fill: GREEN, anchor: 'middle' })}</g>` : ''}
            </g>`);
    },

    /** A member reports a listing that looks wrong. */
    report(t, report) {
        const sheet = during(t, report, report + 0.5);
        return handset(`
            <path d="M0 96h400v230h-400Z" fill="#cfe3f3"/><path d="M90 326v-150h220v150Z" fill="#94a3b8"/><path d="M76 176h248v-18h-248Z" fill="#475569"/><path d="M116 200h50v50h-50ZM234 200h50v50h-50ZM175 256h50v70h-50Z" fill="#e2e8f0"/>
            ${txt(24, 378, 'আলিশান ফ্ল্যাট', 30, { w: 700 })}${txt(24, 414, 'গুলশান ২', 22, { fill: MUTED })}${txt(24, 462, '৳ ৩,০০০ / মাস', 32, { w: 700, fill: GREEN })}
            ${many(3, (i) => box(24, 500 + i * 34, [330, 300, 200][i], 14, 7, '#e2e8f0'))}
            ${icon(ICONS.flag, 24, 642, 28, '#b91c1c')}${txt(64, 666, 'বিজ্ঞাপনটি রিপোর্ট করুন', 25, { fill: '#b91c1c', w: 700 })}${tap(t, report - 0.2, 180, 656)}
            ${sheet > 0 ? `<path d="M0 0h400v840h-400Z" fill="#0b1f3a" opacity="${0.45 * sheet}"/><g transform="translate(0 ${mix(480, 0, sheet)})">${box(0, 420, 400, 460, 34)}${icon(ICONS.flag, 24, 450, 34, '#b91c1c')}${txt(70, 478, 'বিজ্ঞাপনটি রিপোর্ট করুন', 27, { w: 700 })}
                ${['তথ্য ভুল', 'সন্দেহজনক মনে হচ্ছে', 'আর খালি নেই'].map((why, i) => `${box(24, 506 + i * 74, 352, 62, 14, i === 1 && t > report + 0.9 ? '#dcfce7' : '#f8fafc', i === 1 && t > report + 0.9 ? GREEN : '#cbd5e1')}${txt(48, 546 + i * 74, why, 25)}`).join('')}${tap(t, report + 0.8, 200, 611)}
                ${button(24, 742, 352, 'জমা দিন')}</g>` : ''}`);
    },
};
