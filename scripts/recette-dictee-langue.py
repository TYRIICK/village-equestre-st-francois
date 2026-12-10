"""Rejoue le corpus fictif devant le vrai interpréteur PHP, sans base métier."""
import argparse
import ctypes
import json
import math
import os
from pathlib import Path
import runpy
import subprocess
import time

HERE = Path(__file__).resolve().parent
CORPUS = runpy.run_path(str(HERE / "recette-dictee-corpus.py"))
CASES, VARIANTS = CORPUS["CASES"], CORPUS["VARIANTS"]
# Une information déclarée suffit au formulaire local de capture. Le sens de
# l'activité doit en revanche être précisé si l'énoncé emploie un alias ouvert.
COMPLETE = {4, 5, 6, 9, 14, 22, 30, "V1", "V2", "V4", "V5", "V7", "V8", "V10"}


def quantiles(data):
    ordered = sorted(data)
    return {f"p{p}": round(ordered[math.ceil(p / 100 * len(ordered)) - 1], 3) for p in (50, 95)} | {"n": len(data)}


def working_set(process):
    if os.name != "nt":
        return None
    class Counters(ctypes.Structure):
        _fields_ = [("cb", ctypes.c_uint32), ("faults", ctypes.c_uint32),
                    ("peak", ctypes.c_size_t), ("working", ctypes.c_size_t),
                    ("remaining", ctypes.c_size_t * 6)]
    usage = Counters()
    usage.cb = ctypes.sizeof(usage)
    ok = ctypes.windll.psapi.GetProcessMemoryInfo(ctypes.c_void_p(int(process._handle)),
                                                   ctypes.byref(usage), usage.cb)
    clock_values = [ctypes.c_uint64() for _ in range(4)]
    clocks_ok = ctypes.windll.kernel32.GetProcessTimes(ctypes.c_void_p(int(process._handle)),
                           *(ctypes.byref(value) for value in clock_values))
    class MemoryStatus(ctypes.Structure):
        _fields_ = [("length", ctypes.c_uint32), ("load", ctypes.c_uint32),
                    ("physical", ctypes.c_uint64), ("available", ctypes.c_uint64),
                    ("remaining", ctypes.c_uint64 * 5)]
    machine = MemoryStatus()
    machine.length = ctypes.sizeof(machine)
    ram_ok = ctypes.windll.kernel32.GlobalMemoryStatusEx(ctypes.byref(machine))
    return {"rss": usage.working if ok else None, "rss_peak": usage.peak if ok else None,
            "process_cpu_ms": (clock_values[2].value + clock_values[3].value) / 10000 if clocks_ok else None,
            "machine_ram": machine.physical if ram_ok else None, "machine_available": machine.available if ram_ok else None}


def same(actual, expected):
    if isinstance(expected, (int, float)):
        try:
            return float(str(actual).replace(",", ".")) == expected
        except ValueError:
            return False
    return isinstance(actual, str) and actual.casefold() == expected.casefold()


def check(result, expected, utterance):
    """Chaque valeur attendue est comparée à sa personne et à son champ précis."""
    data = result["valeurs"] or {}
    riders = data.get("participants", [])
    output = result["analyse"]
    checks = {}
    if "intent" in expected:
        checks["intention"] = output["intent"] == expected["intent"]
    for field, value in expected.get("fields", {}).items():
        checks[field] = same(data.get(field), value)
    if "riders" in expected:
        checks["effectif"] = len(riders) == len(expected["riders"])
        for i, wanted in enumerate(expected["riders"]):
            rider = riders[i] if i < len(riders) else {}
            for field, value in wanted.items():
                checks[f"cavalier {i+1} {field}"] = same(rider.get(field), value)
    if expected.get("roles"):
        checks["rôles"] = output["declared_values"].get("headcounts") == [
            {"count": 1, "unit": "cavaliers"}, {"count": 1, "unit": "accompagnateurs"}]
    if expected.get("conditional_dates"):
        checks["deux souhaits conditionnels"] = result["details"].get("condition") == "2026-12-10 puis 2026-12-12"
    if expected.get("blocked"):
        checks["bloqué"] = result["bloque"] is True
    if expected.get("question"):
        checks["clarification"] = bool(result["questions"])
    if expected.get("no_time"):
        checks["heure indéterminée"] = not data.get("heure_souhaitee")
    if expected.get("no_weight"):
        checks["poids absent"] = all(p.get("poids") in (None, "") for p in riders)
    if expected.get("no_fields"):
        checks["aucune valeur"] = not any(data.values())
    if expected.get("no_email"):
        checks["courriel indéterminé"] = not data.get("courriel")
    if expected.get("no_riders"):
        checks["aucune attribution"] = not riders
    if expected.get("no_activity"):
        checks["aucun alias"] = not data.get("activite")
    checks["preuves"] = all(isinstance(s, str) and s in utterance for s in output["evidence"])
    return checks


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", type=Path, default=Path("C:/wamp64/bin/php/php8.4.28/php.exe"))
    args = parser.parse_args()
    cmd = [str(args.php), "-n", str(HERE / "recette-dictee-langue.php")]
    results, elapsed, engine, extra_questions = {}, [], [], []
    rss = None
    def run(process, text, expect):
        payload = {"text": text, "instant": expect.get("instant", CORPUS["T0"]),
                   "context": expect.get("context", {})}
        start = time.perf_counter_ns()
        process.stdin.write(json.dumps(payload) + "\n")
        process.stdin.flush()
        reply = json.loads(process.stdout.readline())
        return reply, (time.perf_counter_ns() - start) / 1e6

    with subprocess.Popen(cmd, stdin=subprocess.PIPE, stdout=subprocess.PIPE,
                          text=True, encoding="utf-8") as process:
        run(process, "Prépare une demande.", {})
        for key, (utterance, expected) in (CASES | VARIANTS).items():
            all_checks = {}
            for _ in range(3):
                reply, ms = run(process, utterance, expected)
                checks = check(reply["result"], expected, utterance)
                for name, passed in checks.items():
                    all_checks[name] = all_checks.get(name, True) and passed
                if key in COMPLETE and reply["result"]["questions"] and key not in extra_questions:
                    extra_questions.append(key)
                elapsed.append(ms)
                engine.append(reply["ms"])
            results[key] = all_checks
        rss = working_set(process)
        process.stdin.close()
    cold = []
    for _ in range(10):
        start = time.perf_counter_ns()
        with subprocess.Popen(cmd, stdin=subprocess.PIPE, stdout=subprocess.PIPE,
                              text=True, encoding="utf-8") as process:
            reply, _ = run(process, *CASES[1])
            cold.append((time.perf_counter_ns() - start) / 1e6)
            process.stdin.close()
    intents = [row["intention"] for row in results.values() if "intention" in row]
    fields = [ok for checks in results.values() for name, ok in checks.items() if name not in
              {"intention", "preuves", "bloqué", "clarification", "aucune valeur", "aucune attribution", "aucun alias"}]
    print(json.dumps({"checks": results, "intentions": {"correct": sum(intents), "n": len(intents)},
                      "fields": {"correct": sum(fields), "n": len(fields)},
                      "unnecessary_questions": {"cases": extra_questions, "n_complete": len(COMPLETE)},
                      "ipc_warm_ms": quantiles(elapsed), "interpreter_ms": quantiles(engine),
                      "process_first_response_ms": quantiles(cold), "windows_process": rss,
                      "php_peak_heap_bytes": reply["heap"]}, ensure_ascii=False, indent=2))
    return int(any(not all(row.values()) for row in results.values()))


if __name__ == "__main__":
    raise SystemExit(main())
