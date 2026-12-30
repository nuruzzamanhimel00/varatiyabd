"""Join picture and sound: python finish.py <name>  ->  out/<name>.mp4 (sound at -14 LUFS, the YouTube level)."""
import json, pathlib, subprocess, sys

OUT = pathlib.Path(__file__).parent / 'out'
name = sys.argv[1]
target = 'loudnorm=I=-14:TP=-1.5:LRA=11'
heard = subprocess.run(['ffmpeg', '-hide_banner', '-i', str(OUT / f'{name}.wav'), '-af', f'{target}:print_format=json', '-f', 'null', '-'],
                       capture_output=True, text=True, encoding='utf-8').stderr
m = json.loads(heard[heard.rindex('{'):heard.rindex('}') + 1])
gain = -14 - float(m['input_i'])
# A plain gain with a limiter keeps the balance between voice and music as it was mixed.
subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', str(OUT / f'{name}-silent.mp4'), '-i', str(OUT / f'{name}.wav'),
                '-af', f'volume={gain:.2f}dB,alimiter=limit=0.82:level=false', '-c:v', 'copy', '-c:a', 'aac', '-b:a', '192k', '-ar', '48000',
                '-movflags', '+faststart', str(OUT / f'{name}.mp4')], check=True)
