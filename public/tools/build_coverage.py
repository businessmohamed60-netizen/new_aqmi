#!/usr/bin/env python3
"""Génère la section « Couverture Afrique & Europe » (carte en points + corridors animés) dans Landing.html / index.html.
Pôles et contours : édités ci-dessous. Usage : python3 tools/build_coverage.py && python3 tools/build_en.py"""
import math, pathlib, re
import numpy as np
from matplotlib.path import Path as MPath
ROOT = pathlib.Path(__file__).resolve().parent.parent

# ---------- contours simplifiés (lon, lat) ----------
AFRICA = [(-5.9,35.8),(-2.9,35.2),(0,36.0),(3.0,36.8),(6,37.1),(8.6,36.9),(10.2,37.3),(11.0,37.1),(10.5,35.5),(10.6,34.3),(11.2,33.2),(13,32.9),(15.2,32.4),(15.8,31.4),(18,30.4),(19.7,30.3),(20.1,32.0),(21.5,32.9),(23,32.6),(25,31.7),(27,31.3),(29.8,31.2),(31.8,31.5),(32.4,31.2),(32.6,29.9),(33.8,27.3),(35.0,25.5),(36.4,22.5),(37.2,19.5),(38.5,16.5),(39.6,15.4),(41.2,14.2),(43.2,12.6),(44.0,10.6),(47,11.2),(51.2,11.8),(50.8,9.5),(49.8,7.5),(48.5,5.0),(46,2.2),(43.2,-0.8),(41.5,-1.8),(40.2,-3),(39.2,-5.0),(39.3,-7.5),(40.4,-10.5),(40.6,-14.5),(37.0,-17.5),(34.8,-19.8),(35.5,-23.8),(33.0,-25.5),(32.8,-28),(30.0,-31),(27.9,-33.0),(25.6,-34.0),(22,-34.2),(20,-34.8),(18.4,-34.2),(17.9,-32.8),(16.5,-28.6),(15.2,-26.5),(14.5,-22.9),(11.8,-17.2),(13.7,-12),(13.2,-9),(12.2,-6),(9.0,-1.0),(9.3,0.3),(9.8,3.8),(8.8,4.4),(6.3,4.3),(4.5,6.2),(3.4,6.4),(1.2,6.1),(-1.8,4.8),(-4.0,5.2),(-7.5,4.4),(-9.7,5.5),(-11.5,6.9),(-13.2,8.5),(-15,10.8),(-16.7,12.5),(-17.5,14.7),(-16.5,16.2),(-16.3,19.5),(-17.0,21.0),(-15,24.5),(-13,27.7),(-10,29.5),(-9.8,31.0),(-8.5,33.2),(-6.8,34.0)]
MADAGASCAR = [(49.3,-12),(50.4,-15.2),(49.4,-18.5),(47.9,-22),(47,-25),(45.0,-25.5),(43.7,-23),(44.2,-20),(44.0,-17),(46,-15.7),(47.8,-14)]
IBERIA = [(-5.35,36.1),(-4.4,36.7),(-2.2,36.75),(-0.9,37.6),(-0.4,38.3),(0.2,38.8),(-0.3,39.4),(0.0,39.9),(0.9,40.7),(1.3,41.1),(2.2,41.4),(3.2,41.9),(3.15,42.4),(0.0,42.8),(-1.8,43.4),(-3.0,43.4),(-4.5,43.4),(-6.0,43.6),(-7.7,43.75),(-8.4,43.4),(-9.3,43.0),(-8.85,41.9),(-8.7,41.2),(-8.9,40.2),(-9.5,38.8),(-8.8,38.4),(-8.9,37.0),(-7.4,37.2),(-6.3,36.9),(-5.6,36.0)]
EUROPE = [(3.15,42.4),(3.0,43.1),(4.0,43.5),(4.8,43.4),(5.4,43.3),(6.2,43.1),(7.0,43.5),(7.5,43.8),(7.0,45.0),(8.0,46.0),(10.0,46.5),(12.5,46.6),(13.7,46.4),(13.6,45.65),(13.9,45.2),(14.3,44.9),(15.2,44.1),(16.4,43.5),(17.5,42.9),(18.5,42.4),(19.1,42.0),(19.5,41.3),(19.5,40.2),(20.0,39.7),(20.7,38.9),(21.0,38.4),(21.1,37.5),(21.7,36.9),(22.2,36.4),(22.9,36.5),(23.2,36.45),(22.8,37.0),(22.9,37.5),(23.6,37.9),(24.0,37.7),(24.0,38.2),(23.4,38.7),(22.8,39.2),(22.9,40.0),(23.3,40.1),(24.0,40.6),(25.0,40.9),(26.1,40.8),(26.2,40.1),(26.7,40.4),(28.0,40.95),(29.0,41.25),(28.0,41.9),(27.6,42.6),(28.0,43.2),(28.6,43.9),(28.65,44.2),(28.9,44.7),(29.6,45.2),(30.2,45.7),(30.9,46.4),(31.6,46.6),(33.0,46.0),(35.0,46.2),(36.0,46.5),(37.6,47.1),(38.5,47.2),(40,47.2),(40,60.5),(30.2,60.5),(30.2,59.9),(28,59.4),(24.5,59.5),(23.5,58.6),(24.4,57.8),(23.0,57.0),(21.0,57.5),(21.0,56.0),(21.2,55.2),(19.5,54.4),(18.6,54.5),(16.5,54.5),(14.2,53.9),(12.0,54.2),(10.8,54.0),(10.0,54.6),(10.3,55.4),(10.5,57.0),(10.6,57.7),(8.3,57.0),(8.1,55.5),(8.7,54.9),(8.9,54.0),(8.5,53.6),(7.0,53.4),(5.0,53.1),(4.7,52.9),(4.2,52.0),(3.5,51.4),(2.5,51.1),(1.6,50.9),(1.5,50.3),(0.2,49.7),(-1.5,49.7),(-1.9,48.7),(-4.7,48.5),(-4.5,47.9),(-2.5,47.3),(-1.5,46.2),(-1.2,44.7),(-1.8,43.4),(0.0,42.8)]
ITALY = [(7.5,43.8),(8.8,44.4),(10.2,43.9),(10.5,42.9),(11.9,41.9),(13.0,41.2),(14.3,40.8),(15.7,40.0),(16.1,38.9),(15.7,38.0),(16.5,38.4),(17.1,39.1),(16.5,39.7),(17.2,40.5),(18.5,40.1),(18.4,40.7),(16.5,41.5),(15.9,41.9),(14.0,42.5),(13.6,43.6),(12.5,44.2),(12.3,45.3),(13.7,45.7),(13.7,46.5),(12.0,46.8),(10.5,46.9),(8.5,46.0),(7.0,45.9)]
ANATOLIA = [(26.3,40.1),(26.5,38.4),(27.5,37.0),(29.0,36.5),(31,36.7),(33,36.2),(35.5,36.7),(36.2,36.8),(36.5,37.5),(45,37.3),(45,41.0),(41.6,41.5),(40,41.0),(36,41.6),(33.5,42.0),(31.5,41.2),(29.5,41.2),(27.8,41.0)]
ISLANDS = [
 [(-5.7,50.0),(1.4,51.1),(1.7,52.7),(0.0,53.6),(-0.1,54.6),(-1.6,55.6),(-2.0,57.0),(-1.8,57.6),(-3.5,58.6),(-5.0,58.6),(-6.2,56.9),(-5.5,55.3),(-4.8,54.7),(-3.2,54.8),(-3.0,53.4),(-4.5,53.3),(-4.2,52.3),(-5.2,51.8),(-3.0,51.4)],
 [(-10,51.8),(-6.0,52.2),(-6.0,54.0),(-5.8,54.6),(-8.2,55.2),(-10.0,54.2)],
 [(12.4,38.0),(15.6,38.2),(15.1,36.7),(12.5,37.5)],[(8.2,40.9),(9.7,41.1),(9.7,39.2),(8.5,38.9)],[(8.6,42.6),(9.5,43.0),(9.4,41.4),(8.8,41.6)],[(23.5,35.3),(26.3,35.3),(26.1,35.0),(23.6,35.1)],
 [(4.9,60.0),(5.5,58.9),(7.0,58.0),(8.5,58.1),(10.0,59.0),(10.6,59.6),(11.3,58.5),(12.5,56.8),(12.9,55.4),(14.3,55.5),(16.0,56.2),(16.7,57.4),(16.5,58.7),(18.1,59.4),(17.7,60.7),(18.5,62.5),(4.9,62.5)],
 [(21.4,60.5),(22.9,59.9),(25,60.2),(28,60.5),(30,60.5),(30,62),(21.5,62)]]
