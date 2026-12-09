"""Vérifie par HTTP les documents, ancres et ressources du site public local."""

import argparse
from collections import defaultdict, deque
from html.parser import HTMLParser
import re
from urllib.error import HTTPError
from urllib.parse import unquote, urldefrag, urljoin, urlsplit
from urllib.request import build_opener, HTTPCookieProcessor


class PublicDocument(HTMLParser):
    def __init__(self):
        super().__init__()
        self.ids = set()
        self.links = set()
        self.assets = set()

    def handle_starttag(self, tag, attrs):
        values = dict(attrs)
        if values.get("id"):
            self.ids.add(values["id"])
        if tag == "a" and values.get("href"):
            self.links.add(values["href"])
        if tag in {"source", "img", "script"} and values.get("src"):
            self.assets.add(values["src"])
        if tag in {"source", "img"} and values.get("srcset"):
            self.assets.update(item.strip().split()[0] for item in values["srcset"].split(",") if item.strip())
        if tag == "link" and values.get("rel") in {"stylesheet", "icon", "preload"} and values.get("href"):
            self.assets.add(values["href"])
        if tag == "use" and values.get("href") and not values["href"].startswith("#"):
            self.assets.add(values["href"])


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--base", default="http://127.0.0.1:8084")
    base = parser.parse_args().base.rstrip("/")
    origin = urlsplit(base)
    if origin.scheme != "http" or origin.hostname != "127.0.0.1" or origin.path:
        parser.error("Une origine HTTP en boucle locale est nécessaire.")
    client = build_opener(HTTPCookieProcessor())
    pending = deque([base + path for path in ("/", "/index.html", "/admin-guichet-groupes.html?profil=organisateur")])
    documents, assets, failures = {}, set(), set()
    anchors = defaultdict(set)
    edges = set()
    extra_fragments = defaultdict(set)

    def fetch(url):
        try:
            with client.open(url, timeout=15) as result:
                if urlsplit(result.url).netloc != origin.netloc:
                    raise ValueError("Redirection hors origine locale.")
                return result.headers.get_content_type(), result.read()
        except HTTPError as error:
            failures.add(f"{error.code} {urlsplit(url).path}")
            return "", b""

    def local_target(parent, reference):
        target, fragment = urldefrag(urljoin(parent, reference))
        parts = urlsplit(target)
        if parts.scheme == origin.scheme and parts.netloc == origin.netloc:
            return target, unquote(fragment)
        return None, ""

    while pending:
        page = pending.popleft()
        if page in documents:
            continue
        if len(documents) >= 500:
            raise RuntimeError("Plus de 500 documents, vérifier la génération des liens.")
        media_type, content = fetch(page)
        document = PublicDocument()
        documents[page] = document
        if media_type != "text/html":
            failures.add(f"Document HTML absent {urlsplit(page).path}")
            continue
        document.feed(content.decode("utf-8"))
        for href in document.links:
            target, fragment = local_target(page, href)
            if target:
                if urlsplit(target).path.startswith("/admin") and "profil=organisateur" not in target:
                    failures.add(f"Lien interne administratif dans la vitrine {urlsplit(page).path}")
                    continue
                edges.add((page, target, fragment))
                if fragment:
                    anchors[target].add(fragment)
                pending.append(target)
        for src in document.assets:
            target, fragment = local_target(page, src)
            if target:
                assets.add(target)
                if fragment:
                    extra_fragments[target].add(fragment)

    for target, fragments in anchors.items():
        for missing in fragments - documents[target].ids:
            failures.add(f"Ancre absente {urlsplit(target).path}#{missing}")

    seen = set()
    pending = deque(assets)
    while pending:
        asset = pending.popleft()
        if asset in seen:
            continue
        seen.add(asset)
        media_type, data = fetch(asset)
        if not data:
            failures.add(f"Ressource vide {urlsplit(asset).path}")
        if media_type == "text/css":
            for value in re.findall(r"url\(\s*['\"]?([^)'\"]+)", data.decode("utf-8")):
                target, _ = local_target(asset, value.strip())
                if target:
                    pending.append(target)
        if extra_fragments[asset]:
            symbols = PublicDocument()
            symbols.feed(data.decode("utf-8"))
            for missing in extra_fragments[asset] - symbols.ids:
                failures.add(f"Symbole absent {urlsplit(asset).path}#{missing}")
    print(f"{len(documents)} documents ou variantes, {len(edges)} liens contextualisés, "
          f"{sum(map(len, anchors.values()))} ancres, {len(seen)} ressources, {len(failures)} anomalies.")
    for failure in sorted(failures):
        print(failure)
    return bool(failures)


if __name__ == "__main__":
    raise SystemExit(main())
