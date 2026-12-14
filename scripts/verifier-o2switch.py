"""Vérifie les DNS, HTTPS et les routes publiques du Haras en lecture seule."""

import argparse
from contextlib import closing
from html.parser import HTMLParser
from http.client import HTTPException, HTTPSConnection
from ipaddress import IPv4Address
import json
import socket
import ssl


class LoginPage(HTMLParser):
    def __init__(self):
        super().__init__()
        self.form_methods = []
        self.has_password_form = False

    def handle_starttag(self, tag, attrs):
        fields = dict(attrs)
        if tag == "form":
            self.form_methods.append((fields.get("method") or "").lower())
        if tag == "input" and self.form_methods and self.form_methods[-1] == "post":
            self.has_password_form |= (fields.get("type") or "").lower() == "password"

    def handle_endtag(self, tag):
        if tag == "form" and self.form_methods:
            self.form_methods.pop()


def verify_dns(host, expected_ip):
    records = socket.getaddrinfo(host, 443, family=socket.AF_INET, type=socket.SOCK_STREAM)
    addresses = {record[4][0] for record in records}
    if addresses != {expected_ip}:
        raise ValueError(f"IPv4 attendue {expected_ip}, reçue : {', '.join(sorted(addresses))}")


class OriginHTTPSConnection(HTTPSConnection):
    def __init__(self, host, ip):
        super().__init__(host, timeout=10)
        self.ip = ip

    def connect(self):
        # Le nom public reste utilisé pour le SNI et la validation du certificat.
        with socket.create_connection((self.ip, self.port), self.timeout) as connection:
            self.sock = ssl.create_default_context().wrap_socket(connection, server_hostname=self.host)


def get_page(host, ip, path, expected_type):
    with closing(OriginHTTPSConnection(host, ip)) as connection:
        connection.request("GET", path)
        response = connection.getresponse()
        if response.status != 200:
            raise ValueError(f"HTTP {response.status}")
        if response.headers.get_content_type() != expected_type:
            raise ValueError(f"type de contenu attendu : {expected_type}")
        return response.read(256 * 1024).decode(response.headers.get_content_charset() or "utf-8")


def verify_api(host, ip):
    payload = json.loads(get_page(host, ip, "/api/health", "application/json"))
    if not isinstance(payload, dict) or payload.get("ok") is not True:
        raise ValueError('réponse attendue : {"ok":true}')


def verify_admin(host, ip):
    page = LoginPage()
    page.feed(get_page(host, ip, "/admin/connexion", "text/html"))
    if not page.has_password_form:
        raise ValueError("formulaire de connexion POST avec mot de passe introuvable")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--ip", type=IPv4Address, default="109.234.166.148", help="adresse IPv4 o2switch attendue")
    args = parser.parse_args()
    ip = str(args.ip)
    failed = False

    for subdomain, check_route in (("api", verify_api), ("admin", verify_admin)):
        host = f"{subdomain}.leharasadventures.com"
        try:
            verify_dns(host, ip)
        except (OSError, ValueError) as error:
            print(f"ÉCHEC {host} DNS système · {error}")
            failed = True
        else:
            print(f"OK {host} DNS système · {ip}")

        try:
            check_route(host, ip)
        except ssl.SSLCertVerificationError as error:
            print(f"ÉCHEC {host} certificat HTTPS sur {ip} · {error.verify_message}")
            failed = True
        except (OSError, HTTPException, ValueError) as error:
            print(f"ÉCHEC {host} HTTPS ou route sur {ip} · {error}")
            failed = True
        else:
            print(f"OK {host} HTTPS et route sur {ip}")
    return int(failed)


if __name__ == "__main__":
    raise SystemExit(main())
