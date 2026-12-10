#!/bin/sh
# Depuis la zone de transfert SSH. Le modèle et son environnement restent en place.
set -eu
umask 077
name=karukera-dictee
dest=/opt/$name
conf=/etc/$name
unit=/etc/systemd/system/$name.service
asr=/home/smoon/smoon-voice/.venv
model=/home/smoon/.cache/huggingface/hub/models--Systran--faster-whisper-small
revision=536b0662742c02347bc0e980a01041f333bce120
test "$(id -u)" = 0
test -x "$asr/bin/python"
test -r "$model/snapshots/$revision/model.bin"
test "$(wc -c < project-token)" -eq 64
grep -Eq '^ssh-ed25519 [A-Za-z0-9+/=]+( [^[:cntrl:]]*)?$' identity.pub
if [ -e "$dest" ] || [ -e "$conf" ] || [ -e "$unit" ] || id "$name" >/dev/null 2>&1; then
    test -f "$dest/.kh-s01-asr" || { echo 'Conflit de chemin ou de compte existant' >&2; exit 1; }
    backup=$(mktemp -d /var/backups/karukera-dictee.XXXXXXXX)
    cp -a "$dest" "$backup/application"
    cp -a "$conf" "$backup/configuration"
    cp -a "$unit" "$backup/"
    echo "Sauvegarde de la configuration sous $backup"
else
    useradd --system --user-group --home-dir "$dest/ssh" --shell /bin/sh "$name"
fi
install -d -m 0755 "$dest" "$dest/venv" "$dest/model" "$dest/ssh" "$dest/ssh/.ssh"
install -d -m 0755 "$dest/blobs" "$dest/blobs/42"
touch "$dest/blobs/42/429ffc84492c1122da005d7274fc397bf142fe12066eb7e4612dc25c579db2ea"
install -m 0644 server.py gateway.py "$dest"
touch "$dest/.kh-s01-asr"
# SSH impose ce programme pour cette seule clé. Le compte technique ne possède aucune clé privée.
{ printf '%s' 'restrict,command="/usr/bin/python3 -I -B /opt/karukera-dictee/gateway.py" '; cat identity.pub; } > "$dest/ssh/.ssh/authorized_keys"
chmod 0644 "$dest/ssh/.ssh/authorized_keys"
install -d -m 0700 "$conf"
install -m 0600 project-token "$conf/project-token"
install -m 0644 karukera-dictee.service "$unit"
systemd-analyze verify "$unit"
systemctl daemon-reload
systemctl enable "$name.service"
systemctl restart "$name.service"
systemctl is-active "$name.service"