CONTEXT = [
 [(32.5,31.2),(34.3,31.3),(34.9,32.5),(35.5,33.8),(35.9,35.4),(36.1,36.7),(45,37.3),(45,12.5),(43.3,12.8),(42.8,15.5),(41.0,19.0),(39.5,21.5),(38.5,24.0),(36.5,26.0),(35.5,28.0),(34.9,29.5),(34.3,28.0),(33.6,27.8),(32.6,29.9)],
 [(36.7,45.3),(37.8,44.7),(39.7,43.6),(41.0,43.0),(41.6,41.6),(46,41.0),(46,47.2),(38.5,47.2),(36.5,46.2)],
 [(40,47.2),(46,47.2),(46,61),(40,61)],
]
EUROPE_POLYS=[EUROPE,IBERIA,ITALY,ANATOLIA]+ISLANDS
AFRICA_POLYS=[AFRICA,MADAGASCAR]

# ---------- pôles automobiles (illustratifs) ----------
# (nom, lon, lat, continent, dx, dy, ancre, étiquette permanente, corridor depuis Alger)
HUBS = [
 ('Alger',3.06,36.75,'A',-12,-12,'end',1,0),
 ('Maroc',-5.8,35.8,'A',-12,5,'end',1,1),
 ('Tunisie',10.2,36.2,'A',12,16,'start',0,1),
 ('Égypte',31.2,30.0,'A',-12,18,'end',1,1),
 ('Sénégal',-17.4,14.7,'A',12,4,'start',0,1),
 ("Côte d'Ivoire",-4.0,5.3,'A',-10,-8,'end',0,0),
 ('Ghana',-0.2,5.6,'A',0,16,'middle',0,0),
 ('Nigéria',3.4,6.5,'A',12,4,'start',1,1),
 ('Éthiopie',38.7,9.0,'A',-12,5,'end',0,0),
 ('Kenya',36.8,-1.3,'A',-12,5,'end',1,1),
 ('Afrique du Sud',28.2,-25.7,'A',-12,5,'end',1,1),
 ('Portugal',-8.6,41.1,'E',-12,4,'end',0,0),
 ('Espagne',-3.7,40.4,'E',-12,16,'end',1,1),
 ('France',2.35,47.3,'E',-12,4,'end',1,1),
 ('Royaume-Uni',-1.5,52.4,'E',-12,4,'end',1,0),
 ('Belgique',4.35,50.85,'E',-8,-8,'end',0,0),
 ('Allemagne',9.2,49.6,'E',-4,-12,'end',1,1),
 ('Suède',12.0,57.7,'E',12,4,'start',1,0),
 ('Italie',7.7,45.1,'E',-12,14,'end',1,1),
 ('Tchéquie',14.4,50.1,'E',12,-6,'start',0,0),
 ('Pologne',21.0,52.2,'E',12,-6,'start',1,1),
 ('Slovaquie',17.1,48.15,'E',8,-8,'start',0,0),
 ('Hongrie',19.0,47.5,'E',12,4,'start',0,0),
 ('Serbie',20.5,44.8,'E',8,14,'start',0,0),
 ('Roumanie',26.1,44.4,'E',12,4,'start',1,1),
 ('Bulgarie',23.3,42.7,'E',-10,14,'end',0,0),
 ('Turquie',29.0,40.2,'E',0,22,'middle',1,1),
]
NA=sum(h[3]=='A' for h in HUBS); NE=sum(h[3]=='E' for h in HUBS); N=len(HUBS)
LON0,LON1,LAT0,LAT1 = -20,45,-35.5,59.5
SCALE = 8.2
STEP = 9.6
mer = lambda lat: math.log(math.tan(math.pi/4+math.radians(lat)/2))
X = lambda lon: (lon-LON0)*SCALE
Y = lambda lat: (mer(LAT1)-mer(lat))*SCALE*180/math.pi
W = round(X(LON1)); H = round(Y(LAT0))
inv_lat = lambda y: math.degrees(2*math.atan(math.exp(mer(LAT1)-y/(SCALE*180/math.pi)))-math.pi/2)
inv_lon = lambda x: x/SCALE+LON0

