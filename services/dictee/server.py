"""Transcription Karukera sur socket Unix. Un seul calcul CPU à la fois."""
import base64
import hmac
import io
import json
import multiprocessing
import os
import resource
import socketserver
import threading
import time
from fractions import Fraction
from pathlib import Path

SOCKET = "/run/karukera-dictee/asr.sock"
MODEL = "/opt/karukera-dictee/model/snapshots/536b0662742c02347bc0e980a01041f333bce120"
PROJECT = "karukera.operator_booking"
MAX_AUDIO = 16 * 1024 * 1024
MAX_LINE = 4 * ((MAX_AUDIO + 2) // 3) + 512
SAMPLE_RATE = 16_000
MAX_SECONDS = 30
MAX_TEXT = 2_000


class AudioError(ValueError):
    """Un code fixe destiné à l'interface, indépendant des métadonnées du fichier."""


def decode_request(raw, token):
    if len(raw) > MAX_LINE:
        raise AudioError("audio_too_large")
    if not raw.endswith(b"\n"):
        raise ValueError()
    msg = json.loads(raw)
    if not isinstance(msg, dict):
        raise ValueError()
    field = "audio" if "audio" in msg else "wav"
    if set(msg) != {"version", "project", "token", field}:
        raise ValueError()
    if msg["version"] != "1.0" or msg["project"] != PROJECT or not isinstance(msg["token"], str):
        raise PermissionError()
    if not hmac.compare_digest(msg["token"].encode(), token):
        raise PermissionError()
    if not isinstance(msg[field], str):
        raise ValueError()
    audio = base64.b64decode(msg[field], validate=True)
    if len(audio) > MAX_AUDIO:
        raise AudioError("audio_too_large")
    if not audio or (field == "wav" and audio[:4] not in (b"RIFF", b"RIFX", b"RF64", b"BW64")):
        raise AudioError("audio_invalid")
    return audio


def audio_container(data):
    """Choix fermé d'un démultiplexeur sur signature, avant toute ouverture par FFmpeg."""
    header = data[:16]
    if header.startswith(b"ID3"):
        size = header[6:10]
        if len(size) != 4 or any(byte & 0x80 for byte in size):
            raise AudioError("audio_invalid")
        # La taille ID3v2 est un entier synchsafe. Le footer v2.4 est facultatif.
        end = 10 + (size[0] << 21) + (size[1] << 14) + (size[2] << 7) + size[3]
        if header[3] == 4 and header[5] & 0x10:
            end += 10
        header = data[end:end + 16]
    if header[:4] in (b"RIFF", b"RIFX", b"RF64", b"BW64") and header[8:12] == b"WAVE":
        return "wav"
    if header[:4] == b"FORM" and header[8:12] in (b"AIFF", b"AIFC"):
        return "aiff"
    if header[4:8] in (b"ftyp", b"moov", b"mdat", b"free", b"wide", b"skip"):
        return "mov"
    if header.startswith(b"OggS"):
        return "ogg"
    if header.startswith(b"fLaC"):
        return "flac"
    if header.startswith(b"\x1a\x45\xdf\xa3"):
        return "matroska"
    if header.startswith((b"#!AMR\n", b"#!AMR-WB\n")):
        return "amr"
    if header == bytes.fromhex("3026b2758e66cf11a6d900aa0062ce6c"):
        return "asf"
    if len(header) >= 2 and header[0] == 0xff and header[1] & 0xe0 == 0xe0:
        return "mp3" if header[1] & 0x06 else "aac"
    raise AudioError("audio_unsupported")


def decode_audio(data):
    import av
    import numpy as np

    def deny_reference(*_):
        raise PermissionError("external_media_disabled")

    samples = bytearray()
    maximum_samples = SAMPLE_RATE * MAX_SECONDS
    def append(frames):
        for frame in frames:
            if len(samples) // 2 + frame.samples > maximum_samples:
                raise AudioError("audio_too_long")
            samples.extend(frame.to_ndarray().tobytes())

    # Le flux fourni est l'unique source. Tout démultiplexeur de playlist est exclu.
    options = {"protocol_whitelist": "none", "enable_drefs": "0", "use_absolute_path": "0",
               "max_streams": "16", "probesize": "1048576", "analyzeduration": "2000000"}
    fmt = audio_container(data)
    if fmt == "wav":
        verify_wave_chunks(data)
    with av.open(io.BytesIO(data), format=fmt, mode="r", container_options=options,
                 io_open=deny_reference, metadata_errors="replace") as container:
        if not container.streams.audio:
            raise AudioError("audio_no_track")
        stream = container.streams.audio[0]
        conversion = av.AudioResampler(format="s16", layout="mono", rate=SAMPLE_RATE)
        first_time = None
        decoded_duration = Fraction(0)
        # MP4 peut spécifier une dernière unité AAC plus courte que le bloc du décodeur.
        # N'appliquer cette durée qu'au dernier paquet, lorsque la fin de piste la confirme.
        track_end = None
        if fmt == "mov" and stream.codec_context.name in ("aac", "aac_fixed") and stream.duration is not None:
            track_end = ((stream.start_time or 0) + stream.duration) * stream.time_base
        trimmed_tail = False
        for frame in container.decode(stream):
            if trimmed_tail:
                raise AudioError("audio_invalid")
            if not 1 <= frame.sample_rate <= 384_000 or not 1 <= len(frame.layout.channels) <= 16:
                raise AudioError("audio_unsupported")
            current = None if frame.pts is None or frame.time_base is None else frame.pts * frame.time_base
            if track_end is not None and current is not None and frame.duration and frame.samples <= 2048:
                packet_length = frame.duration * frame.time_base
                valid_samples = packet_length * frame.sample_rate
                if (current + packet_length == track_end and valid_samples.denominator == 1
                        and 0 < valid_samples < frame.samples):
                    frame.pts = None
                    fifo = av.AudioFifo()
                    fifo.write(frame)
                    frame = fifo.read(int(valid_samples))
                    trimmed_tail = True
            frame_duration = Fraction(frame.samples, frame.sample_rate)
            decoded_duration += frame_duration
            if decoded_duration > MAX_SECONDS:
                raise AudioError("audio_too_long")
            if current is not None:
                if first_time is None:
                    first_time = current
                # Un conteneur peut horodater en millisecondes. Tolérer un tic d'arrondi.
                if current - first_time + frame_duration > MAX_SECONDS + stream.time_base:
                    raise AudioError("audio_too_long")
            frame.pts = None
            append(conversion.resample(frame))
        append(conversion.resample(None))
    if not samples:
        raise AudioError("audio_invalid")
    return np.frombuffer(samples, dtype=np.int16).astype(np.float32) / 32768


def verify_wave_chunks(data):
    """Un lecteur tolérant peut transcrire le début d'un RIFF tronqué sans signaler la fin manquante."""
    order = "big" if data[:4] == b"RIFX" else "little"
    declared = int.from_bytes(data[4:8], order)
    if declared not in (0, 0xffffffff) and declared + 8 > len(data):
        raise AudioError("audio_invalid")
    offset = 12
    for _ in range(4096):
        if offset + 8 > len(data):
            return
        kind = data[offset:offset+4]
        size = int.from_bytes(data[offset+4:offset+8], order)
        if kind == b"data" and size in (0, 0xffffffff):
            return
        if offset + 8 + size > len(data):
            raise AudioError("audio_invalid")
        offset += 8 + size + size % 2
    raise AudioError("audio_unsupported")


def worker(channel):
    import av
    from faster_whisper import WhisperModel

    av.logging.set_level(av.logging.PANIC)
    start = time.perf_counter()
    engine = WhisperModel(MODEL, device="cpu", compute_type="int8", cpu_threads=4, local_files_only=True)
    load_ms = round((time.perf_counter() - start) * 1000)
    while True:
        channel.send("ready")
        audio = channel.recv_bytes()
        start, cpu = time.perf_counter(), time.process_time()
        asr_ms = 0
        signal = segments = None
        try:
            signal = decode_audio(audio)
        except AudioError as error:
            result = {"error": str(error)}
        except av.error.DecoderNotFoundError:
            result = {"error": "audio_unsupported"}
        except (ValueError, av.error.FFmpegError, OSError, EOFError):
            result = {"error": "audio_invalid"}
        else:
            channel.send("decoded")
        decode_ms = round((time.perf_counter() - start) * 1000)
        if signal is not None:
            start = time.perf_counter()
            try:
                segments, info = engine.transcribe(signal, language="fr", beam_size=3)
                text = " ".join(s.text.strip() for s in segments).strip()
                if not text or len(text) > MAX_TEXT:
                    result = {"error": "empty_or_too_long"}
                else:
                    result = {"text": text, "audio_ms": round(info.duration * 1000)}
            except Exception:
                result = {"error": "inference"}
            asr_ms = round((time.perf_counter() - start) * 1000)
        result.update(load_ms=load_ms, decode_ms=decode_ms, asr_ms=asr_ms,
                      cpu_ms=round((time.process_time() - cpu) * 1000),
                      rss_peak_kib=resource.getrusage(resource.RUSAGE_SELF).ru_maxrss)
        channel.send(result)
        load_ms = 0
        del audio, signal, result
        text = ""
        segments = None


class Engine:
    def __init__(self):
        self.lock = threading.Lock()
        self.process = None
        self.channel = None

    def infer(self, audio):
        entered = time.perf_counter()
        if not self.lock.acquire(timeout=30):
            return {"error": "queue_timeout"}
        queue_ms = round((time.perf_counter() - entered) * 1000)
        try:
            if self.process is None or not self.process.is_alive():
                self.close()
                ctx = multiprocessing.get_context("spawn")
                self.channel, child = ctx.Pipe()
                self.process = ctx.Process(target=worker, args=(child,), daemon=True)
                self.process.start()
                child.close()
            # L'initialisation du modèle peut échouer avant la première lecture.
            # Le worker signale sa disponibilité avant de recevoir le bloc audio.
            if not self.channel.poll(10) or self.channel.recv() != "ready":
                self.close()
                return {"error": "inference_timeout"}
            self.channel.send_bytes(audio)
            if not self.channel.poll(8):
                self.close()
                return {"error": "decode_timeout"}
            result = self.channel.recv()
            if result == "decoded":
                if not self.channel.poll(30):
                    self.close()
                    return {"error": "inference_timeout"}
                result = self.channel.recv()
            return {**result, "queue_ms": queue_ms}
        except (BrokenPipeError, OSError, EOFError):
            self.close()
            return {"error": "inference"}
        finally:
            self.lock.release()

    def close(self):
        if self.process is not None:
            self.process.kill()
            self.process.join()
            self.process.close()
            self.process = None
        if self.channel is not None:
            self.channel.close()
            self.channel = None


class Server(socketserver.ThreadingUnixStreamServer):
    daemon_threads = True
    request_queue_size = 5

    def __init__(self):
        self.slots = threading.BoundedSemaphore(5)
        self.engine = Engine()
        self.token = (Path(os.environ["CREDENTIALS_DIRECTORY"]) / "project-token").read_bytes().strip()
        if len(self.token) < 32:
            raise RuntimeError("credential_missing")
        super().__init__(SOCKET, Handler)

    def process_request(self, request, address):
        if not self.slots.acquire(blocking=False):
            try:
                request.sendall(b'{"error":"queue_full"}\n')
            finally:
                self.shutdown_request(request)
            return
        super().process_request(request, address)

    def process_request_thread(self, request, address):
        try:
            super().process_request_thread(request, address)
        finally:
            self.slots.release()

    def handle_error(self, request, address):
        print("asr_connection_closed", flush=True)


class Handler(socketserver.StreamRequestHandler):
    timeout = 8

    def handle(self):
        try:
            audio = decode_request(self.rfile.readline(MAX_LINE + 1), self.server.token)
            result = self.server.engine.infer(audio)
        except PermissionError:
            result = {"error": "forbidden"}
        except AudioError as error:
            result = {"error": str(error)}
        except (ValueError, KeyError, TypeError, EOFError, OSError):
            result = {"error": "audio_invalid"}
        self.wfile.write(json.dumps(result, ensure_ascii=False).encode() + b"\n")


if __name__ == "__main__":
    os.umask(0o077)
    with Server() as server:
        server.serve_forever()
