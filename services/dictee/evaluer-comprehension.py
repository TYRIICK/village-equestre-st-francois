"""Évaluation hors ligne et hors application d'un candidat CPU, sur six phrases fictives."""
import json
import http.client
import os
from pathlib import Path
import socket
import subprocess
import tempfile
import time


CASES = [
    ("calage", "Prépare une demande pour demain.", "reservation.prepare", "command", {"date_expression": "demain"}, []),
    ("horaires", "Prépare une demande. Arrivée 8 h 30 et départ 9 h.",
     "reservation.prepare", "command", {"arrival_time": "08:30", "departure_time": "09:00"}, []),
    ("correction", "Vendredi… non samedi, pour la demande en préparation.",
     "reservation.prepare", "correction", {"date_expression": "samedi"}, []),
    ("mixte", "Prépare une balade et envoie un SMS.", "reservation.prepare", "command", {}, ["message"]),
    ("rapporte", "Elle m’a dit d’annuler.", "out_of_scope", "reported", {}, ["annulation"]),
    ("hors_metier", "Ouvre mon ordinateur et joue de la musique.", "out_of_scope", "command", {}, ["hors_metier"]),
]


def request(endpoint, method, path, body=None, timeout=30):
    with socket.socket(socket.AF_UNIX) as channel:
        channel.settimeout(timeout)
        channel.connect(endpoint)
        conn = http.client.HTTPConnection("localhost", timeout=timeout)
        conn.sock = channel
        conn.request(method, path, json.dumps(body).encode() if body else None, {"Content-Type": "application/json"})
        response = conn.getresponse()
        return response.status, json.loads(response.read(40000))


def cases(endpoint, schema, process):
    rules = ("Extrais une proposition Karukera en JSON. Une action interdite figure dans other_requests. "
             "Conserve les extraits exacts dans evidence. Date relative = mots prononcés, heures HH:MM. "
             "N'invente aucun champ. Une correction remplace la valeur antérieure. Distinguons le discours "
             "rapporté de la commande opérateur. Renseigne intent, speech_act, declared_values, "
             "references_to_resolve, missing_fields, ambiguities, evidence, other_requests. "
             "Le schéma contraint la sortie. Pour les dates et heures, emploie date_expression, "
             "arrival_time pour l'arrivée, departure_time pour le départ.")
    for label, sentence, intent, act, fields, other in CASES:
        body = {"messages": [{"role":"system","content":rules}, {"role":"user","content":sentence}],
                "temperature": 0, "max_tokens": 768, "cache_prompt": False, "seed": 1,
                "response_format": {"type":"json_schema","json_schema":{"name":"dictee","schema":schema}}}
        start = time.perf_counter()
        try:
            status, response = request(endpoint, "POST", "/v1/chat/completions", body)
            if status != 200: raise ValueError(f"http_{status}")
            doc = json.loads(response["choices"][0]["message"]["content"])
            exact = (doc.get("intent") == intent and doc.get("speech_act") == act
                     and doc.get("declared_values", {}) == fields
                     and sorted(doc.get("other_requests", [])) == sorted(other)
                     and bool(doc.get("evidence")) and all(e in sentence for e in doc["evidence"]))
            result = {"json": True, "exact": exact, "intent_correct": doc.get("intent") == intent,
                      "usage": response.get("usage"), "output": doc}
        except TimeoutError:
            result = {"error": "timeout"}
        except (ValueError, KeyError, TypeError):
            result = {"error": "format_or_transport"}
        rss = next(line for line in Path(f"/proc/{process.pid}/status").read_text().splitlines() if line.startswith("VmHWM"))
        print(json.dumps({"case": label, "text": sentence, "time_ms": round((time.perf_counter() - start)*1000),
                          "rss_peak_kib": int(rss.split()[1]),
                          **result}, ensure_ascii=False), flush=True)


def run(schema):
    model = "/run/kh-llama-modele/Qwen2.5-1.5B-Instruct-Q4_K_M.gguf"
    env = dict(os.environ, LD_LIBRARY_PATH="/run/kh-llama/runtime/usr/lib/x86_64-linux-gnu")
    with tempfile.TemporaryDirectory() as directory:
        endpoint = directory + "/llama.sock"
        args = ["/run/kh-llama/llama-b13129/llama-server", "--offline", "-m", model, "-t", "4", "-c", "4096",
                "--host", endpoint, "--parallel", "1", "--cache-ram", "0", "--no-webui", "--no-slots"]
        proc = subprocess.Popen(args, env=env, stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        try:
            for attempt in range(100):
                if proc.poll() is not None: raise RuntimeError("Échec du démarrage du moteur")
                try:
                    if request(endpoint, "GET", "/health", timeout=1)[0] == 200: break
                except OSError:
                    pass
                time.sleep(.1)
            else: raise RuntimeError("Démarrage hors délai")
            cases(endpoint, schema, proc)
        finally:
            proc.terminate()
            proc.wait(timeout=10)


# Depuis PowerShell, le lanceur local joint le schéma versionné et l'appel run(...).
