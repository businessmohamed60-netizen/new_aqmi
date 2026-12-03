#!/usr/bin/env python3
"""Génère la section Toolbox de Landing.html (et index.html) depuis assets/data/toolbox-catalog.json.
Usage : python3 tools/build_toolbox.py
Le bloc est délimité par <!-- TOOLBOX:START --> / <!-- TOOLBOX:END -->."""
import json, re, pathlib, html
ROOT = pathlib.Path(__file__).resolve().parent.parent
cat = json.loads((ROOT/'assets/data/toolbox-catalog.json').read_text(encoding='utf-8'))
e = html.escape

def bars(widths): return ''.join(f'<i style="width:{w}%"></i>' for w in widths)
def head(t): return f'<div class="tbx-dh"><span class="tbx-lg">Logo</span><b>{e(t)}</b></div>'
def mini(kind):
    if kind=='procedure':
        return head('PROC-QUAL-001')+'<div class="tbx-ln">'+bars([90,100,70,95,60,85,40])+'</div><div class="tbx-sig"><span></span><span></span><span></span></div>'
    if kind=='process':
        return head('Fiche processus')+'<div class="tbx-flow"><span>Entrées</span><em>›</em><span class="m">Activités</span><em>›</em><span>Sorties</span></div><div class="tbx-ln">'+bars([80,65,90])+'</div><div class="tbx-kpis"><span>Pilote</span><span>Indicateurs</span><span>Risques</span></div>'
    if kind=='checklist':
        rows=''.join(f'<div class="tbx-ck"><b class="{c}"></b><i style="width:{w}%"></i></div>' for c,w in [('ok',82),('ok',70),('ko',90),('ok',64),('na',76),('ok',58)])
        return head('Audit IATF 16949')+rows
    if kind=='report':
        return head('Rapport de diagnostic')+'<div class="tbx-rep"><div class="tbx-ring"></div><div class="tbx-ln">'+bars([100,80,90,60])+'</div></div><div class="tbx-hb">'+bars([78,55,66,40])+'</div>'
    if kind=='matrix':
        cells=''.join(f'<b class="{c}"></b>' for c in 'ok ok ko ok na ok ok ok ko ok ok na ok ok ok ko'.split())
        return head('Matrice de conformité')+f'<div class="tbx-mx">{cells}</div>'
    if kind=='dashboard':
        return head('Tableau de bord')+'<div class="tbx-kpis"><span>KPI 1</span><span>KPI 2</span><span>KPI 3</span></div><div class="tbx-vb">'+''.join(f'<i style="height:{h}%"></i>' for h in [40,62,48,78,66,90,72])+'</div>'
    if kind in('fmea','controlplan'):
        t='AMDEC processus' if kind=='fmea' else 'Plan de surveillance'
        cols=['Étape','Mode','S','O','D','RPN'] if kind=='fmea' else ['Étape','Caract.','Méthode','Taille','Fréq.','Réaction']
        th=''.join(f'<span>{c}</span>' for c in cols)
        rows=''.join('<div class="r">'+''.join('<i></i>' for _ in cols)+'</div>' for _ in range(5))
        return head(t)+f'<div class="tbx-tb"><div class="h">{th}</div>{rows}</div>'
    if kind=='eightd':
        return head('Rapport 8D')+'<div class="tbx-8d">'+''.join(f'<span>D{i}</span>' for i in range(1,9))+'</div><div class="tbx-ln">'+bars([90,70,80])+'</div>'
    return head(kind)

fam_html=''
for f in cat['families']:
    lis=''.join(f'<li>{e(i)}</li>' for i in f['items'])
    note=f'<p class="tbx-note">{e(f["note"])}</p>' if f.get('note') else ''
    fam_html+=f'''
      <details class="tbx-fam reveal" id="toolbox-{f['id']}"{' open' if f['letter']=='A' else ''}>
        <summary><span class="tbx-let">{f['letter']}</span><h3>{e(f['title'])}</h3><span class="tbx-chev" aria-hidden="true"></span></summary>
        <ul>{lis}</ul>{note}
      </details>'''

