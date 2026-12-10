"""Contrôle du parcours de démonstration. Voir LIRE-MOI.md pour les dépendances."""
import argparse
import base64
import functools
import hashlib
import json
import os
import re
import shutil
import socket
import subprocess
import tempfile
import threading
import time
import urllib.request
from contextlib import contextmanager
from html.parser import HTMLParser
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import unquote, urljoin, urlsplit

import tinycss2
from websockets.sync.client import connect

ROOT = Path(__file__).resolve().parent
PAGES = ["index.html", "client-vitrine.html", "client-reservation.html",
         "admin-exploitation.html", "admin-guichet-groupes.html", "admin-caisse.html"]
VOID = set("area base br col embed hr img input link meta param source track wbr".split())
BANNED = re.compile(r"\b(?:Lorem ipsum|TODO|Test)\b", re.I)


class Markup(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.stack, self.ids, self.hrefs, self.assets, self.words = [], set(), [], [], []
    def handle_starttag(self, name, attrs):
        keys = [k for k, _ in attrs]
        assert len(keys) == len(set(keys)), (name, keys)
        a = dict(attrs)
        if "id" in a:
            assert a["id"] not in self.ids, a["id"]
            self.ids.add(a["id"])
        if name == "a": self.hrefs.append(a["href"])
        if name in {"img","script"} and "src" in a: self.assets.append(a["src"])
        if name == "link": self.assets.append(a["href"])
        if name == "img": assert "alt" in a, a
        if name not in VOID: self.stack.append(name)
    def handle_endtag(self, name):
        assert self.stack and self.stack.pop() == name, (name, self.stack[-4:])
    def handle_startendtag(self, name, attrs):
        self.handle_starttag(name, attrs)
        if name not in VOID: self.handle_endtag(name)
    def handle_data(self, data):
        if not {"script","style"}.intersection(self.stack): self.words.append(data)


def static_checks():
    html, navigation = {}, set()
    for name in PAGES:
        tree = Markup()
        data = (ROOT/name).read_text(encoding="utf-8")
        tree.feed(data); tree.close()
        assert not tree.stack and 'lang="fr"' in data and not BANNED.search(" ".join(tree.words)), name
        html[name] = tree
        for asset in tree.assets:
            assert not urlsplit(asset).netloc and (ROOT/asset).is_file(), (name, asset)
    for name, tree in html.items():
        for href in tree.hrefs:
            link = urlsplit(urljoin("http://local/"+name,href))
            dest = unquote(link.path[1:])
            assert link.netloc == "local" and dest in html, href
            if link.fragment: assert link.fragment in html[dest].ids, href
            navigation.add(dest+("?" + link.query if link.query else "")+("#" + link.fragment if link.fragment else ""))
    def rules(nodes):
        for n in nodes:
            if n.type in ("whitespace","comment"): continue
            assert n.type != "error", (n.source_line, n.message)
            if n.type=="at-rule" and n.content and n.lower_at_keyword in {"media","supports","keyframes","layer"}:
                rules(tinycss2.parse_rule_list(n.content))
            elif n.type=="qualified-rule" or (n.type=="at-rule" and n.content):
                for d in tinycss2.parse_declaration_list(n.content,skip_whitespace=True,skip_comments=True):
                    assert d.type!="error",(d.source_line,d.message)
    css=list(ROOT.rglob("*.css"))
    for f in css:
        raw=f.read_text(); rules(tinycss2.parse_stylesheet(raw))
        for path in re.findall(r'url\(["\x27]?([^"\x27)]+)',raw):
            assert (f.parent/path).is_file(), (f,path)
    js=list(ROOT.rglob("*.js"))
    for f in js: subprocess.run([shutil.which("node") or "node","--check",str(f)],check=True,capture_output=True)
    spec=json.loads((ROOT/"mock-data.js").read_text().split("window.HARAS = ",1)[1].strip().rstrip(";"))
    assert [a["id"] for a in spec["audits"]]==list(range(1,18))
    assert all(len(a["options"])==2 and a["pages"] and a["constat"] and a["question"] for a in spec["audits"])
    assert len(spec["references"])==10 and len(spec["produits"])==5 and len(spec["stations"])==8
    for p in spec["produits"]: assert (ROOT/"assets"/(p["image"]+".webp")).is_file()
    return navigation,dict(html=len(PAGES),css=len(css),javascript=len(js),
                           liens_html=sum(len(t.hrefs) for t in html.values()),destinations_html=len(navigation))


class SilentHandler(SimpleHTTPRequestHandler):
    def log_message(self, fmt, *a): pass


def freeport():
    with socket.socket() as sock:
        sock.bind(("127.0.0.1",0));return sock.getsockname()[1]


@contextmanager
def serve():
    h=functools.partial(SilentHandler,directory=str(ROOT))
    srv=ThreadingHTTPServer(("127.0.0.1",0),h)
    t=threading.Thread(target=srv.serve_forever,daemon=True);t.start()
    try:yield "http://127.0.0.1:"+str(srv.server_address[1])+"/"
    finally:srv.shutdown();srv.server_close();t.join()


@contextmanager
def browser_endpoint(cdp):
    if cdp:
        yield cdp.rstrip("/");return
    exe=os.environ.get("CHROME_EXECUTABLE") or next((p for n in ("google-chrome","chromium","chromium-browser","chrome","msedge") if (p:=shutil.which(n))),None)
    if not exe: raise SystemExit("Définir CHROME_EXECUTABLE ou fournir --cdp.")
    with tempfile.TemporaryDirectory() as profile:
        port=freeport();uri="http://127.0.0.1:"+str(port)
        proc=subprocess.Popen([exe,"--headless","--disable-gpu","--disable-dev-shm-usage","--no-sandbox",
                               "--remote-debugging-port="+str(port),"--user-data-dir="+profile,"about:blank"],
                              stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
        try:
            yield uri
        finally:
            # Fermer le navigateur et ses processus de cache avant d'effacer son profil Windows.
            if proc.poll() is None:
                try:
                    with urllib.request.urlopen(uri + "/json/version", timeout=2) as version:
                        browser_ws = json.load(version)["webSocketDebuggerUrl"]
                    with connect(browser_ws, open_timeout=2, close_timeout=2) as session:
                        session.send(json.dumps({"id": 1, "method": "Browser.close"}))
                        proc.wait(timeout=6)
                except (OSError, TimeoutError, subprocess.TimeoutExpired):
                    if proc.poll() is None:
                        proc.terminate()
            proc.wait(timeout=10)


class Browser:
    def __init__(self, cdpu, base):
        for i in range(100):
            try:
                targets=json.load(urllib.request.urlopen(cdpu+"/json/list",timeout=1))
                page=next(x for x in targets if x.get("type")=="page");break
            except (OSError,StopIteration):time.sleep(.12)
        else: raise RuntimeError("Le navigateur de contrôle ne répond pas.")
        self.ws=connect(page["webSocketDebuggerUrl"],max_size=25000000)
        self.seq,self.checks,self.errors,self.base=0,0,[],base
        self.call("Page.enable");self.call("Runtime.enable");self.call("Log.enable")
    def call(self, cmd, params=None):
        self.seq+=1;current=self.seq
        self.ws.send(json.dumps(dict(id=current,method=cmd,params=params or {})))
        while True:
            msg=json.loads(self.ws.recv(timeout=16))
            if msg.get("method")=="Runtime.exceptionThrown":
                v=msg["params"]["exceptionDetails"];self.errors.append(v.get("exception",{}).get("description",v["text"]))
            if msg.get("method")=="Log.entryAdded":
                v=msg["params"]["entry"]
                if v.get("level")=="error" and v.get("source")=="network":
                    self.errors.append(v.get("text","Ressource absente") + " " + v.get("url","").split("?")[0])
            if msg.get("id")==current:
                if "error" in msg:raise RuntimeError((cmd,msg["error"]))
                return msg.get("result",{})
    def js(self, code, wait=False):
        r=self.call("Runtime.evaluate", {"expression":code,"returnByValue":True,"awaitPromise":wait,
                                          "userGesture":True})
        if "exceptionDetails" in r:raise AssertionError((code[:160],r["exceptionDetails"].get("exception",{}).get("description")))
        return r["result"].get("value")
    def until(self, text):
        end=time.monotonic()+8
        while time.monotonic()<end:
            try:
                if self.js(text):return
            except (AssertionError,RuntimeError):pass
            time.sleep(.035)
        raise AssertionError("Attente sans résultat · "+text)
    def goto(self, dest,base=None):
        url=urljoin(base or self.base,dest)
        self.call("Page.navigate",{"url":url})
        self.until("location.href==="+json.dumps(url)+" && document.readyState==='complete' && !!window.UI")
        self.js("document.fonts.ready.then(()=>true)",True)
    def check(self, code, label):
        r=self.js(code)
        if not r and label.startswith("largeur"):
            raise AssertionError((label,self.js("Array.from(document.querySelectorAll('main *')).filter(x=>x.getBoundingClientRect().right>innerWidth+2).slice(0,12).map(x=>[x.tagName,x.className,x.getBoundingClientRect().right])")))
        assert r, (label,code[:180],r)
        self.checks+=1
    def click(self,sel):
        self.js('(()=>{const n=document.querySelector('+json.dumps(sel)+');if(!n||n.disabled)throw Error("Commande indisponible");n.click();return true;})()')
        self.checks+=1
    def set(self,sel,val,ev="input"):
        self.js('(()=>{const n=document.querySelector('+json.dumps(sel)+');n.value='+json.dumps(str(val))+';n.dispatchEvent(new Event('+json.dumps(ev)+',{bubbles:true}));return true;})()')
    def dims(self,w,h):
        self.call("Emulation.setDeviceMetricsOverride",dict(width=w,height=h,deviceScaleFactor=1,mobile=False))
    def shot(self,directory,name):
        if directory is None:return
        directory.mkdir(parents=True,exist_ok=True)
        r=self.call("Page.captureScreenshot",{"format":"jpeg","quality":80,"fromSurface":True})
        (directory/(name+".jpg")).write_bytes(base64.b64decode(r["data"]))
    def point(self,x,y):
        for typ in ("mousePressed","mouseReleased"):
            self.call("Input.dispatchMouseEvent",dict(type=typ,x=x,y=y,button="left",clickCount=1))


def run_paths(b,links,captures):
    q="document.querySelector"
    for dest in sorted(links):
        b.goto(dest)
        b.check('!location.hash||!!document.getElementById(location.hash.slice(1))',"ancre de "+dest)
    remaining_images="Array.from(document.images).filter(x=>x.getAttribute('loading')!=='lazy').every(x=>x.complete&&x.naturalWidth>0)"
    for w,h in [(1440,960),(834,1112),(390,844)]:
        b.dims(w,h)
        for dest in PAGES:
            b.goto(dest)
            b.check("document.documentElement.scrollWidth<=innerWidth+2","largeur "+dest+" "+str(w))
            b.check("document.querySelector('main').innerText.trim().length>180","contenu rendu "+dest)
            b.check(r"!/\b(?:Lorem ipsum|TODO|Test)\b/i.test(document.body.innerText)","copie publique")
            b.until(remaining_images)
            b.check("document.fonts.check('16px Fraunces') && document.fonts.check('16px \"Plus Jakarta Sans\"')","polices locales "+dest)
            if dest.startswith("admin-"):
                b.check("Array.from(document.querySelectorAll('main button, .fieldnav a')).filter(x=>x.getClientRects().length).every(x=>x.getBoundingClientRect().height>=47.9&&x.getBoundingClientRect().width>=47.9)","cibles tactiles "+dest)
            b.shot(captures,dest.split(".")[0]+"-"+str(w))
        if w==390:
            b.goto("client-reservation.html")
            b.click(".mobile-total")
            b.check("location.hash==='#booking-summary'","récapitulatif mobile")
            b.goto("index.html");b.click("[data-menu]");b.check("!document.querySelector('.mobile-links').hidden","menu mobile ouvert");b.click("[data-menu]")
    b.dims(1280,900);b.goto("index.html")
    b.js("sessionStorage.clear();window.name='';true")
    b.click(".project-status summary");b.check("document.querySelectorAll('.maturity li').length===10","maturité du projet")
    b.click("[data-registre]")
    for i in range(1,18):
        b.click("#drawer [data-audit='"+str(i)+"']")
        b.check("document.querySelector('#drawer-title').textContent===HARAS.audits["+str(i-1)+"].titre","titre de l’arbitrage")
        for k in (0,1):
            b.click("#drawer [data-option='"+str(k)+"']")
            b.check("document.querySelector('#sim-result strong').textContent===HARAS.audits["+str(i-1)+"].options["+str(k)+"].headline","version dans le simulateur")
        b.click("#drawer .drawer-details summary")
        b.check("document.querySelector('.drawer-details p').textContent===HARAS.audits["+str(i-1)+"].constat","constat intégral")
        if i==2:
            b.set("#sim-extra",2);b.set("#sim-membership","nonAdherent","change")
            b.check("document.querySelector('#sim-money').innerText.includes('360')","anniversaire club et effectif supplémentaire")
            b.click("#drawer [data-option='0']");b.set("#sim-extra",2)
            b.check("document.querySelector('#sim-money').innerText.includes('520') && document.querySelector('#sim-money').innerText.includes('370')","forfait, acompte et solde isolés")
            b.shot(captures,"simulateur-anniversaire")
        b.click("#drawer [data-registre]")
    b.js("document.activeElement.dispatchEvent(new KeyboardEvent('keydown',{key:'Escape',code:'Escape',bubbles:true,cancelable:true}))")
    b.until("!document.querySelector('#drawer').open && document.activeElement.matches('[data-registre]')")
    b.check("!document.querySelector('#drawer').open && document.activeElement.matches('[data-registre]')","fermeture clavier et restitution du focus")
    b.check("UI.state().receipts.length===0 && UI.state().requests.length===0","arbitrages isolés")

    b.goto("client-vitrine.html")
    for key,count in (("Famille",1),("Cavalier",1),("Groupe",3),("Toutes",5)):
        b.click("[data-filter='"+key+"']")
        b.check("document.querySelectorAll('.offer-card:not([hidden])').length==="+str(count),"filtre "+key)
    for j in range(5):b.click(".offer-card:nth-child("+str(j+1)+") summary")
    for j in range(4):b.click(".faq details:nth-of-type("+str(j+1)+") summary")
    b.click("#compare-open");b.set("#compare-a","lekol","change");b.set("#compare-b","seminaire","change")
    b.check("document.querySelector('#comparison').innerText.includes('245') && document.querySelector('#comparison').innerText.includes('22')","comparateur")
    b.click("#drawer [data-close]")

    b.goto("client-reservation.html")
    b.click("#deposit-help summary");b.click("#deposit-help [data-audit='2']")
    b.check("document.querySelector('#sim-money').innerText.includes('150')","acompte accessible depuis le tunnel")
    b.click("#drawer [data-close]");b.click("#deposit-help a")
    b.until("document.querySelector('#quote-product') && document.querySelector('#quote-product').value==='ti'")
    b.goto("client-reservation.html")
    b.click("[data-slot='1']");b.set("#occupation",8,"change");b.click("#next-step")
    b.check("document.querySelector('#booking-error').textContent.includes('places')","créneau complet simulé")
    b.set("#occupation",0,"change");b.click("[data-count='count'][data-change='1']")
    b.click("[data-count='extra'][data-change='1']");b.click("[data-count='photos'][data-change='1']")
    b.check("document.querySelector('.big-price').textContent.includes('107')","45 + 35 + 15 + 12")
    b.click("[data-count='count'][data-change='1']");b.check("document.querySelector('.big-price').textContent==='À préciser'","troisième enfant en quarantaine")
    b.click("[data-count='count'][data-change='-1']");b.click("#next-step");b.click("#next-step")
    b.check("document.querySelector('#booking-error').textContent.length>0","fiche incomplète")
    for i in (0,1):
        for k,val in (("nom","Cavalier "+str(i+1)),("age",7+i),("meneur","Meneur "+str(i+1))):
            b.set("[data-rider='"+str(i)+"'][data-field='"+k+"']",val)
    b.click("#next-step");b.click("[data-step='1']");b.click("#next-step");b.click("#record-request")
    b.check("UI.state().requests.length===1 && UI.state().requests[0].effectif===2 && !JSON.stringify(UI.state().requests).includes('Meneur')","demande et minimisation")
    b.goto("client-reservation.html?produit=balad");b.set("#period","Fin d’après-midi","change");b.click("#next-step")
    for k,val in (("nom","Cavalier"),("age",9),("niveau","À l’aise au pas"),("poids","42"),("unitePoids","kg"),("taille","1,50"),("uniteTaille","m"),("partenaire","Transcription"),("tel","")):
        b.set("[data-field='"+k+"']",val)
    b.click("#next-step");b.check("document.querySelector('#booking-error').textContent.includes('âge')","âge balade")
    b.set("[data-field='age']",12);b.click("#next-step");b.click("#record-request")
    b.check("UI.state().requests[1].produit==='balad'","demande de balade")

    b.goto("admin-exploitation.html")
    b.check("document.querySelectorAll('.gantt-row').length===4&&document.querySelectorAll('.animal-card').length===8","départs et montures")
    for i in range(4):b.click("[data-wave='"+str(i)+"']")
    b.set("#time",675);b.click("#clock-toggle");b.until("Number(document.querySelector('#time').value)>675");b.click("#clock-toggle");b.set("#time",675)
    b.click("[data-card='1']");b.set("#last-ride","12:00");b.click("#animal-save");b.check("!!document.querySelector('#animal-error').textContent","observation future")
    b.set("#last-ride","10:45");b.set("#mount-wave",1,"change");b.click("#animal-save")
    b.check("document.querySelector('.animal-card .ring b').textContent==='30 m'","temps écoulé de la monture")
    for role in ["moniteur","agent","responsable"]:
        b.click("[data-staff='"+role+"']");b.set("#staff-label",role);b.click("#staff-save")
    b.click("[data-animal='presente']");b.check("document.querySelectorAll('.animal-card').length===15","15 présentations")
    b.click("[data-card='1']");b.set("#link-mount",1,"change");b.click("#animal-save")
    b.click("[data-card='2']");b.set("#link-mount",1,"change");b.click("#animal-save")
    b.check("document.querySelector('#animal-error').textContent.includes('déjà')","double occupation")
    b.click("#drawer [data-close]");b.click("[data-animal='monte']")

    b.goto("admin-guichet-groupes.html?profil=organisateur&produit=lekol#devis")
    b.check("document.querySelector('#quick-panel').hidden&&document.querySelector('.fieldnav').hidden","espace organisateur")
    b.set("#org","Groupe de démonstration");b.set("#quote-date","2027-01-20");b.set("#quote-count",18)
    b.set("#quote-adults",2);b.set("#quote-notes","Groupe en alternance")
    b.check("document.querySelector('.big-price').textContent.includes('396')","18 enfants × 22 €")
    b.set("#quote-count",31);b.check("document.querySelector('.big-price').textContent==='À préciser'","demande hors jauge")
    b.set("#quote-count",18);b.click("#quote-save");b.click("#drawer [data-close]")
    b.set("#quote-product","seminaire","change");b.check("/2\\s?450/.test(document.querySelector('.big-price').textContent)","séminaire")
    b.set("#quote-product","ti","change");b.check("document.querySelector('.big-price').textContent==='À préciser'","anniversaire isolé")
    b.click("#quote-save");b.click("#drawer [data-close]")
    b.js("window.print=()=>window.aperçuImpression=true;true");b.click("#print-quote");b.check("window.aperçuImpression===true","commande d’impression")

    b.goto("admin-guichet-groupes.html")
    for k,i in (("sachet",8),("tour",3)):
        b.click("[data-quick='"+k+"']");b.check("document.querySelector('#drawer-title').textContent===HARAS.audits["+str(i-1)+"].titre","raccourci en quarantaine");b.click("#drawer [data-close]")
    b.click("[data-quick='chimen']");b.click("[data-quick='photo']");b.click("[data-remove='photo']");b.click("[data-quick='photo']")
    b.click("#to-cash");b.until("!!document.querySelector('#movement-add')")
    b.check("document.querySelector('#movement-amount').value==='57,00'","transfert de panier")
    b.click("#movement-add");b.check("!!document.querySelector('#cash-error').textContent","mode de paiement requis")
    b.set("#movement-amount","20");b.set("#movement-mode","Espèces","change");b.set("#movement-nature","Acompte","change");b.click("#movement-add")
    b.check("UI.state().receipts.length===1 && UI.state().sales[0].total===5700 && UI.state().cart.length===0","acompte et vente figée")
    sid=b.js("UI.state().sales[0].id")
    b.set("#movement-sale",sid,"change");b.check("document.querySelector('#movement-amount').value==='37,00'","solde connu")
    b.set("#movement-mode","CB","change");b.click("#movement-add")
    b.check("UI.state().receipts.reduce((t,v)=>t+v.c,0)===5700 && UI.state().sales.length===1","solde sans doublon")
    b.click("[data-op='depense']");b.set("#movement-amount","5");b.set("#movement-mode","Espèces","change");b.set("#movement-label","Dépense de démonstration");b.click("#movement-add")
    b.click("[data-op='recette']");b.set("#movement-amount","2");b.set("#movement-mode","Chèques","change");b.set("#movement-label","Pièce de démonstration");b.set("#movement-category","Cours","change");b.click("#movement-add")
    b.set("#movement-amount","3");b.set("#movement-mode","Virements","change");b.set("#movement-label","Pièce de démonstration");b.set("#movement-category","Stages","change");b.click("#movement-add")
    b.set("#open-cash","100");b.set("#remit-cash","10");b.set("#count-cash","105");b.set("#cash-remarks","Comptage observé");b.click("#count-save")
    b.check("document.querySelector('.cash-stat:last-child strong').textContent.includes('105')","espèces théoriques")
    b.set("#sign-name-0","Repère A");b.click("[data-sign-type='0']")
    pt=b.js("(()=>{const c=document.querySelector('[data-sign=\"1\"]');c.scrollIntoView({block:'center',behavior:'instant'});const r=c.getBoundingClientRect();return [r.x+r.width/2,r.y+r.height/2]})()")
    for event,x,y in [("pointerdown",pt[0],pt[1]),("pointermove",pt[0]+22,pt[1]+4),("pointerup",pt[0]+22,pt[1]+4)]:
        b.js("document.querySelector('[data-sign=\"1\"]').dispatchEvent(new PointerEvent("+json.dumps(event)+", {pointerId:1,pointerType:'pen',clientX:"+str(x)+",clientY:"+str(y)+",bubbles:true}))")
    b.check("document.querySelector('#sign-state-1').textContent.includes('Tracé')","tracé numérique")
    b.click("#closure-preview");b.check("document.querySelector('#drawer-content').innerText.includes('2 emplacement')","double signature")
    b.check("document.querySelector('#drawer-content .money-row:last-of-type b').textContent.includes('0')","écart nul")
    b.click("#drawer [data-close]");b.click("[data-sign-clear='1']");b.check("document.querySelector('#sign-state-1').textContent==='Zone disponible'","effacement du tracé")
    b.set("#cash-day","2027-02-01","change");b.check("document.querySelector('.cash-stat strong').textContent.includes('0')","séparation des journées")
    b.goto("index.html",ROOT.as_uri()+"/");b.check("document.fonts.check('16px Fraunces')","ouverture par double-clic")
    for dest in PAGES[1:]:
        b.goto(dest,ROOT.as_uri()+"/")
        b.check("document.querySelector('main').innerText.trim().length>180","écran autonome "+dest)
    b.goto("admin-guichet-groupes.html",ROOT.as_uri()+"/")
    b.click("[data-quick='chimen']");b.click("#to-cash");b.until("!!document.querySelector('#movement-add')")
    b.check("document.querySelector('#movement-amount').value==='45,00'","transfert de panier hors connexion")
    b.set("#movement-mode","Espèces","change");b.click("#movement-add")
    b.check("UI.state().receipts.length===1 && UI.state().sales[0].total===4500","perception hors connexion")
    assert not b.errors,b.errors


def main():
    parser=argparse.ArgumentParser(description="Vérifier la démonstration du Haras")
    parser.add_argument("--cdp",help="Adresse locale de débogage d’un Chromium déjà lancé")
    parser.add_argument("--memoire",type=Path,help="Dossier facultatif contenant les dix Markdown sources")
    parser.add_argument("--captures",type=Path,help="Dossier facultatif pour les captures de contrôle")
    parser.add_argument("--rapport",type=Path,help="Destination facultative du bilan JSON")
    args=parser.parse_args()
    links,report=static_checks()
    if args.memoire:
        d=json.loads((ROOT/"mock-data.js").read_text().split("window.HARAS = ",1)[1].strip().rstrip(";"))
        for ref in d["references"]:
            source=args.memoire/ref["fichier"]
            assert hashlib.sha256(source.read_bytes()).hexdigest()==ref["sha256"],source.name
        source=(args.memoire/"07-incoherences-et-arbitrages.md").read_text()
        for audit in d["audits"]:
            for key,field in [("constat","Constat & sources"),("impact","Impact sur le code"),("question","Question à poser au client")]:
                assert "| "+field+" | "+audit[key]+" |" in source, audit["id"]
        report.update(sources_concordantes=10,entrees_audit_concordantes=17)
    with serve() as base,browser_endpoint(args.cdp) as endpoint:
        b=Browser(endpoint,base)
        try:
            run_paths(b,links,args.captures)
            report.update(controles_navigateur=b.checks,formats=["1440 × 960","834 × 1112","390 × 844"],simulations=17,versions_simulees=34,erreurs_javascript=len(b.errors))
        finally:b.ws.close()
    if args.rapport:args.rapport.write_text(json.dumps(report,ensure_ascii=False,indent=2)+"\n")
    print(json.dumps(report,ensure_ascii=False))

if __name__=="__main__":main()
