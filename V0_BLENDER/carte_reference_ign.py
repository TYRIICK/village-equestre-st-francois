import json
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont


ROOT = Path(__file__).resolve().parent
source = ROOT / "REFERENCE_IGN"
data = json.loads((source / "Calage.json").read_text(encoding="utf-8"))
image = Image.new("RGB", (1440, 1100), "#f3f2e9")
draw = ImageDraw.Draw(image)
ink = "#172f28"


def font(size, bold=False):
    return ImageFont.truetype("segoeuib.ttf" if bold else "segoeui.ttf", size)


def label(x, y, value, size=21, bold=False, fill=ink):
    draw.text((x,y), value, font=font(size,bold), fill=fill)


draw.rectangle((0,0,1440,12), fill="#244b3e")
label(46, 34, "SAINT-FRANÇOIS   /   GUADELOUPE", 17, True)
label(43, 61, "Référence aérienne et cadastrale", 47, True)
label(47, 124, "Chemin de la Princesse · parcelles AI 460 et AI 459", 23)
x0, y0 = 46, 185
scale = 1.48
w, h = round(data["largeur_m"]*scale), round(data["hauteur_m"]*scale)
with Image.open(source / "Orthophoto_IGN.jpg") as ortho:
    image.paste(ortho.resize((w,h), Image.Resampling.LANCZOS), (x0,y0))


def pixel(x, y):
    return x0+w/2+x*scale, y0+h/2-y*scale


for i, layer in enumerate(data["couches"]):
    color = "#42ead0" if i else "#ffd477"
    for ring in layer["rings"]:
        points = [pixel(x,y) for x,y in ring]
        draw.line(points, fill="#19282c", width=8, joint="curve")
        draw.line(points, fill=color, width=4, joint="curve")

draw.rounded_rectangle((x0+19,y0+19,x0+94,y0+132), 8, fill="#f3f2e9")
label(x0+49,y0+25,"N",23,True)
draw.line((x0+57,y0+60,x0+57,y0+102), fill=ink, width=3)
draw.polygon([(x0+57,y0+52),(x0+49,y0+66),(x0+65,y0+66)], fill=ink)
label(x0+30,y0+105,"grille",15)
axis_x, axis_y = x0+20, y0+h-43
draw.rounded_rectangle((axis_x-7,axis_y-8,axis_x+167,axis_y+36),5,fill="#f3f2e9")
for i,color in enumerate((ink, "#9aab9e")):
    draw.rectangle((axis_x+i*74,axis_y,axis_x+(i+1)*74,axis_y+5), fill=color)
label(axis_x,axis_y+8,"0",15)
label(axis_x+63,axis_y+8,"50",15)
label(axis_x+119,axis_y+8,"100 m",15)

draw.rounded_rectangle((767,185,1392,1029), 14, fill="#fcfbf6", outline="#d6dbcd", width=2)
label(798, 221, "LÉGENDE", 18, True)
draw.line((799,273,840,273), fill="#158a78", width=6)
label(854, 254, "AI 460 · parcelle repérée", 24, True)
label(854, 290, "Contenance cadastrale de 54 150 m².", 20)
draw.line((799,361,840,361), fill="#a87824", width=6)
label(854, 342, "AI 459 · parcelle voisine", 24, True)
label(854, 378, "Affichée pour lire les abords du site.", 20)
draw.line((798,429,1364,429), fill="#d6dbcd", width=2)
label(798, 461, "REPÈRES POUR LA VISITE", 18, True)
for i,line in enumerate([
    "• Confirmer avec l’exploitation les parcelles utilisées.",
    "• Relever le Saloon, les portails et les clôtures.",
    "• Vérifier l’altimétrie sur les itinéraires pressentis.",
    "• Reporter ensuite les propositions sur ce fond.",
]):
    label(798,509+i*38,line,20)
draw.rounded_rectangle((796,686,1364,824),8,fill="#f0dfb8")
label(818, 710, "Limites cadastrales indicatives", 22, True)
label(818, 751, "Emprise d’exploitation et position du Saloon à relever.", 19)
label(818, 782, "Le scénario pilote figure sur la carte de principe.", 19)
label(798, 865, "DONNÉES SOURCES", 18, True)
for i,line in enumerate([
    "Orthophoto © IGN · BD ORTHO via Géoplateforme",
    "Cadastre · API Carto IGN · Commune 97125",
    "Projection métrique EPSG:32620",
    "Date de prise de vue du flux à confirmer",
]):
    label(798,901+i*28,line, 18)
label(46,1052,"Repérage interne · Référence de travail · 7 décembre 2026",17)
image.save(ROOT / "Carte_reference_IGN_V0.png", optimize=True)
