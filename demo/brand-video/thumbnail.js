/* The picture people see on YouTube before they press play; without words it is the poster on the site. */
window.thumbnail = (plain = false) => {
    ids = 0;
    const cam = camera(0, [[0, 1130, 560, 1.5], [1, 1130, 560, 1.5]]);
    const paper = at(1330, 415, toLetPaper({ wash: 0.62, t: 0, corner: 0.6 }), 1.12, -3);
    const front = at(830, 1120, person(CAST.rashed, {
        turn: 0.95, tilt: -5, gaze: [0.9, -0.3], lid: 0.05, raise: 0.9, brow: 0.7, smile: -0.35, breath: 0.4, blink: 0,
        right: [70, -236, -1], left: [-56, -178, 1], over: satchel, held: umbrella('#1a7a49', '#125a36', -9),
    }), 1.62);
    const words = (y, text, fill) => `<text x="1290" y="${y}" text-anchor="middle" font-size="150" font-weight="700" fill="${fill}" stroke="#0b1428" stroke-width="26" stroke-linejoin="round" paint-order="stroke">${text}</text>`;
    document.getElementById('art').innerHTML = `${lane(4, cam, { front, paper, lit: 0.6 })}${rain(4, 0.8)}${vignette(0.4)}${plain ? '' : words(800, 'নম্বরটা', '#fff') + words(968, 'কোথায় গেল?', '#fcd34d')}`;
    document.getElementById('caption').innerHTML = '';
};

/* The people of the story as they stand on the site: looking for something, and turning to the visitor. */
window.castPictures = () => {
    const props = {
        rashed: { over: satchel },
        nila: { over: rucksack },
        salma: {},
        zahid: {},
        anwar: {},
    };
    const looks = [[0.8, 0.2], [-0.8, -0.3], [0.5, 0.7], [-0.8, 0.1], [0.7, -0.4]];
    const pictures = {};
    Object.keys(props).forEach((name, i) => {
        const poses = {
            look: { turn: looks[i][0], gaze: looks[i], lid: 0.34, brow: 0.6, raise: 0.3, smile: -0.35, tilt: looks[i][0] * 4, left: [-60, -170, 1], right: [60, -172, -1], ...props[name] },
            wave: { turn: 0, gaze: [0, 0], lid: 0.1, raise: 0.8, smile: 0.95, mouth: 0.32, tilt: -4, left: [-60, -170, 1], right: [98, -398, 1], ...props[name] },
        };
        for (const [pose, values] of Object.entries(poses)) {
            ids = 0;
            pictures[`${name}-${pose}`] = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-125 -475 250 480">${person(CAST[name], values)}</svg>`.replace(/\s*\n\s*/g, '').replace(/(\d+\.\d{2})\d+/g, '$1');
        }
    });
    return pictures;
};
