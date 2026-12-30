"""Speak every line of script.json into out/voice/<id>.wav (48 kHz mono, silence trimmed).

A line is spoken again only when its text or voice changed. To use a person's recording,
put it at recordings/<id>.wav: it then replaces the generated one.
"""
import asyncio, hashlib, json, pathlib, subprocess
import edge_tts

HERE = pathlib.Path(__file__).parent
OUT = HERE / 'out' / 'voice'
TRIM = ('silenceremove=start_periods=1:start_threshold=-48dB,areverse,'
        'silenceremove=start_periods=1:start_threshold=-48dB,areverse,apad=pad_dur=0.05')


async def main():
    OUT.mkdir(parents=True, exist_ok=True)
    script = json.loads((HERE / 'script.json').read_text('utf-8'))
    limit = asyncio.Semaphore(4)

    async def speak(line):
        wav, mark = OUT / f"{line['id']}.wav", OUT / f"{line['id']}.key"
        recording = HERE / 'recordings' / f"{line['id']}.wav"
        voice = script['voices'][line['who']]
        text = line.get('say', line['text'])
        key = str(recording.stat().st_mtime) if recording.exists() else hashlib.sha1(json.dumps([text, voice]).encode()).hexdigest()
        if wav.exists() and mark.exists() and mark.read_text() == key:
            return
        source = recording
        if not recording.exists():
            source = OUT / f"{line['id']}.mp3"
            async with limit:
                # The service now and then answers with no sound at all.
                for attempt in range(8):
                    try:
                        await edge_tts.Communicate(text, voice['voice'], rate=voice['rate'], pitch=voice['pitch']).save(str(source))
                        break
                    except edge_tts.exceptions.NoAudioReceived:
                        if attempt == 7:
                            raise RuntimeError(f"No sound for line {line['id']} ({voice['voice']})")
                        await asyncio.sleep(0.5 + attempt / 2)
        subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', str(source), '-af', TRIM, '-ar', '48000', '-ac', '1', str(wav)], check=True)
        mark.write_text(key)

    lines = [line for scene in script['scenes'] for line in scene['lines']]
    failed = [r for r in await asyncio.gather(*map(speak, lines), return_exceptions=True) if r]
    if failed:
        raise SystemExit('\n'.join(map(str, failed)))


asyncio.run(main())
