/* Draws one video frame at a time. Everything depends only on the time, so any frame can be drawn alone. */
let film;

window.load = async (name) => {
    film = await (await fetch(`out/${name}.json`)).json();
    await Promise.all(['500 40px Hind', '700 40px Hind', '40px Galada'].map((font) => document.fonts.load(font, 'বাসা Va ০১')));
    return Math.round(film.length * film.fps);
};

/** How far a voice opens the mouth now, 0 to 1. */
const voice = (scene, t) => (who) => {
    const line = scene.lines.find((l) => l.who === who && t >= l.start && t < l.end);
    if (!line) return 0;
    const at = (t - line.start) * film.fps;
    const level = (i) => line.envelope[i] ?? 0;
    const i = Math.floor(at);
    return clamp(mix(level(i), level(i + 1), at - i) * 0.95 - 0.08);
};

function caption(scene, t) {
    const line = scene.lines.find((l) => t >= l.start - 0.1 && t < l.end + 0.3);
    if (!line) return '';
    const words = line.text.split(' ');
    const total = line.text.length;
    let passed = 0;
    const done = [];
    const rest = [];
    for (const word of words) {
        const spoken = t >= line.start + (line.end - line.start) * (passed / total);
        (spoken ? done : rest).push(word);
        passed += word.length + 1;
    }
    const name = film.names[line.who];
    return `<p>${name ? `<i>${name}</i>` : ''}<b>${done.join(' ')}</b> ${rest.join(' ')}</p>`;
}

window.frame = (n, plain = false) => {
    const at = n / film.fps;
    const scene = film.scenes.findLast((s) => at >= s.start - 1e-6) ?? film.scenes[0];
    const t = at - scene.start;
    ids = 0;
    const lines = Object.fromEntries(scene.lines.map((l) => [l.id, l]));
    document.getElementById('art').innerHTML = SCENES[scene.id]({ t, length: scene.length, lines, voice: voice(scene, t) });
    document.getElementById('caption').innerHTML = plain ? '' : caption(scene, t);
};
