"""Music, ambience and voices for a film: python sound.py <name>  ->  out/<name>.wav

Every sound is computed here, so nothing in the sound track belongs to anyone else.
The tune is one small motif in D; each scene plays it its own way (see MUSIC).
"""
import functools, json, pathlib, sys, wave
from concurrent.futures import ProcessPoolExecutor
import numpy as np

HERE = pathlib.Path(__file__).parent
RATE = 48000
rng = np.random.default_rng(7)


def hz(note):
    """Semitones above D4 to a frequency."""
    return 293.665 * 2 ** (note / 12)


def times(seconds):
    return np.arange(int(seconds * RATE)) / RATE


def put(track, at, sound, gain=1.0, pan=0.0):
    """Add a mono sound to a stereo track; pan -1 is left, 1 is right."""
    start = int(at * RATE)
    if start >= len(track) or start < 0:
        return
    sound = sound[:len(track) - start]
    angle = (pan + 1) * np.pi / 4
    track[start:start + len(sound), 0] += sound * gain * np.cos(angle) * 1.414
    track[start:start + len(sound), 1] += sound * gain * np.sin(angle) * 1.414


def band(sound, low, high):
    """Keep the part of a sound between two frequencies, with soft edges."""
    # A round length keeps the transform fast.
    size = -(-len(sound) // 4800) * 4800
    spectrum = np.fft.rfft(sound, size)
    f = np.fft.rfftfreq(size, 1 / RATE)
    shape = 1 / (1 + (low / np.maximum(f, 1)) ** 4) / (1 + (f / high) ** 4)
    return np.fft.irfft(spectrum * shape, size)[:len(sound)]


def noise(seconds, low, high):
    sound = band(rng.standard_normal(int(seconds * RATE)), low, high)
    return sound / np.std(sound)


# Instruments -----------------------------------------------------------------

@functools.lru_cache(256)
def piano(note, seconds=3.2, touch=1.0):
    t, f = times(seconds), hz(note)
    out = np.zeros_like(t)
    for k in range(1, 9):
        partial = f * k * np.sqrt(1 + 0.0004 * k * k)
        if partial < 15000:
            level = touch ** (k * 0.35) / k ** 1.55
            out += level * np.exp(-t * (0.75 + 0.55 * k) * (f / 300) ** 0.4) * np.sin(2 * np.pi * partial * t + k)
    knock = noise(0.03, 200, 2500) * np.exp(-times(0.03) * 190) * 0.05
    out[:len(knock)] += knock
    out *= np.minimum(1, t / 0.004) * np.minimum(1, (seconds - t) / 0.25)
    return out * 0.3


@functools.lru_cache(256)
def pluck(note, seconds=1.6):
    """A plucked string (dotara-like)."""
    period = int(RATE / hz(note))
    line = np.convolve(rng.uniform(-1, 1, period), np.ones(5) / 5, 'same')
    out = np.empty(int(seconds * RATE))
    for i in range(0, len(out), period):
        piece = out[i:i + period]
        piece[:] = line[:len(piece)]
        line = 0.996 * (0.55 * line + 0.45 * np.roll(line, 1))
    return out * np.minimum(1, (seconds - times(seconds)) / 0.1) * 0.5


@functools.lru_cache(256)
def pad(notes, seconds):
    t = times(seconds)
    out = np.zeros_like(t)
    for note in notes:
        for detune in (-0.05, 0.05):
            f = hz(note + detune)
            out += np.sin(2 * np.pi * f * t + rng.uniform(0, 6)) + 0.3 * np.sin(4 * np.pi * f * t + rng.uniform(0, 6)) + 0.1 * np.sin(6 * np.pi * f * t)
    return out / (2 * len(notes)) * np.minimum(1, t / 1.6) * np.clip((seconds - t) / 1.8, 0, 1)


@functools.lru_cache(256)
def flute(note, seconds=1.2):
    t = times(seconds)
    shake = 0.006 * np.sin(2 * np.pi * 5.2 * t) * np.clip((t - 0.25) / 0.4, 0, 1)
    phase = 2 * np.pi * np.cumsum(hz(note) * (1 + shake)) / RATE
    air = band(rng.standard_normal(len(t)), 1200, 5000) * 0.05
    return (np.sin(phase) + 0.22 * np.sin(2 * phase) + 0.06 * np.sin(3 * phase) + air) * np.clip(t / 0.09, 0, 1) * np.clip((seconds - t) / 0.16, 0, 1)


@functools.lru_cache(256)
def bass(note, seconds=1.4):
    t = times(seconds)
    return (np.sin(2 * np.pi * hz(note) * t) + 0.25 * np.sin(4 * np.pi * hz(note) * t)) * np.exp(-t * 2.2) * np.minimum(1, t / 0.01) * np.minimum(1, (seconds - t) / 0.1)


@functools.lru_cache(256)
def drum(kind):
    """Hand drum: `low` with a bending pitch, `high` a dry tap."""
    t = times(0.5)
    if kind == 'low':
        return np.sin(2 * np.pi * (72 * t - 26 * np.exp(-t * 14) / 14)) * np.exp(-t * 9)
    return (np.sin(2 * np.pi * 330 * t) * np.exp(-t * 34) + 0.12 * band(rng.standard_normal(len(t)), 1500, 6000) * np.exp(-t * 60)) * 0.7


def room(track, seconds=2.2, amount=0.22):
    """A soft hall around the music."""
    n = int(seconds * RATE)
    size = 1 << int(np.ceil(np.log2(len(track) + n)))
    out = track.copy()
    for side in (0, 1):
        tail = band(rng.standard_normal(n), 180, 5200) * np.exp(-times(seconds) * 3.1)
        tail /= np.sqrt(np.sum(tail ** 2))
        out[:, side] += amount * np.fft.irfft(np.fft.rfft(track[:, side], size) * np.fft.rfft(tail, size), size)[:len(track)]
    return out


# Music -----------------------------------------------------------------------
# The motif: "looking" climbs and falls back; only at the end of the film does it reach the top.

LOOKING = [(0, 4), (1, 7), (2, 9), (3.5, 7), (4, 4), (5, 2), (6, 0)]


def alone(m, length):
    """Scene 1: one slow piano over a held chord."""
    beat = 0.92
    for bar, (chord, root) in enumerate([((-12, -5, 2), -24), ((-15, -8, 0), -27), ((-17, -10, -5), -29), ((-17, -8, -5), -17)]):
        at = 0.4 + bar * beat * 7
        if at < length:
            put(m, at, pad(chord, min(beat * 7 + 1.8, length - at + 1.5)), 0.075)
            put(m, at, piano(root + 12, 4, 0.7), 0.4, -0.2)
    for turn in range(3):
        for place, note in LOOKING:
            at = 1.2 + (turn * 8 + place) * beat
            if at < length - 0.6:
                put(m, at, piano(note if turn != 1 else note - 5, 3.4, 0.8), 0.62 if place in (0, 2) else 0.5, 0.15)


def weary(m, length):
    """Scene 2: the same notes on strings, with a tired walking beat."""
    beat = 0.56
    roots = [-24, -27, -29, -31]
    chords = [(-12, -5, 2), (-15, -8, 0), (-17, -10, -5), (-19, -12, -7)]
    for i in range(int((length - 1.2) / beat)):
        at, bar = 0.2 + i * beat, i // 4 % 4
        if i % 4 == 0:
            put(m, at, bass(roots[bar] + 12, 1.8), 0.17)
            put(m, at, pad(chords[bar], min(beat * 4 + 1.4, length - at + 1)), 0.055)
            put(m, at, drum('low'), 0.13)
        if i % 4 == 2:
            put(m, at, drum('high'), 0.07, 0.2)
        put(m, at, pluck(chords[bar][(0, 2, 1, 2)[i % 4]] + 12, 1.3), 0.17, -0.25)
    for place, note in LOOKING:
        at = 0.2 + (place + 1) * beat * 2
        if at < length - 1:
            put(m, at, piano(note, 2.6, 0.8), 0.42, 0.2)


def let_down(m, length):
    """The phone call: hopeful for four notes, then the tune does not go on."""
    for i, note in enumerate((4, 7, 9, 11)):
        put(m, 0.3 + i * 0.62, piano(note, 3, 0.9), 0.4, 0.15)
        put(m, 0.3 + i * 0.62, pluck(note - 12, 1.4), 0.12, -0.2)
    put(m, 3.4, pad((-15, -8, -5, 0), max(2, length - 3.4 + 1)), 0.085)
    for at, note in ((6.4, 7), (7.6, 4), (8.8, 2), (10.4, 0)):
        if at < length - 0.8:
            put(m, at, piano(note, 4, 0.6), 0.44, 0.1)
            put(m, at, piano(note - 24, 4, 0.5), 0.26, -0.2)


CHORDS = [(-12, -8, -5), (-15, -12, -8), (-7, -3, 0), (-5, -1, 2)]


def groove(m, start, stop, beat, gain=1.0, tap=True):
    """Plucked strings, bass and hand drum going round four chords."""
    i = 0
    while start + i * beat / 2 < stop:
        at, step, bar = start + i * beat / 2, i % 8, i // 8 % 4
        chord = CHORDS[bar]
        put(m, at, pluck(chord[(0, 2, 1, 2, 0, 2, 1, 2)[step]] + 12, 0.9), 0.17 * gain, -0.3)
        if step in (0, 4):
            put(m, at, bass(chord[0] - 12, 1.1), 0.17 * gain)
        if step == 0:
            put(m, at, pad(chord, min(beat * 4 + 1, stop - at + 1.2)), 0.05 * gain)
        if tap and step in (0, 3, 4):
            put(m, at, drum('low'), 0.15 * gain)
        if tap and step in (2, 6, 7):
            put(m, at, drum('high'), 0.08 * gain, 0.25)
        i += 1


def friday(m, length):
    """Scene 2b: a light tune that stops when the calendar comes."""
    groove(m, 0.1, 4.5, 0.42, 0.9)
    for i, note in enumerate((7, 9, 12, 9, 7, 4, 7, 9)):
        put(m, 0.5 + i * 0.42, flute(note, 0.42), 0.13, 0.2)
    for at, note in ((5.0, 4), (6.0, 2), (7.0, 0), (8.0, -5)):
        put(m, at, piano(note, 3, 0.6), 0.42)
    put(m, 5.0, pad((-15, -8, -3), length - 4), 0.07)


def stranger(m, length):
    """Scene 3: a flute looks for the motif over slow strings."""
    beat = 0.8
    for bar in range(int(length / (beat * 4)) + 1):
        at = 0.2 + bar * beat * 4
        if at < length - 1:
            chord = [(-12, -5, 0), (-15, -8, 0), (-17, -10, -5), (-17, -8, -5)][bar % 4]
            put(m, at, pad(chord, min(beat * 4 + 1.6, length - at + 1.5)), 0.08)
            for k in range(4):
                put(m, at + k * beat, pluck(chord[(0, 1, 2, 1)[k]] + 12, 1.5), 0.13, -0.3)
    for turn in range(3):
        for place, note in LOOKING:
            at = 0.8 + (turn * 7.4 + place) * beat
            if at < length - 1:
                put(m, at, flute(note - (0 if turn != 1 else 3), beat * (1.4 if place in (2, 6) else 0.95)), 0.13, 0.15)


def homely(m, length):
    """Scene 4a: strings alone, close and warm."""
    groove(m, 0.3, length - 0.6, 0.62, 0.95, tap=False)
    for turn in range(2):
        for place, note in LOOKING:
            at = 1.5 + (turn * 8 + place) * 0.95
            if at < length - 1:
                put(m, at, pluck(note, 1.8), 0.24, 0.25)


def errand(m, length):
    """Scene 4b: the same strings, walking."""
    groove(m, 0.1, length - 0.5, 0.5, 1)
    for i, note in enumerate((0, 2, 4, 7, 4, 2, 0, -3)):
        put(m, 0.8 + i * 1.0, pluck(note, 1.3), 0.2, 0.25)


def almost_still(m, length):
    """Scene 5: one long chord and a few notes that do not find each other."""
    put(m, 0.1, pad((-24, -12, -5, 2), length * 0.55 + 2), 0.12)
    put(m, length * 0.5, pad((-29, -17, -8, 0), length * 0.5 + 1.8), 0.12)
    for at, note in ((1.2, 9), (3.4, 7), (6.2, 4), (9.0, 9), (11.6, 7), (13.8, 2), (15.6, 0)):
        if at < length - 1:
            put(m, at, piano(note, 4, 0.7), 0.42, 0.3 if note > 5 else -0.3)


def dawning(m, length):
    """Scene 6: the motif comes back and, for the first time, keeps climbing."""
    put(m, 0.4, pad((-12, -5, 0, 4), 5), 0.08)
    for i, note in enumerate((-8, -5, -3, 0, 4, 7, 9, 12)):
        put(m, 1.6 + i * 0.36, piano(note, 3, 0.8 + i * 0.03), 0.3 + i * 0.03, -0.4 + i * 0.1)
    put(m, 4.6, pad((-12, -5, 0, 4, 12), length - 4), 0.12)
    put(m, 4.6, bass(-24, 2.4), 0.24)
    for at, note in ((4.6, 12), (5.4, 7), (6.2, 9), (7.0, 12), (7.4, 14), (8.2, 12), (9.4, 7), (10.2, 9)):
        put(m, at, piano(note, 3, 1), 0.36, 0.15)
    groove(m, 6.2, length, 0.5, 0.6)


def lively(m, length):
    """Scene 7, all five parts in one breath."""
    beat = 0.46
    groove(m, 0, length - 0.3, beat, 1.15)
    tune = [(0, 4), (1, 7), (2, 9), (3.5, 7), (4, 12), (5, 9), (6, 7), (8, 9), (9, 7), (10, 4), (11.5, 2), (12, 4), (14, 7)]
    voices = [piano, pluck, flute]
    turn = 0
    while turn * 16 * beat < length - 2:
        for place, note in tune:
            at = (turn * 16 + place) * beat
            if at < length - 1:
                play = voices[turn % 3]
                put(m, at, play(note, 0.8 if play is flute else 1.8), {piano: 0.38, pluck: 0.24, flute: 0.11}[play], 0.2)
        turn += 1


def home(m, length):
    """Scene 8: everybody together, slower and warm."""
    beat = 0.56
    put(m, 0, pad((-12, -5, 0, 4), 4.5), 0.1)
    groove(m, 4.4, length - 0.4, beat, 1)
    for place, note in LOOKING:
        put(m, 0.6 + place * 0.62, piano(note, 3, 0.9), 0.44, 0.1)
    for i, (place, note) in enumerate([(0, 7), (1, 9), (2, 12), (4, 9), (5, 7), (6, 9), (8, 12), (9, 14), (10, 16), (12, 14), (13, 12), (14, 9), (16, 12), (18, 14)]):
        at = 4.6 + place * beat
        if at < length - 0.8:
            put(m, at, flute(note - 12, beat * 1.7), 0.1, -0.2)
            put(m, at, piano(note, 2.6, 1), 0.36, 0.15)


def arrived(m, length):
    """Scene 9: the motif reaches the top and stays there."""
    groove(m, 0, 6.6, 0.5, 0.9)
    for at, note in ((0.2, 4), (0.7, 7), (1.2, 9), (1.95, 7), (2.4, 12), (3.4, 9), (3.9, 12), (4.4, 14), (5.4, 12), (6.0, 14), (6.8, 16)):
        put(m, at, piano(note, 3.4, 1), 0.42, 0.1)
        put(m, at, piano(note - 12, 3, 0.8), 0.18, -0.2)
    put(m, 6.8, pad((-24, -12, -5, 0, 4, 12), length - 6), 0.15)
    for i, note in enumerate((-12, -5, 0, 4, 7, 12, 16)):
        put(m, 6.8 + i * 0.09, piano(note, 5, 1), 0.34, -0.5 + i * 0.16)


# A piece may run on through the next scenes: how many scenes it covers.
RUNS = {'s7a': 5}
MUSIC = {'s1': alone, 's2a': weary, 's2b': friday, 's2c': let_down, 's3': stranger, 's4a': homely, 's4b': errand,
         's5': almost_still, 's6': dawning, 's7a': lively, 's8': home, 's9': arrived}


# Ambience --------------------------------------------------------------------

def swell(sound, up=0.6, down=0.6):
    t = times(len(sound) / RATE)
    return sound * np.clip(t / up, 0, 1) * np.clip((t[-1] - t) / down, 0, 1)


def raining(a, length, gain):
    for side in (-0.8, 0.8):
        put(a, 0, swell(noise(length, 900, 9000) * 0.5 + noise(length, 200, 900) * 0.35), gain * 0.05, side)
    for _ in range(int(length * 11)):
        t = times(0.05)
        f = rng.uniform(900, 2600)
        put(a, rng.uniform(0.3, max(0.4, length - 0.4)), np.sin(2 * np.pi * f * t * (1 + t * 6)) * np.exp(-t * 130), gain * rng.uniform(0.01, 0.045), rng.uniform(-0.9, 0.9))


def bell(a, at, gain, pan):
    """Rickshaw bell: two quick rings."""
    t = times(0.9)
    for k in range(7):
        ring = sum(np.sin(2 * np.pi * f * t) * w for f, w in ((2310, 1), (3870, 0.6), (5420, 0.35))) * np.exp(-t * 9)
        put(a, at + k * 0.062 + (0.28 if k > 3 else 0), ring, gain * 0.05, pan + k * 0.04)


def steps(a, start, stop, gap, gain, pan=0.0):
    while start < stop:
        put(a, start, noise(0.09, 300, 2400) * np.exp(-times(0.09) * 48), gain * 0.05 * rng.uniform(0.7, 1.1), pan)
        start += gap


def street(a, scene, lines):
    raining(a, scene['length'], 1)
    bell(a, 1.0, 0.9, -0.6)
    bell(a, 2.9, 0.6, 0)
    steps(a, lines['103']['start'] - 1, lines['104']['start'] + 0.2, 0.48, 0.8, 0.3)
    steps(a, lines['104']['start'] - 1.2, lines['104']['start'] + 0.5, 0.5, 0.9, -0.3)
    for i in range(9):
        t = times(0.16)
        put(a, lines['105']['start'] + 1 + i * 0.42, np.sin(2 * np.pi * (560 + i % 3 * 90) * t * (1 + t * 3)) * np.exp(-t * 30), 0.06, (i % 3 - 1) * 0.3)


def office(a, scene, lines):
    length = scene['length']
    put(a, 0, swell(noise(length, 60, 320), 0.4, 0.4), 0.018)
    at = 0.4
    while at < lines['202']['start'] - 0.4:
        put(a, at, noise(0.03, 1200, 6000) * np.exp(-times(0.03) * 170), 0.03 * rng.uniform(0.6, 1), rng.uniform(-0.15, 0.15))
        at += rng.uniform(0.08, 0.2)
    for i in range(int(length)):
        put(a, i + 0.3, noise(0.02, 2500, 7000) * np.exp(-times(0.02) * 260), 0.028, 0.25)


def call(a, scene, lines):
    raining(a, scene['length'], 0.55)
    # Two rings before somebody picks up, and three beeps when they hang up.
    for at in (0.1, 0.9):
        t = times(0.55)
        put(a, at, (np.sin(2 * np.pi * 440 * t) + np.sin(2 * np.pi * 480 * t)) * np.clip(t / 0.02, 0, 1) * np.clip((0.55 - t) / 0.02, 0, 1), 0.017, 0.25)
    for i in range(3):
        t = times(0.16)
        put(a, lines['206']['end'] + 0.25 + i * 0.3, np.sin(2 * np.pi * 425 * t) * np.clip(t / 0.01, 0, 1) * np.clip((0.16 - t) / 0.01, 0, 1), 0.02, 0.25)


def crowd(a, length, gain):
    """Many people talking far away: noise shaped like speech."""
    for side in (-0.7, 0, 0.7):
        level = np.interp(times(length), np.arange(0, length + 1, 0.16), rng.uniform(0.35, 1, len(np.arange(0, length + 1, 0.16))))
        put(a, 0, swell(noise(length, 260, 1100) * level), gain * 0.02, side)


def tone(f, seconds, fall):
    t = times(seconds)
    return np.sin(2 * np.pi * f * t) * np.exp(-t * fall) * np.minimum(1, t / 0.004)


def knock(a, at, gain, pan=0.0, low=250, high=2200, fall=45):
    put(a, at, noise(0.16, low, high) * np.exp(-times(0.16) * fall), gain, pan)


def shutter(a, at, seconds, gain):
    for i in range(int(seconds * 26)):
        knock(a, at + i / 26, gain * rng.uniform(0.5, 1), rng.uniform(-0.2, 0.2), 700, 5000, 70)


def birds(a, length, gain):
    at = 0.3
    while at < length - 0.6:
        pan, base = rng.uniform(-0.9, 0.9), rng.uniform(2600, 4200)
        for k in range(rng.integers(2, 5)):
            t = times(0.09)
            put(a, at + k * 0.13, np.sin(2 * np.pi * (base * t + 5200 * t * t)) * np.sin(np.pi * t / 0.09), gain * 0.03, pan)
        at += rng.uniform(0.7, 1.7)


def bat(a, at):
    put(a, at, tone(720, 0.14, 38) + 0.6 * tone(1480, 0.14, 60), 0.16, 0.1)
    knock(a, at, 0.07, 0.1)


def ground(a, scene, lines):
    birds(a, 5.2, 0.8)
    crowd(a, 5.2, 0.5)
    bat(a, lines['203']['start'] + 1)
    for i in range(4):
        # A pen crosses out each Friday.
        at = lines['204']['start'] - 0.5 + 0.9 + i * 0.62
        knock(a, at, 0.02, 0.3, 1500, 7000, 22)
        knock(a, at + 0.13, 0.02, 0.35, 1500, 7000, 22)


def station(a, scene, lines):
    crowd(a, lines['304']['start'], 1.2)
    for at, f in ((0.7, 392), (1.15, 392), (4.1, 330)):
        t = times(0.36)
        put(a, at, sum(np.sin(2 * np.pi * f * k * t) / k for k in (1, 2, 3, 5)) * np.clip(t / 0.02, 0, 1) * np.clip((0.36 - t) / 0.05, 0, 1), 0.026, -0.5)
    put(a, 1.8, swell(noise(6, 50, 200), 0.6, 4), 0.035, -0.5)
    steps(a, 0.2, 3.2, 0.5, 0.8)
    rest = np.zeros((int((scene['length'] - lines['304']['start'] + 0.5) * RATE), 2))
    raining(rest, len(rest) / RATE, 0.5)
    i = int((lines['304']['start'] - 0.5) * RATE)
    a[i:i + len(rest)] += rest[:len(a) - i]


def kitchen(a, scene, lines):
    for at in (0.5, 0.86, 6.6, 9.0, 13.4, 15.2):
        put(a, at, tone(2350, 0.4, 14) + 0.5 * tone(3900, 0.4, 20), 0.02, 0.4)
    for at in range(0, int(scene['length']), 1):
        knock(a, at + 0.5, 0.007, -0.6, 2000, 6000, 200)


def market(a, scene, lines):
    crowd(a, scene['length'], 1.4)
    bell(a, 0.9, 0.5, 0.6)
    steps(a, 0.2, scene['length'] - 0.5, 0.47, 0.6, 0.4)


def lonely(a, scene, lines):
    raining(a, scene['length'], 0.5)
    put(a, 0, swell(noise(scene['length'], 120, 420), 2, 2), 0.012)
    for i in range(5):
        knock(a, lines['502']['end'] + 0.45 + 0.9 + i * 0.22, 0.02, 0.2, 400, 2500, 30)
    steps(a, lines['504']['start'] - 0.6, scene['length'] - 0.6, 0.24, 0.6)


def magic(a, scene, lines):
    part = np.zeros((int(2.2 * RATE), 2))
    raining(part, 2.2, 0.5)
    a[:len(part)] += part * np.linspace(1, 0, len(part))[:, None]
    put(a, 1.7, swell(noise(1.5, 900, 5000), 0.7, 0.7), 0.016)
    for i in range(9):
        put(a, 0.8 + i * 0.26, tone(hz(24 + (0, 4, 7, 9, 12, 16, 19, 21, 24)[i]), 1.1, 5), 0.02, rng.uniform(-0.8, 0.8))
    for i in range(4):
        put(a, lines['602']['start'] + 0.5 + i * 0.42, tone(hz(12 + (0, 4, 7, 12)[i]), 0.7, 8), 0.05, (-0.5, -0.5, 0.5, 0.5)[i])


def clicks(*moments):
    def play(a, scene, lines):
        for at in moments_of(moments, lines):
            put(a, at, tone(1250, 0.08, 60) + 0.5 * tone(2500, 0.08, 90), 0.045)
        put(a, 0, swell(noise(0.6, 600, 4000), 0.3, 0.25), 0.012)
    return play


def moments_of(moments, lines):
    return [lines[name][edge] + shift for name, edge, shift in moments]


def ringing(a, scene, lines):
    clicks(('707', 'start', 0.35), ('707', 'end', -1.3))(a, scene, lines)
    for i in range(2):
        t = times(0.6)
        put(a, lines['707']['end'] - 1.0 + i * 0.95, (np.sin(2 * np.pi * 440 * t) + np.sin(2 * np.pi * 480 * t)) * np.clip(t / 0.02, 0, 1) * np.clip((0.6 - t) / 0.02, 0, 1), 0.02, -0.2)


def posting(a, scene, lines):
    clicks(('708', 'end', -0.75), ('710', 'start', 0.25), ('710', 'start', 1.25))(a, scene, lines)
    for i in range(3):
        knock(a, lines['708']['start'] + 1.45 + i * 0.3, 0.05, 0, 1500, 8000, 60)
    knock(a, lines['709']['start'] + 1.4, 0.2, 0, 60, 900, 22)


def morning(a, scene, lines):
    birds(a, lines['803']['start'], 1)
    put(a, 1.1, swell(noise(1.3, 1500, 7000), 0.2, 0.3), 0.014, 0.3)
    shutter(a, lines['801']['end'] + 1.0, 1.0, 0.06)
    for i in range(6):
        put(a, lines['802']['start'] + i * 0.31, tone(4100 + 500 * (i % 2), 0.2, 24), 0.02, 0.1)
    third = (lines['803']['end'] - lines['803']['start']) / 3
    put(a, lines['803']['start'] + third * 1.2, tone(2350, 0.4, 14), 0.025, 0.3)
    bat(a, lines['803']['start'] + third * 1.95 + 1.15)


def nothing(a, scene, lines):
    birds(a, 3, 0.5)


AMBIENCE = {
    's1': street, 's2a': office, 's2b': ground, 's2c': call, 's3': station, 's4a': kitchen, 's4b': market, 's5': lonely, 's6': magic,
    's7a': clicks(('701', 'start', 0.1), ('701', 'start', 0.75), ('701', 'end', 0.05), ('702', 'start', 0.9)),
    's7b': clicks(('703', 'start', 0.6), ('703', 'start', 0.82), ('703', 'start', 1.04), ('703', 'start', 1.26), ('704', 'end', -2)),
    's7c': clicks(('706', 'start', 0.05), ('706', 'start', 0.9), ('706', 'start', 1.2), ('706', 'start', 1.95)),
    's7d': ringing, 's7e': posting, 's8': morning, 's9': nothing,
}


# Mix -------------------------------------------------------------------------

def spoken(name):
    with wave.open(str(HERE / 'out' / 'voice' / f'{name}.wav')) as file:
        sound = np.frombuffer(file.readframes(file.getnframes()), np.int16).astype(float) / 32768
    # Every voice equally loud, measured where it speaks.
    loud = np.abs(sound) > 0.02
    return sound / np.sqrt(np.mean(sound[loud] ** 2)) * 0.13


def smoothed(level, up, down):
    """Follow a 100 Hz control curve, quickly up and slowly down (seconds)."""
    out, now = np.empty_like(level), 0.0
    for i, value in enumerate(level):
        now += (value - now) * (1 - np.exp(-0.01 / (up if value > now else down)))
        out[i] = now
    return out


def save(path, sound):
    with wave.open(str(path), 'wb') as file:
        file.setnchannels(sound.shape[1])
        file.setsampwidth(2)
        file.setframerate(RATE)
        file.writeframes((np.clip(sound, -1, 1) * 32767).astype(np.int16).tobytes())


def played(job):
    """The music or the ambience of one scene; the same seed gives the same sound every time."""
    global rng
    kind, scene, run = job
    rng = np.random.default_rng([ord(c) for c in kind + scene['id']])
    # Two seconds longer than the picture, so one scene rings into the next.
    part = np.zeros((int((run + 2) * RATE), 2))
    if kind == 'music':
        MUSIC[scene['id']](part, run)
    else:
        AMBIENCE[scene['id']](part, scene, {line['id']: line for line in scene['lines']})
    return part


def main(name):
    film = json.loads((HERE / 'out' / f'{name}.json').read_text('utf-8'))
    size = int(film['length'] * RATE)
    music, ambience, voices = (np.zeros((size, 2)) for _ in range(3))
    talking = np.zeros(int(film['length'] * 100) + 1)
    jobs = []
    for i, scene in enumerate(film['scenes']):
        run = sum(s['length'] for s in film['scenes'][i:i + RUNS.get(scene['id'], 1)])
        jobs += [(kind, scene, run) for kind, table in (('music', MUSIC), ('ambience', AMBIENCE)) if scene['id'] in table]
    with ProcessPoolExecutor(2) as pool:
        for (kind, scene, _), part in zip(jobs, pool.map(played, jobs)):
            at = int(scene['start'] * RATE)
            part = part[:size - at]
            (music if kind == 'music' else ambience)[at:at + len(part)] += part
    for scene in film['scenes']:
        start = scene['start']
        for line in scene['lines']:
            put(voices, start + line['start'], spoken(line['id']))
            talking[int((start + line['start'] - 0.15) * 100):int((start + line['end'] + 0.1) * 100)] = 1
    music = room(music)
    duck = np.interp(np.arange(size) / RATE, np.arange(len(talking)) / 100, smoothed(talking, 0.12, 0.5))[:, None]
    music *= 1.1 * (1 - 0.78 * duck)
    ambience *= 1 - 0.5 * duck
    end = np.clip((film['length'] - np.arange(size) / RATE) / 1.2, 0, 1)[:, None]
    mix = (voices + (music + ambience) * end)
    for scene in film['scenes']:
        piece = slice(int(scene['start'] * RATE), int((scene['start'] + scene['length']) * RATE))
        still, heard = duck[piece, 0] < 0.3, duck[piece, 0] > 0.9
        db = lambda x: 20 * np.log10(np.sqrt(np.mean(x ** 2)) + 1e-9)
        print(f"{scene['id']:4} music alone {db(music[piece][still]):6.1f}  under voice {db(music[piece][heard]):6.1f}  ambience {db(ambience[piece]):6.1f}")
    during = duck[:, 0] > 0.9
    level = lambda x: 20 * np.log10(np.sqrt(np.mean(x ** 2)) + 1e-9)
    print(f"voice {level(voices[during]):.1f} dB, music under it {level(music[during]):.1f}, ambience under it {level(ambience[during]):.1f}; music alone {level(music[~during]):.1f}")
    save(HERE / 'out' / f'{name}.wav', np.tanh(mix * 1.1) / 1.1)


if __name__ == '__main__':
    main(sys.argv[1])