def mask(polys):
    paths=[MPath(p) for p in polys]; pts=[]; gy=STEP/2; row=0
    while gy<H:
        gx=STEP/2+(STEP/2 if row%2 else 0)
        while gx<W:
            ll=(inv_lon(gx),inv_lat(gy))
            if any(p.contains_point(ll) for p in paths): pts.append((round(gx,1),round(gy,1)))
            gx+=STEP
        gy+=STEP*0.866; row+=1
    return pts
def dpath(pts): return ''.join(f'M{x} {y}h0' for x,y in pts)
afr, eur = mask(AFRICA_POLYS), mask(EUROPE_POLYS)
sa,se=set(afr),set(eur)
ctx = [q for q in mask(CONTEXT) if q not in sa and q not in se]
grat=''.join(f'<path d="M{X(l):.1f} 0V{H}"/>' for l in range(-20,46,10))+''.join(f'<path d="M0 {Y(l):.1f}H{W}"/>' for l in range(-30,60,10))

P = {h[0]:(X(h[1]),Y(h[2])) for h in HUBS}
ax,ay = P['Alger']; arcs=[]; dots=[]
for i,h in enumerate(HUBS):
    if h[0]=='Alger' or not h[8]: continue
    x,y=P[h[0]]; mx,my=(ax+x)/2,(ay+y)/2; dx,dy=x-ax,y-ay; d=math.hypot(dx,dy)
    k=0.24 if h[3]=='E' else 0.16
    nx,ny=-dy/d,dx/d
    if ny>0: nx,ny=-nx,-ny
    cx,cy=mx+nx*d*k,my+ny*d*k
    cl='e' if h[3]=='E' else 'a'
    arcs.append(f'<path id="cv-a{i}" class="arc {cl}" d="M{ax:.1f} {ay:.1f}Q{cx:.1f} {cy:.1f} {x:.1f} {y:.1f}"/>')
    dots.append(f'<circle r="2.4" class="mv"><animateMotion dur="{4+(i%5)*0.7:.1f}s" begin="{(i*0.37):.2f}s" repeatCount="indefinite"><mpath href="#cv-a{i}"/></animateMotion></circle>')