gal_html=''.join(f'''
      <figure class="tbx-fig reveal"><div class="tbx-doc" aria-hidden="true">{mini(g['kind'])}</div><figcaption><b>Exemple de {e(g['label'][0].lower()+g['label'][1:])}</b><span>Aperçu illustratif</span></figcaption></figure>''' for g in cat['gallery'])

SECTION = f'''<!-- TOOLBOX:START (généré par tools/build_toolbox.py — ne pas éditer à la main) -->
<section class="sec dark tbx-hero" id="toolbox" aria-labelledby="tbx-title">
  <div class="wrap tbx-hero-grid">
    <div>
      <span class="eyebrow">NOVAQYS — Professional Quality Consultant Toolbox</span>
      <h2 id="tbx-title" class="sec-title">Votre expertise mérite des outils à la hauteur de votre <b>professionnalisme.</b></h2>
      <p class="tbx-sub2">Plus de 300 documents professionnels modifiables et personnalisables pour les consultants qualité et les experts de l'industrie automobile.</p>
      <p class="d tbx-lead">Gagnez du temps, valorisez vos prestations et professionnalisez vos missions grâce à une collection de plus de 300 documents qualité élaborés par des professionnels de l'industrie automobile.</p>
      <p class="d tbx-lead">Une boîte à outils complète, modifiable et personnalisable, conçue pour accompagner les consultants dans toutes les étapes de leurs missions.</p>
      <ul class="checks">
        <li>+300 documents professionnels</li>
        <li>Documents modifiables</li>
        <li>Personnalisation avec votre identité</li>
        <li>Référentiels IATF 16949:2016 et ISO 9001:2026</li>
        <li>Utilisation dans les missions de conseil et d'audit</li>
      </ul>
      <div class="hero-cta">
        <a class="btn primary" href="#toolbox-offre">Découvrir la boîte à outils →</a>
        <a class="btn outline-light" href="#toolbox-categories">Explorer les catégories</a>
      </div>
    </div>
    <div class="tbx-visual" aria-hidden="true">
      <div class="tbx-orbit o1"><span class="tbx-node n1"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 13h6M9 17h6"/></svg></span><span class="tbx-node n2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/></svg></span></div>
      <div class="tbx-orbit o2"><span class="tbx-node n3"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h9"/></svg></span><span class="tbx-node n4"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4v5c0 5-3.4 8-8 9-4.6-1-8-4-8-9V7z"/></svg></span></div>
      <span class="tbx-blob b1"></span><span class="tbx-blob b2"></span>
      <div class="tbx-stack">
        <div class="tbx-doc back2"></div><div class="tbx-doc back1"></div>
        <div class="tbx-doc front"><div class="tbx-dh"><span class="tbx-lg">Votre logo</span><b>Rapport de diagnostic</b></div><div class="tbx-ln">{bars([100,85,92,60])}</div><div class="tbx-mx">{''.join(f'<b class="{c}"></b>' for c in 'ok ok ko ok na ok ok ok ko ok ok na'.split())}</div><div class="tbx-sig"><span>Client : [à compléter]</span><span>Auditeur : [votre nom]</span></div></div>
      </div>
      <div class="float tbx-f1"><span class="ic">✎</span><div><b>100 % modifiables</b><span>À votre image</span></div></div>
      <div class="float tbx-f2"><span class="ic">+</span><div><b>+300 documents</b><span>Pour vos missions</span></div></div>
    </div>
  </div>

  <div class="wrap"><div class="tbx-strip">
    <div><b data-count="300" data-suffix="+">0</b><span>documents professionnels</span></div>
    <div><b data-count="10">0</b><span>familles de documents</span></div>
    <div><b data-count="100" data-suffix=" %">0</b><span>modifiables et personnalisables</span></div>
    <div><b data-count="2">0</b><span>référentiels distingués</span></div>
  </div></div>
</section>

<section class="sec" id="toolbox-offre" aria-labelledby="tbx-vp">
  <div class="wrap">
    <div class="head center">
      <span class="eyebrow">Proposition de valeur</span>
      <h2 id="tbx-vp" class="sec-title">Une véritable solution de travail pour <b>consultants qualité</b></h2>
      <p class="sec-sub">Pour les consultants indépendants, consultants IATF 16949, accompagnateurs à la certification, auditeurs qualité et automobiles, experts en amélioration continue, consultants QHSE, formateurs et professionnels de l'industrie automobile.</p>
    </div>
    <div class="grid g4">
      <div class="card reveal"><span class="n">01</span><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg></div><h3>Plus de 300 documents professionnels</h3><p>Une collection complète de documents élaborés par des professionnels connaissant les exigences et les pratiques de l'industrie automobile.</p></div>
      <div class="card reveal"><span class="n">02</span><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/></svg></div><h3>100 % modifiables</h3><p>Les documents sont conçus pour être adaptés aux besoins de chaque mission, entreprise et secteur d'activité.</p></div>
      <div class="card reveal"><span class="n">03</span><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/></svg></div><h3>Entièrement personnalisables</h3><p>Intégrez votre logo, vos coordonnées, votre identité graphique, vos références et les informations de vos clients.</p></div>
      <div class="card reveal"><span class="n">04</span><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2M3 13h18"/></svg></div><h3>Conçus pour les missions de conseil</h3><p>Des supports directement exploitables pour réaliser des diagnostics, accompagner les entreprises, préparer les certifications, conduire les audits et améliorer les systèmes de management de la qualité.</p></div>
    </div>
  </div>
</section>

<section class="sec alt" id="toolbox-categories" aria-labelledby="tbx-cat">
  <div class="wrap">
    <div class="head center">
      <span class="eyebrow">Les catégories</span>
      <h2 id="tbx-cat" class="sec-title">Dix familles de documents pour couvrir <b>toute votre mission</b></h2>
      <p class="sec-sub">Il ne s'agit pas d'une simple bibliothèque documentaire : chaque famille accompagne une étape concrète de vos missions auprès de vos clients industriels.</p>
    </div>
    <div class="tbx-fams">{fam_html}
    </div>
  </div>
</section>

<section class="sec" id="toolbox-perso" aria-labelledby="tbx-perso">
  <div class="wrap">
    <div class="block">
      <div class="block-text">
        <span class="eyebrow">Personnalisation</span>
        <h2 id="tbx-perso" class="sec-title">Personnalisez vos documents <b>à votre image</b></h2>
        <p class="d">Les documents sont conçus comme des modèles professionnels adaptables, et non comme des documents figés. Vous les faites évoluer selon votre méthodologie de conseil.</p>
        <ul class="checks">
          <li>Insérer votre propre logo</li>
          <li>Ajouter votre nom et vos coordonnées</li>
          <li>Intégrer votre identité visuelle</li>
          <li>Adapter les couleurs et les en-têtes</li>
          <li>Modifier les contenus selon les besoins des clients</li>
          <li>Ajouter les informations propres à chaque entreprise accompagnée</li>
          <li>Adapter les modèles aux processus et aux activités de vos clients</li>
          <li>Compléter et enrichir les documents selon votre méthodologie</li>
        </ul>
      </div>
      <div class="tbx-before-after" aria-hidden="true">
        <div class="tbx-ba"><span class="tbx-tag">Modèle</span><div class="tbx-doc"><div class="tbx-dh"><span class="tbx-lg">Logo</span><b>Titre du document</b></div><div class="tbx-ln">{bars([100,80,90,60])}</div></div></div>
        <div class="tbx-arrow">→</div>
        <div class="tbx-ba cust"><span class="tbx-tag g">À votre image</span><div class="tbx-doc"><div class="tbx-dh"><span class="tbx-lg you">Votre logo</span><b>Titre du document</b></div><div class="tbx-ln">{bars([100,80,90,60])}</div><div class="tbx-sig"><span>Votre cabinet</span><span>Votre client</span></div></div></div>
      </div>
    </div>
  </div>
</section>

<section class="sec alt" id="toolbox-apercus" aria-labelledby="tbx-gal">
  <div class="wrap">
    <div class="head center">
      <span class="eyebrow">Exemples concrets</span>
      <h2 id="tbx-gal" class="sec-title">Des aperçus qui montrent la <b>qualité de conception</b></h2>
      <p class="sec-sub">Aperçus illustratifs de démonstration, sans aucune donnée confidentielle de client. Les aperçus de fichiers réels seront ajoutés au fur et à mesure de leur validation.</p>
    </div>
    <div class="tbx-gallery">{gal_html}
    </div>
    <div class="tbx-formats">
      <h3>Compatibilité documentaire</h3>
      <p>Formats disponibles selon les fichiers réellement fournis, avec une structure professionnelle conservée pour permettre leur adaptation.</p>
      <div class="chips">
        <span>Microsoft Word · DOCX</span><span>Microsoft Excel · XLSX / XLSM</span><span>Microsoft PowerPoint · PPTX</span><span>PDF · consultation et présentation</span>
      </div>
    </div>
  </div>
</section>

<section class="sec" id="toolbox-accelerateur" aria-labelledby="tbx-acc">
  <div class="wrap">
    <div class="head center">
      <span class="eyebrow">Bénéfices</span>
      <h2 id="tbx-acc" class="sec-title">Un véritable <b>accélérateur</b> pour vos missions de conseil</h2>
    </div>
    <div class="tbx-benefits reveal">
      <ul class="checks">
        <li>Réduisez le temps consacré à la préparation documentaire</li>
        <li>Structurez vos prestations de conseil</li>
        <li>Harmonisez vos méthodes de travail</li>
        <li>Valorisez votre expertise auprès de vos clients</li>
        <li>Disposez de supports professionnels prêts à adapter</li>
        <li>Améliorez la qualité de vos livrables</li>
        <li>Développez votre activité de consultant</li>
      </ul>
      <div class="tbx-right"><div class="tbx-illus" aria-hidden="true"><svg viewBox="0 0 420 220"><defs><linearGradient id="tg" x1="0" x2="1"><stop offset="0" stop-color="#732BD0"/><stop offset=".55" stop-color="#1490DF"/><stop offset="1" stop-color="#3BD647"/></linearGradient></defs>
<g class="tbx-grid"><line x1="20" x2="400" y1="40" y2="40"/><line x1="20" x2="400" y1="90" y2="90"/><line x1="20" x2="400" y1="140" y2="140"/><line x1="20" x2="400" y1="190" y2="190"/></g>
<g class="tbx-bars"><rect x="40" y="150" width="30" height="40" rx="6" style="--d:0.0s"/><rect x="92" y="128" width="30" height="62" rx="6" style="--d:0.12s"/><rect x="144" y="135" width="30" height="55" rx="6" style="--d:0.24s"/><rect x="196" y="100" width="30" height="90" rx="6" style="--d:0.36s"/><rect x="248" y="80" width="30" height="110" rx="6" style="--d:0.48s"/><rect x="300" y="52" width="30" height="138" rx="6" style="--d:0.6s"/><rect x="352" y="30" width="30" height="160" rx="6" style="--d:0.72s"/></g>
<path class="tbx-trend" d="M55 150 C 110 135, 150 120, 200 100 S 300 60, 385 28" stroke="url(#tg)"/>
<circle class="tbx-dot" r="8" cx="385" cy="28"/></svg>
<div class="tbx-illus-cap"><b>Moins de préparation</b><span>Plus de valeur pour vos clients</span></div></div>
      <blockquote class="tbx-quote">Ne repartez plus de zéro pour chaque mission. Disposez d'une base documentaire professionnelle et concentrez-vous sur ce qui crée réellement de la valeur : votre expertise, votre analyse et votre accompagnement.</blockquote></div>
    </div>
  </div>
</section>

<section class="sec alt" id="toolbox-referentiels" aria-labelledby="tbx-ref">
  <div class="wrap">
    <div class="head center">
      <span class="eyebrow">Référentiels</span>
      <h2 id="tbx-ref" class="sec-title">IATF 16949:2016 et ISO 9001:2026, <b>clairement distingués</b></h2>
      <p class="sec-sub">La boîte à outils permet de travailler avec les exigences applicables de chaque référentiel, en distinguant clairement leurs exigences respectives.</p>
    </div>
    <div class="grid g2 tbx-refs">
      <div class="card reveal"><span class="tag">IATF 16949:2016</span><h3 style="margin-top:14px">Spécifique à l'industrie automobile</h3><p>Référentiel de management de la qualité spécifique à l'industrie automobile.</p></div>
      <div class="card reveal"><span class="tag a">ISO 9001:2026</span><h3 style="margin-top:14px">Référentiel international</h3><p>Nouvelle édition du référentiel international des systèmes de management de la qualité.</p></div>
    </div>
    <p class="tbx-disc">ISO 9001:2026 n'est pas une révision automatique de l'IATF 16949:2016 : ce sont deux référentiels distincts.</p>
  </div>
</section>

<section class="cta tbx-cta" id="toolbox-cta" aria-labelledby="tbx-cta-t">
  <div class="wrap">
    <h2 id="tbx-cta-t">Passez à un niveau supérieur dans vos missions de conseil.</h2>
    <p>Accédez à une collection de plus de 300 documents professionnels, modifiables et personnalisables, conçus pour les consultants qualité et les experts de l'industrie automobile.</p>
    <div class="row">
      <a class="btn light" href="#toolbox">Découvrir la boîte à outils professionnelle</a>
      <a class="btn outline-light" href="#contact">Demander une démonstration</a>
    </div>
    <!-- Évolutions prévues, NON activées (ne rien afficher tant que non opérationnel) :
         tarification · licence individuelle · abonnement professionnel · paiement en ligne ·
         espace client · téléchargement sécurisé · mises à jour documentaires -->
    <p class="tbx-tagline">NovaQys – Des outils professionnels pour des consultants qui font la différence.</p>
  </div>
</section>
<!-- TOOLBOX:END -->'''

