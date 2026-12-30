"""Place the spoken lines in time: out/timeline.json (browser) and the subtitle file.

`envelope` is the loudness of a line for every video frame, 0 to 1; it moves the mouths.
"""
import json, pathlib, sys, wave
import numpy as np

HERE = pathlib.Path(__file__).parent
FPS, RATE = 30, 48000


def read(path):
    with wave.open(str(path)) as file:
        return np.frombuffer(file.readframes(file.getnframes()), np.int16).astype(np.float32) / 32768


def build(only=None):
    script = json.loads((HERE / 'script.json').read_text('utf-8'))
    scenes, at = [], 0.0
    for scene in script['scenes']:
        if only and scene['id'] not in only:
            continue
        t, lines = scene['lead'], []
        for line in scene['lines']:
            sound = read(HERE / 'out' / 'voice' / f"{line['id']}.wav")
            step = RATE // FPS
            frames = [float(np.sqrt(np.mean(sound[i:i + step] ** 2))) for i in range(0, len(sound), step)]
            top = np.percentile(frames, 92) or 1
            lines.append({'id': line['id'], 'who': line['who'], 'text': line['text'], 'start': round(t, 3),
                          'end': round(t + len(sound) / RATE, 3), 'envelope': [round(min(1, f / top), 2) for f in frames]})
            t += len(sound) / RATE + line['gap']
        length = round((t + scene['tail']) * FPS) / FPS
        scenes.append({'id': scene['id'], 'start': round(at, 4), 'length': length, 'lines': lines})
        at += length
    return {'fps': FPS, 'length': at, 'names': script['names'], 'scenes': scenes}


def clock(seconds):
    ms = round(seconds * 1000)
    return f'{ms // 3600000:02}:{ms // 60000 % 60:02}:{ms // 1000 % 60:02},{ms % 1000:03}'


if __name__ == '__main__':
    name, only = sys.argv[1], sys.argv[2:]
    data = build(only)
    out = HERE / 'out'
    (out / f'{name}.json').write_text(json.dumps(data, ensure_ascii=False), 'utf-8')
    cues = [(s['start'] + l['start'], s['start'] + l['end'], l) for s in data['scenes'] for l in s['lines']]
    (out / f'{name}.srt').write_text('\n'.join(
        f"{i}\n{clock(a)} --> {clock(b + .25)}\n{l['text']}\n" for i, (a, b, l) in enumerate(cues, 1)), 'utf-8')
    for s in data['scenes']:
        print(s['id'], f"{s['start']:.1f}s +{s['length']:.1f}s", ' '.join(f"{l['id']}:{l['start']:.1f}-{l['end']:.1f}" for l in s['lines']))
    print('total', round(data['length'], 1))
