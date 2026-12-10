"""Mesures réelles de SSH + ASR sur des enregistrements synthétiques."""
import argparse
import base64
import concurrent.futures
import json
import math
import subprocess
import time
from pathlib import Path

LOCAL = Path(__file__).resolve().parents[2] / ".local" / "dictee-dev"
SSH = ["ssh", "-F", str(LOCAL / "ssh_config"), "-i", str(LOCAL / "identity"), "-T", "ubuntu-serveur"]


def request(index=1, *, fixture=None, field="audio", **overrides):
    audio = (LOCAL / (fixture or f"syn-{index:02}.wav")).read_bytes()
    msg = dict(version="1.0", project="karukera.operator_booking",
               token=(LOCAL / "project-token").read_text().strip())
    msg[field] = base64.b64encode(audio).decode()
    msg.update(overrides)
    start = time.perf_counter()
    run = subprocess.run(SSH, input=json.dumps(msg).encode() + b"\n", capture_output=True, timeout=90, check=True)
    result = json.loads(run.stdout)
    return {**result, "total_ms": round((time.perf_counter() - start) * 1000)}


def summary(rows):
    metrics = {}
    for key in ["queue_ms", "load_ms", "decode_ms", "asr_ms", "total_ms", "cpu_ms", "rss_peak_kib"]:
        values = sorted(r[key] for r in rows if key in r)
        if values:
            metrics[key] = {f"p{q}": values[math.ceil(q / 100 * len(values)) - 1] for q in (50, 95)}
    return {"n": len(rows), **metrics}


def check_formats():
    rows = []
    for name in ("syn-04.mp3", "syn-04.m4a", "syn-04.aac", "syn-04-avec-image.mp4", "syn-04.ogg",
                 "syn-04.webm", "syn-04.flac", "syn-04-stereo.wav", "syn-04-limite.wav", "syn-04-limite.m4a"):
        result = request(fixture=name)
        text = result.get("text", "").lower()
        assert "balade en main" in text and ("11" in text or "onze" in text), (name, result)
        rows.append({"fixture": name, "bytes": (LOCAL / name).stat().st_size, "text": result["text"],
                     "decode_ms": result["decode_ms"], "asr_ms": result["asr_ms"], "total_ms": result["total_ms"]})
    errors = {
        "30,1 s": request(fixture="syn-04-long.flac")["error"],
        "vidéo muette": request(fixture="syn-sans-audio.mp4")["error"],
        "format texte": request(audio=base64.b64encode(b"fixture texte").decode())["error"],
        "WAV tronqué": request(audio=base64.b64encode(b"RIFF\x00\x00\x00\x00WAVE").decode())["error"],
    }
    assert errors == {"30,1 s": "audio_too_long", "vidéo muette": "audio_no_track",
                      "format texte": "audio_unsupported", "WAV tronqué": "audio_invalid"}, errors
    legacy = request(4, field="wav")
    assert "balade en main" in legacy.get("text", "").lower(), legacy
    return {"formats": rows, "refus": errors, "compatibilité_wav": True}


def main():
    args = argparse.ArgumentParser()
    group = args.add_mutually_exclusive_group()
    group.add_argument("--formats", action="store_true", help="Vérifier les imports et leurs limites")
    group.add_argument("--cold", action="store_true", help="Redémarrer le service de démonstration dix fois")
    options = args.parse_args()
    if options.formats:
        print(json.dumps(check_formats(), indent=2, ensure_ascii=False))
        return
    controls = {
        "jeton": request(token="0" * 64)["error"],
        "projet": request(project="syn-other")["error"],
        "wav": request(field="wav", wav="eA==")["error"],
        "structure": request(unexpected=True)["error"],
    }
    assert controls == {"jeton": "forbidden", "projet": "forbidden", "wav": "audio_invalid",
                        "structure": "audio_invalid"}, controls
    first = request()
    assert "text" in first, first
    warm = [request(i) for _ in range(3) for i in [1, 2, 3]]
    for item in warm:
        assert item.get("text") and item["load_ms"] == 0, item
    result = {"controls": controls, "warm": summary(warm), "synthetic_transcripts": [r["text"] for r in warm[:3]]}
    if options.cold:
        entries = []
        for index in range(10):
            subprocess.run(["ssh", "-o", "BatchMode=yes", "-o", "ConnectTimeout=5", "ubuntu-serveur",
                            "sudo -n systemctl restart karukera-dictee.service && "
                            "for i in 1 2 3 4 5; do sudo -n test -S /run/karukera-dictee/asr.sock && exit 0; "
                            "sleep 0.1; done; exit 1"], check=True, timeout=10)
            entry = request(index % 3 + 1)
            assert entry.get("text") and entry["load_ms"] > 0, entry
            entries.append(entry)
        result["cold"] = summary(entries)
    with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
        parallel = list(pool.map(request, [1, 1]))
    assert all(r.get("text") for r in parallel) and max(r["queue_ms"] for r in parallel) > 0, parallel
    result["concurrent"] = summary(parallel)
    print(json.dumps(result, indent=2, ensure_ascii=False))


if __name__ == "__main__":
    main()