for name in ('Landing.html','index.html'):
    p=ROOT/name; s=p.read_text(encoding='utf-8')
    block=re.compile(r'<!-- TOOLBOX:START.*?<!-- TOOLBOX:END -->',re.S)
    if block.search(s):
        s=block.sub(lambda m:SECTION,s)
    else:
        anchor='<!-- CTA -->'
        assert anchor in s
        s=s.replace(anchor,SECTION+'\n\n'+anchor,1)
    if 'assets/css/toolbox.css' not in s:
        s=s.replace('<link rel="stylesheet" href="/assets/css/landing-accura.css?v=1">','<link rel="stylesheet" href="/assets/css/landing-accura.css?v=1">\n<link rel="stylesheet" href="/assets/css/toolbox.css?v=2">',1)
    if 'href="#toolbox"' not in s.split('<main')[0]:
        s=s.replace('<a href="#contact">Contact</a>\n    </nav>','<a href="#toolbox">Boîte à outils</a>\n      <a href="#contact">Contact</a>\n    </nav>',1)
        s=s.replace('<a href="#asin"><b>ASIN</b><span>Marketplace B2B automobile</span></a>\n','<a href="#asin"><b>ASIN</b><span>Marketplace B2B automobile</span></a>\n          <a href="#toolbox"><b>Toolbox Consultant</b><span>+300 documents qualité modifiables</span></a>\n',1)
    if 'Toolbox consultant' not in s:
        s=s.replace('<a href="#asin">ASIN</a>\n      </div>','<a href="#asin">ASIN</a><a href="#toolbox">Toolbox consultant</a>\n      </div>',1)
    p.write_text(s,encoding='utf-8')
print('OK')
