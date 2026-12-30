// Stills:  node render.mjs sample still 2.5 7 12   (seconds; writes out/still-*.jpg)
// Thumbnail: node render.mjs full thumbnail   (writes out/thumbnail.jpg, 1280x720)
// Poster:  node render.mjs full poster   (the same picture without words, 1920x1080, for the site)
// Cast:    node render.mjs full cast   (the five people for the site, public/images/home/story/*.svg)
// Video:   node render.mjs sample video [workers] [scene ids]  (writes out/sample-silent.mp4)
import { spawn, spawnSync } from 'node:child_process';
import { createServer } from 'node:http';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { createRequire } from 'node:module';
import { dirname, extname, join, normalize } from 'node:path';
import { fileURLToPath } from 'node:url';

// playwright-core is not a dependency of the site; say where it is installed.
const { chromium } = createRequire(join(process.env.PLAYWRIGHT_DIR, 'x.js'))('playwright-core');
const here = dirname(fileURLToPath(import.meta.url));
const [film, mode, ...rest] = process.argv.slice(2);
const types = { '.html': 'text/html', '.js': 'text/javascript', '.json': 'application/json', '.woff2': 'font/woff2' };

const server = createServer(async (request, response) => {
    try {
        const file = join(here, normalize(decodeURIComponent(new URL(request.url, 'http://x').pathname)));
        const body = await readFile(file);
        response.writeHead(200, { 'content-type': types[extname(file)] ?? 'application/octet-stream' }).end(body);
    } catch {
        response.writeHead(404).end();
    }
});
await new Promise((ready) => server.listen(0, '127.0.0.1', ready));
const browser = await chromium.launch({ channel: 'chrome', headless: true });

async function open() {
    const page = await browser.newPage({ viewport: { width: 1920, height: 1080 } });
    page.on('pageerror', (error) => { throw error; });
    await page.goto(`http://127.0.0.1:${server.address().port}/stage.html`);
    const frames = await page.evaluate((name) => window.load(name), film);
    const session = await page.context().newCDPSession(page);
    return { frames, shot: async (n, quality = 94, plain = false) => {
        await page.evaluate(([i, p]) => window.frame(i, p), [n, plain]);
        const { data } = await session.send('Page.captureScreenshot', { format: 'jpeg', quality, optimizeForSpeed: true });
        return Buffer.from(data, 'base64');
    } };
}

if (mode === 'still') {
    const stage = await open();
    for (const second of rest) await writeFile(join(here, 'out', `still-${second}.jpg`), await stage.shot(Math.round(second * 30), 88));
} else if (mode === 'thumbnail' || mode === 'poster') {
    const page = await browser.newPage({ viewport: { width: 1920, height: 1080 }, deviceScaleFactor: mode === 'poster' ? 1 : 2 / 3 });
    await page.goto(`http://127.0.0.1:${server.address().port}/stage.html`);
    await page.evaluate(async ([name, plain]) => { await window.load(name); window.thumbnail(plain); }, [film, mode === 'poster']);
    await page.screenshot({ path: join(here, 'out', `${mode}.jpg`), type: 'jpeg', quality: 95 });
} else if (mode === 'cast') {
    const page = await browser.newPage();
    await page.goto(`http://127.0.0.1:${server.address().port}/stage.html`);
    const folder = join(here, '../../public/images/home/story');
    await mkdir(folder, { recursive: true });
    for (const [name, svg] of Object.entries(await page.evaluate(() => window.castPictures()))) await writeFile(join(folder, `${name}.svg`), svg);
} else {
    // One file per scene, so a change to one scene does not cost the whole film.
    const { scenes } = JSON.parse(await readFile(join(here, 'out', `${film}.json`), 'utf8'));
    const file = (id) => join(here, 'out', 'parts', `${id}.mp4`);
    const wanted = rest.slice(1);
    await mkdir(join(here, 'out', 'parts'), { recursive: true });
    const queue = scenes.filter((s) => !wanted.length || wanted.includes(s.id)).sort((a, b) => b.length - a.length);
    const started = Date.now();
    let count = 0;
    await Promise.all(Array.from({ length: Number(rest[0] ?? 2) }, async () => {
        const stage = await open();
        for (let scene = queue.shift(); scene; scene = queue.shift()) {
            const encoder = spawn('ffmpeg', ['-v', 'error', '-y', '-f', 'image2pipe', '-framerate', '30', '-c:v', 'mjpeg', '-i', '-', '-vf', 'scale=out_color_matrix=bt709:out_range=tv,format=yuv420p', '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '18', '-colorspace', 'bt709', '-color_primaries', 'bt709', '-color_trc', 'bt709', file(scene.id)], { stdio: ['pipe', 'inherit', 'inherit'] });
            const done = new Promise((ok, no) => encoder.on('close', (code) => (code ? no(new Error(`ffmpeg ${code}`)) : ok())));
            const from = Math.round(scene.start * 30);
            const to = from + Math.round(scene.length * 30);
            for (let n = from; n < to; n++) {
                if (!encoder.stdin.write(await stage.shot(n))) await new Promise((ok) => encoder.stdin.once('drain', ok));
            }
            encoder.stdin.end();
            await done;
            count += to - from;
            console.log(`${scene.id} done after ${((Date.now() - started) / 1000).toFixed(0)} s`);
        }
    }));
    const list = join(here, 'out', 'parts', 'list.txt');
    await writeFile(list, scenes.map((s) => `file '${file(s.id).replaceAll('\\', '/')}'`).join('\n'));
    const { status } = spawnSync('ffmpeg', ['-v', 'error', '-y', '-f', 'concat', '-safe', '0', '-i', list, '-c', 'copy', join(here, 'out', `${film}-silent.mp4`)], { stdio: 'inherit' });
    if (status) throw new Error('joining the scenes failed');
    console.log(`${count} frames in ${((Date.now() - started) / 1000).toFixed(0)} s`);
}
await browser.close();
server.close();