nodes=[]
for n,(name,lon,lat,c,dx,dy,anc,lab,arc) in enumerate(HUBS):
    x,y=P[name]; cl='e' if c=='E' else 'a'; big=name=='Alger'; r=7 if big else 3.8
    nodes.append(f'<g class="hub {cl}{" home" if big else ""}{" lab" if lab else ""}" id="cv-h{n}" style="--i:{n}"><circle class="ping" cx="{x:.1f}" cy="{y:.1f}" r="{r}"/><circle class="core" cx="{x:.1f}" cy="{y:.1f}" r="{r}"/><text x="{x+dx:.1f}" y="{y+dy:.1f}" text-anchor="{anc}">{name}</text></g>')
SVG=f'<svg class="cv-map" viewBox="0 0 {W} {H}" role="img" aria-label="Carte de l\'Afrique et de l\'Europe avec les principaux pôles de l\'industrie automobile" preserveAspectRatio="xMidYMid meet"><g class="grat">{grat}</g><g class="land"><path class="lc" d="{dpath(ctx)}"/><path class="la" d="{dpath(afr)}"/><path class="le" d="{dpath(eur)}"/></g><g class="arcs">{"".join(arcs)}</g><g class="movers">{"".join(dots)}</g><g class="hubs">{"".join(nodes)}</g></svg>'
chips=lambda c:''.join(f'<button type="button" class="cv-chip {c.lower()}" data-h="{n}">{h[0]}</button>' for n,h in enumerate(HUBS) if h[3]==c)
CHIPS=f'<div class="cv-chips"><div><b class="a">Afrique</b>{chips("A")}</div><div><b class="e">Europe</b>{chips("E")}</div></div>'
FLOATS=f'<div class="float cv-f1" aria-hidden="true"><span class="ic">◎</span><div><b>2 continents</b><span>Afrique · Europe</span></div></div><div class="float cv-f2" aria-hidden="true"><span class="ic">+</span><div><b>{N} pôles</b><span>industrie automobile</span></div></div>'

