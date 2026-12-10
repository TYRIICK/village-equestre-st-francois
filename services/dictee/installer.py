"""Installation depuis PowerShell via ssh ubuntu-serveur, avec le modèle déjà présent."""
import io
import os
from pathlib import Path
import secrets
import subprocess
import tarfile


HERE = Path(__file__).resolve().parent
LOCAL = HERE.parents[1] / ".local" / "dictee-dev"
SSH = ["ssh", "-o", "BatchMode=yes", "-o", "StrictHostKeyChecking=yes", "-o", "ConnectTimeout=5"]


def main():
    # Vérifier le véritable hôte via la configuration de l'opérateur avant de créer le transport applicatif.
    subprocess.run([*SSH, "ubuntu-serveur", "true"], check=True)
    options = subprocess.check_output([*SSH, "-G", "ubuntu-serveur"], text=True).splitlines()
    hostname = next(line.split(maxsplit=1)[1] for line in options if line.startswith("hostname "))
    port = next(line.split(maxsplit=1)[1] for line in options if line.startswith("port "))
    LOCAL.mkdir(parents=True, exist_ok=True)
    identity, token = LOCAL / "identity", LOCAL / "project-token"
    if not identity.exists():
        subprocess.run(["ssh-keygen", "-q", "-t", "ed25519", "-N", "", "-C", "karukera-s01-dictee",
                        "-f", str(identity)], check=True)
    if not token.exists():
        with token.open("x", encoding="ascii") as output:
            output.write(secrets.token_hex(32))
        token.chmod(0o600)
    if os.name == "nt":
        principal = subprocess.check_output(["whoami", "/user", "/fo", "csv", "/nh"], text=True).strip()
        sid = principal.split(",")[-1].strip('"')
        for secret in [token, identity]:
            subprocess.run(["icacls", str(secret), "/inheritance:r", "/grant:r", f"*{sid}:F"],
                           check=True, stdout=subprocess.DEVNULL)
    cfg = LOCAL / "ssh_config"
    config_text = (f"Host ubuntu-serveur\n HostName {hostname}\n Port {port}\n User karukera-dictee\n"
                   " BatchMode yes\n IdentitiesOnly yes\n IdentityAgent none\n ClearAllForwardings yes\n"
                   " RequestTTY no\n StrictHostKeyChecking yes\n ConnectTimeout 5\n")
    if cfg.exists() and cfg.read_text(encoding="ascii") != config_text:
        backup = LOCAL / f"ssh_config.{secrets.token_hex(4)}.bak"
        backup.write_bytes(cfg.read_bytes())
    cfg.write_text(config_text, encoding="ascii")
    # Transmettre code, clé PUBLIQUE et jeton. L'archive ne quitte pas les mémoires et le répertoire SSH privé.
    with io.BytesIO() as data:
        with tarfile.open(fileobj=data, mode="w") as archive:
            for path in [HERE / "server.py", HERE / "gateway.py", HERE / "karukera-dictee.service",
                         HERE / "install.sh", LOCAL / "identity.pub", token]:
                content = path.read_bytes().replace(b"\r\n", b"\n")
                info = tarfile.TarInfo(path.name)
                info.mode, info.size = 0o600, len(content)
                archive.addfile(info, io.BytesIO(content))
        remote = ('set -eu; umask 077; stage=$(mktemp -d); trap \'rm -r -- "$stage"\' EXIT; '
                  'cd "$stage"; tar -xf -; sudo -n /bin/sh ./install.sh')
        subprocess.run([*SSH, "ubuntu-serveur", remote], input=data.getvalue(), check=True)
    print("Service installé. Configuration de développement dans .local/dictee-dev/.")


if __name__ == "__main__":
    main()
