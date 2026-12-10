"""Entrée SSH à commande imposée. Transmet une seule requête au socket local."""
import socket
import sys

MAX_LINE = 4 * ((16 * 1024 * 1024 + 2) // 3) + 512
try:
    request = sys.stdin.buffer.readline(MAX_LINE + 1)
    if len(request) > MAX_LINE:
        sys.stdout.buffer.write(b'{"error":"audio_too_large"}\n')
        sys.exit(0)
    if not request.endswith(b"\n"):
        raise ValueError()
    with socket.socket(socket.AF_UNIX) as channel:
        channel.settimeout(85)
        channel.connect("/run/karukera-dictee/asr.sock")
        channel.sendall(request)
        with channel.makefile("rb") as response:
            result = response.readline(12_001)
        if len(result) > 12_000 or not result.endswith(b"\n"):
            raise ValueError()
        sys.stdout.buffer.write(result)
except (OSError, ValueError):
    sys.stdout.buffer.write(b'{"error":"unavailable"}\n')