I=lambda d:f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">{d}</svg>'
feats=[
 (I('<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h9"/>'),'Un référentiel commun',"Évaluez vos sites et vos fournisseurs avec la même méthode (AQMI, NARA), quel que soit le pays."),
 (I('<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 11l7.6-4M8.2 13l7.6 4"/>'),"Des corridors d'approvisionnement","ASIN met en relation donneurs d'ordre et sous-traitants entre l'Afrique et l'Europe."),
 (I('<path d="M3 9l9-5 9 5-9 5z"/><path d="M7 11.5V16c0 1.4 2.2 3 5 3s5-1.6 5-3v-4.5"/>'),'Des équipes formées aux mêmes standards',"Le LMS diffuse IATF 16949 et les Core Tools à toutes vos équipes."),
 (I('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.8 3 2.8 15 0 18M12 3c-2.8 3-2.8 15 0 18"/>'),'Bilingue français · anglais',"Une plateforme disponible en français et en anglais."),
]
fh=''.join(f'<div class="cv-feat"><span class="cv-ic">{i}</span><div><h3>{t}</h3><p>{p}</p></div></div>' for i,t,p in feats)
SECTION=f'''<!-- COVERAGE:START (généré par tools/build_coverage.py) -->
<section class="sec dark cv" id="couverture" aria-labelledby="cv-title">
  <div class="wrap cv-grid">
    <div class="cv-text">
      <span class="eyebrow">Couverture Afrique &amp; Europe</span>
      <h2 id="cv-title" class="sec-title">Un écosystème conçu pour l'industrie automobile d'<b>Afrique et d'Europe</b></h2>
      <p class="sec-sub">Un même langage qualité — IATF 16949, Core Tools, AQMI — pour relier les donneurs d'ordre et les fournisseurs des deux continents, du Maghreb à l'Europe centrale.</p>
      <div class="cv-feats">{fh}</div>
      <div class="cv-legend" aria-hidden="true"><span><i class="k a"></i>Afrique</span><span><i class="k e"></i>Europe</span><span><i class="k h"></i>Pôle automobile</span><span><i class="k f"></i>Flux d'échanges</span></div>
      <p class="cv-note">Pôles représentés à titre illustratif de la géographie de l'industrie automobile ; cette carte ne constitue pas une liste de clients ou d'implantations.</p>
    </div>
    <div class="cv-right"><div class="cv-mapbox reveal">{SVG}<div class="cv-scan" aria-hidden="true"></div>{FLOATS}</div>{CHIPS}</div>
  </div>
</section>
<!-- COVERAGE:END -->'''
for name in ('Landing.html','index.html'):
    p=ROOT/name; s=p.read_text(encoding='utf-8')
    blk=re.compile(r'<!-- COVERAGE:START.*?<!-- COVERAGE:END -->',re.S)
    if blk.search(s): s=blk.sub(lambda m:SECTION,s)
    else:
        a='<!-- SUITE (TABS) -->'; assert a in s; s=s.replace(a,SECTION+'\n\n'+a,1)
    if 'assets/css/coverage.css' not in s:
        s=s.replace('<link rel="stylesheet" href="/assets/css/toolbox.css','<link rel="stylesheet" href="/assets/css/coverage.css?v=4">\n<link rel="stylesheet" href="/assets/css/toolbox.css',1)
    p.write_text(s,encoding='utf-8')
print('OK', W,H, len(afr),len(eur),'pts', len(SECTION)//1024,'Ko')
