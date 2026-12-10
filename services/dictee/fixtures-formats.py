"""Encode la voix fictive syn-04 dans les formats de recette via le PyAV existant sur Ubuntu."""
import base64
import inspect
import io
from pathlib import Path
import subprocess
import zipfile


def encoder_fixtures(wav_source):
    from fractions import Fraction
    import io
    import wave
    import zipfile
    import av
    import numpy as np

    with wave.open(io.BytesIO(wav_source), "rb") as wav:
        assert wav.getnchannels() == 1 and wav.getsampwidth() == 2
        rate = wav.getframerate()
        voice = np.frombuffer(wav.readframes(wav.getnframes()), dtype="<i2")

    formats = [
        ("syn-04.mp3", "mp3", "libmp3lame", 44100, "mono", None),
        ("syn-04.m4a", "ipod", "aac", 44100, "mono", None),
        ("syn-04.aac", "adts", "aac", 44100, "mono", None),
        ("syn-04-avec-image.mp4", "mp4", "aac", 44100, "mono", None),
        ("syn-04.ogg", "ogg", "libopus", 48000, "mono", None),
        ("syn-04.webm", "webm", "libopus", 48000, "mono", None),
        ("syn-04.flac", "flac", "flac", rate, "mono", None),
        ("syn-04-stereo.wav", "wav", "pcm_s32le", 96000, "stereo", None),
        ("syn-04-limite.wav", "wav", "pcm_s16le", rate, "mono", rate * 30),
        ("syn-04-limite.m4a", "ipod", "aac", 44100, "mono", rate * 30),
        ("syn-04-long.flac", "flac", "flac", rate, "mono", rate * 30 + rate // 10),
    ]
    bundle = io.BytesIO()
    with zipfile.ZipFile(bundle, "w", compression=zipfile.ZIP_DEFLATED) as files:
        for name, container, codec, output_rate, layout, length in formats:
            samples = voice if length is None else np.resize(voice, length)
            source = av.AudioFrame.from_ndarray(samples.reshape(1, -1), format="s16", layout="mono")
            source.sample_rate = rate
            source.pts = 0
            source.time_base = Fraction(1, rate)
            output = io.BytesIO()
            with av.open(output, mode="w", format=container) as target:
                stream = target.add_stream(codec, rate=output_rate)
                stream.layout = layout
                if container == "mp4":
                    video = target.add_stream("mpeg4", rate=1)
                    video.width = video.height = 32
                    image = av.VideoFrame.from_ndarray(np.zeros((32, 32, 3), dtype=np.uint8), format="rgb24")
                    target.mux(video.encode(image))
                    target.mux(video.encode(None))
                convert = av.AudioResampler(format=stream.codec_context.format.name, layout=layout,
                                            rate=output_rate)
                for frame in convert.resample(source) + convert.resample(None):
                    target.mux(stream.encode(frame))
                target.mux(stream.encode(None))
            if name == "syn-04-limite.m4a":
                with av.open(io.BytesIO(output.getvalue())) as check:
                    track = check.streams.audio[0]
                    assert track.duration * track.time_base == 30, (track.duration, track.time_base)
            files.writestr(name, output.getvalue())

        # Conteneur multimédia valide avec une seule image, sans piste audio.
        output = io.BytesIO()
        with av.open(output, mode="w", format="mp4") as target:
            stream = target.add_stream("mpeg4", rate=1)
            stream.width = stream.height = 32
            frame = av.VideoFrame.from_ndarray(np.zeros((32, 32, 3), dtype=np.uint8), format="rgb24")
            target.mux(stream.encode(frame))
            target.mux(stream.encode(None))
        files.writestr("syn-sans-audio.mp4", output.getvalue())
    return bundle.getvalue()


def main():
    local = Path(__file__).resolve().parents[2] / ".local/dictee-dev"
    source = base64.b64encode((local / "syn-04.wav").read_bytes()).decode("ascii")
    # La voix fictive et le code d'encodage transitent en mémoire. Aucun fichier posé sur Ubuntu.
    program = inspect.getsource(encoder_fixtures) + (
        "\nimport base64, sys\nsys.stdout.buffer.write(encoder_fixtures(base64.b64decode(" + repr(source) + ")))\n")
    process = subprocess.run(["ssh", "-T", "-o", "BatchMode=yes", "-o", "ConnectTimeout=5", "ubuntu-serveur",
                              "/home/smoon/smoon-voice/.venv/bin/python -I -"], input=program.encode(),
                             stdout=subprocess.PIPE, check=True, timeout=60)
    with zipfile.ZipFile(io.BytesIO(process.stdout)) as files:
        for filename in ("syn-04.mp3", "syn-04.m4a", "syn-04.aac", "syn-04-avec-image.mp4",
                         "syn-04.ogg", "syn-04.webm", "syn-04.flac",
                         "syn-04-stereo.wav", "syn-04-limite.wav", "syn-04-limite.m4a", "syn-04-long.flac",
                         "syn-sans-audio.mp4"):
            audio = files.read(filename)
            (local / filename).write_bytes(audio)
            print(f"{filename} · {len(audio)} octets")


if __name__ == "__main__":
    main()
