<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['campus_csrf'] ??= bin2hex(random_bytes(24));
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
?>
<!doctype html>
<html lang="fr-CM">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Création de CV pour grandes écoles et universités au Cameroun | MonCVPro</title>
<meta name="description" content="Offrez à vos étudiants des CV professionnels et personnalisés avec MonCVPro. Des offres accessibles pour les grandes écoles, universités et centres de formation au Cameroun. Demandez votre devis.">
<meta name="robots" content="index,follow,max-image-preview:large">
<link rel="canonical" href="https://moncvpro.hiremeguide.com/cv-ecoles-universites/">
<link rel="alternate" hreflang="fr-CM" href="https://moncvpro.hiremeguide.com/cv-ecoles-universites/">
<link rel="alternate" hreflang="x-default" href="https://moncvpro.hiremeguide.com/cv-ecoles-universites/">
<meta name="campus-csrf" content="<?= htmlspecialchars($_SESSION['campus_csrf'], ENT_QUOTES, 'UTF-8') ?>">
<meta name="theme-color" content="#0b2447">
<meta property="og:type" content="website">
<meta property="og:site_name" content="MonCVPro by HireMe">
<meta property="og:locale" content="fr_CM">
<meta property="og:title" content="Création de CV pour grandes écoles et universités au Cameroun | MonCVPro">
<meta property="og:description" content="Offrez à vos étudiants des CV professionnels et personnalisés avec MonCVPro. Des offres accessibles pour les grandes écoles, universités et centres de formation au Cameroun. Demandez votre devis.">
<meta property="og:url" content="https://moncvpro.hiremeguide.com/cv-ecoles-universites/">
<meta property="og:image" content="https://moncvpro.hiremeguide.com/assets/hireme-preview-v2.png">
<meta property="og:image:alt" content="MonCVPro : création de CV professionnels pour établissements d’enseignement au Cameroun">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Création de CV pour grandes écoles et universités au Cameroun | MonCVPro">
<meta name="twitter:description" content="Offrez à vos étudiants des CV professionnels et personnalisés avec MonCVPro. Des offres accessibles pour les grandes écoles, universités et centres de formation au Cameroun. Demandez votre devis.">
<meta name="twitter:image" content="https://moncvpro.hiremeguide.com/assets/hireme-preview-v2.png">
<link rel="icon" type="image/png" sizes="48x48" href="/assets/favicons/favicon-48.png?v=20261011">
<link rel="icon" type="image/png" sizes="32x32" href="/assets/favicons/favicon-32.png?v=20261011">
<link rel="icon" type="image/png" sizes="16x16" href="/assets/favicons/favicon-16.png?v=20261011">
<link rel="apple-touch-icon" sizes="180x180" href="/assets/favicons/apple-touch-icon-180.png?v=20261011">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="/assets/css/campus.css?v=20261212i">
<script type="application/ld+json">{"@context":"https://schema.org","@graph":[{"@type":"Organization","@id":"https://hiremegroup.com/#org","name":"HireMe","url":"https://hiremegroup.com","foundingDate":"2021","email":"admin@hiremegroup.com","telephone":"+237654250688","areaServed":"CM","founder":{"@type":"Person","name":"Ndintek Handson Njai","jobTitle":"Fondateur de HireMe"}},{"@type":"WebPage","@id":"https://moncvpro.hiremeguide.com/cv-ecoles-universites/#page","url":"https://moncvpro.hiremeguide.com/cv-ecoles-universites/","name":"Création de CV pour grandes écoles et universités au Cameroun | MonCVPro","description":"Offrez à vos étudiants des CV professionnels et personnalisés avec MonCVPro. Des offres accessibles pour les grandes écoles, universités et centres de formation au Cameroun. Demandez votre devis.","inLanguage":"fr-CM","isPartOf":{"@type":"WebSite","name":"MonCVPro","url":"https://moncvpro.hiremeguide.com/"}},{"@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","position":1,"name":"MonCVPro","item":"https://moncvpro.hiremeguide.com/"},{"@type":"ListItem","position":2,"name":"CV pour écoles et universités","item":"https://moncvpro.hiremeguide.com/cv-ecoles-universites/"}]},{"@type":"Service","name":"Création de CV pour grandes écoles, universités et centres de formation","serviceType":"Rédaction et conception de CV professionnels","provider":{"@id":"https://hiremegroup.com/#org"},"areaServed":{"@type":"Country","name":"Cameroun"},"audience":{"@type":"Audience","audienceType":"Universités, grandes écoles, centres de formation"},"hasOfferCatalog":{"@type":"OfferCatalog","name":"Packs institutionnels","itemListElement":[{"@type":"Offer","name":"Pack Essentiel (400 à 599 CV)","price":"400000","priceCurrency":"XAF"},{"@type":"Offer","name":"Pack Campus (600 CV)","price":"500000","priceCurrency":"XAF"},{"@type":"Offer","name":"Pack Institution (601 à 1000 CV)","price":"700000","priceCurrency":"XAF"}]}},{"@type":"FAQPage","mainEntity":[{"@type":"Question","name":"Quels documents les étudiants doivent-ils fournir ?","acceptedAnswer":{"@type":"Answer","text":"Les informations nécessaires (parcours, formations, stages, projets, compétences) sont collectées de manière structurée une fois le partenariat validé. Les modalités précises sont définies avec chaque établissement."}},{"@type":"Question","name":"Peut-on commander moins de 400 CV ?","acceptedAnswer":{"@type":"Answer","text":"Oui, sur devis personnalisé. Indiquez votre effectif dans le formulaire et nous établirons une proposition adaptée."}},{"@type":"Question","name":"Peut-on commander plus de 1 000 CV ?","acceptedAnswer":{"@type":"Answer","text":"Oui, sur devis personnalisé, adapté à votre volume et à votre calendrier."}},{"@type":"Question","name":"Quels sont les délais de livraison ?","acceptedAnswer":{"@type":"Answer","text":"Les délais dépendent du nombre de CV et du calendrier de collecte des informations. Ils sont convenus avec chaque établissement dans le devis personnalisé et l’accord de partenariat."}},{"@type":"Question","name":"Comment les informations des étudiants sont-elles protégées ?","acceptedAnswer":{"@type":"Answer","text":"Nous appliquons le principe de minimisation : aucune information individuelle d’étudiant n’est demandée au stade du devis, et les données collectées ensuite sont traitées de façon confidentielle selon les conditions de l’accord de partenariat."}},{"@type":"Question","name":"Comment effectuer le paiement ?","acceptedAnswer":{"@type":"Answer","text":"Les modalités de paiement sont précisées dans le devis personnalisé et l’accord de partenariat. Aucun paiement n’est demandé sur cette page."}},{"@type":"Question","name":"Garantissez-vous l’obtention d’un emploi ?","acceptedAnswer":{"@type":"Answer","text":"Non. Un CV professionnel améliore la présentation d’un profil, mais nous ne garantissons ni entretien, ni stage, ni emploi."}}]}]}</script>
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init','1424060829707402');
fbq('init','2037366346879762');
fbq('track','PageView');
</script>
<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=1424060829707402&ev=PageView&noscript=1"><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=2037366346879762&ev=PageView&noscript=1"></noscript>
<script>window.CAMPUS_PRICES={"essentiel":400000,"campus":500000,"institution":700000};</script>
</head>
<body>
<a class="skip" href="#contenu">Aller au contenu</a>
<header class="top"><div class="wrap">
 <a class="brand" href="/">MonCV<span>Pro</span> · Campus</a>
 <nav aria-label="Navigation principale">
  <a class="hide-m" href="#tarifs">Tarifs</a><a class="hide-m" href="#fondateur">À propos</a><a class="hide-m" href="#faq">FAQ</a>
  <a class="btn btn-primary" href="#devis">Demander un devis</a>
 </nav>
</div></header>
<main data-trim="1" id="contenu">

<section class="hero" aria-labelledby="h1"><div class="wrap">
 <div>
  <p class="kicker">Écoles · Universités · Centres de formation</p>
  <h1 id="h1">Préparez vos étudiants au <em>monde professionnel.</em></h1>
  <p class="lede">Des CV professionnels et personnalisés pour tous vos étudiants, livrés à votre établissement.</p>
  <div class="cta-row"><a class="btn btn-primary" href="#devis">Demander un devis personnalisé</a><a class="btn btn-ghost" href="#tarifs">Voir les tarifs</a></div>
  <a class="chip" href="#fondateur"><img src="/assets/magic-box/fondateur.jpg?v=3" alt="Ndintek Handson Njai, fondateur de HireMe" width="44" height="44"><span><strong>Ndintek Handson Njai, fondateur de HireMe</strong><small>500+ CV conçus · 300+ recruteurs partenaires</small></span></a>
 </div>
 <div class="stage" id="modeles">
  <figure class="cvx" aria-label="Exemple de CV réalisé par HireMe (profil fictif)">
   <div class="cvx-head"><div class="cvx-name">Marie Ngono</div><div class="cvx-role">Assistante de gestion · Licence en gestion</div>
    <div class="cvx-contact"><span>Yaoundé, Cameroun</span><span>+237 6XX XX XX XX</span><span>marie.ngono@exemple.com</span></div></div>
   <div class="cvx-body">
    <div class="cvx-main">
     <h4>Profil</h4><p>Diplômée en gestion, rigoureuse et organisée. Expérience en comptabilité de base, suivi administratif et accueil clientèle. À la recherche d’un poste d’assistante de gestion.</p>
     <h4>Expérience</h4>
     <div class="cvx-item"><b>Stagiaire administrative</b><em>Cabinet comptable, Yaoundé · 2025</em><ul><li>Saisie et classement de pièces comptables</li><li>Préparation de tableaux de suivi mensuels</li></ul></div>
     <div class="cvx-item"><b>Assistante de projet (bénévole)</b><em>Association étudiante · 2024</em><ul><li>Organisation de 3 événements pour 200 participants</li></ul></div>
     <h4>Formation</h4>
     <div class="cvx-item"><b>Licence en gestion</b><em>Université, Yaoundé · 2022 à 2025</em></div>
    </div>
    <aside class="cvx-side"><h4>Compétences</h4><ul><li>Excel et tableurs</li><li>Comptabilité de base</li><li>Rédaction administrative</li><li>Gestion du temps</li></ul><h4>Langues</h4><ul><li>Français : courant</li><li>Anglais : intermédiaire</li></ul></aside>
   </div>
   <figcaption>Exemple de mise en page. Profil fictif, à titre d’illustration.</figcaption>
  </figure>
 </div>
</div></section>

<section id="fondateur" class="sec founder-sec" aria-labelledby="fh"><div class="wrap"><div class="fcard">
 <div class="fhead"><div class="t"><p class="fkick">Un mot du fondateur</p><h2 id="fh">Un CV prêt à convaincre pour chaque étudiant</h2></div>
 <img class="fphoto" src="/assets/magic-box/fondateur.jpg?v=3" alt="Ndintek Handson Njai, fondateur de HireMe" width="104" height="104" loading="lazy"></div>
 <div class="fstats"><div><b>500+</b><span>CV conçus</span></div><div><b>10 000+</b><span>personnes ont trouvé un emploi grâce à HireMe</span></div><div><b>300+</b><span>structures de recrutement partenaires</span></div></div>
 <p>Je suis spécialiste en recrutement (talent sourcing) et concepteur de CV. J’ai créé HireMe au Cameroun pour rendre les opportunités d’emploi plus accessibles. Avec les établissements, nous voulons qu’aucun étudiant ne parte sans un CV à la hauteur de ses compétences.</p>
 <p class="fsign">Ndintek Handson Njai<br><span class="fsub">Fondateur de HireMe</span></p>
</div></div></section>

<section class="sec sand" id="tarifs" aria-labelledby="h-tar"><div class="wrap">
 <div class="reveal"><h2 id="h-tar">Investissez dans l’avenir de vos étudiants à un tarif accessible.</h2></div>
 <div class="plans">
  <article class="plan reveal"><h3>Pack Essentiel</h3><p class="range">400 à 599 CV</p><div class="price">400 000 <small>FCFA au total</small></div><p class="per">&nbsp;</p>
   <a class="btn btn-ghost" href="#devis" data-choose="essentiel" data-n="400">Choisir cette offre</a></article>
  <article class="plan feat reveal"><h3>Pack Campus</h3><p class="range">Exactement 600 CV</p><div class="price">500 000 <small>FCFA au total</small></div><p class="per">Environ 833 FCFA par étudiant</p>
   <a class="btn btn-primary" href="#devis" data-choose="campus" data-n="600">Choisir cette offre</a></article>
  <article class="plan reveal"><h3>Pack Institution</h3><p class="range">601 à 1 000 CV</p><div class="price">700 000 <small>FCFA au total</small></div><p class="per">&nbsp;</p>
   <a class="btn btn-ghost" href="#devis" data-choose="institution" data-n="601">Choisir cette offre</a></article>
  <article class="plan reveal"><h3>Offre sur mesure</h3><p class="range">Moins de 400 CV, plus de 1 000 CV ou besoins spécifiques</p><div class="price">Sur devis</div><p class="per">Personnalisé</p>
   <a class="btn btn-ghost" href="#devis" data-choose="sur_mesure">Discuter de votre projet</a></article>
 </div>
<p class="incl">Chaque offre inclut : CV personnalisés, formats Word et PDF, contrôle qualité et coordination du projet.</p></div></section>

<section class="sec dark" id="calculateur" aria-labelledby="h-calc"><div class="wrap">
 <div class="reveal"><h2 id="h-calc">Estimez votre investissement en quelques secondes.</h2><p class="lede">Estimation indicative. Le devis personnalisé fait foi.</p></div>
 <div class="calc">
  <div class="in"><label for="calc-n">Nombre d’étudiants concernés</label>
   <input id="calc-n" type="number" inputmode="numeric" min="1" max="100000" step="1" value="600">
   <input id="calc-r" type="range" min="0" max="1200" step="1" value="600" aria-label="Curseur du nombre d’étudiants">
   <div class="scale"><span>0</span><span>400</span><span>600</span><span>1 000</span><span>1 200+</span></div>
   <p id="calc-hint" style="margin:14px 0 0;color:#cfe0ff" aria-live="polite"></p></div>
  <div class="res" aria-live="polite">
   <div class="big" id="calc-total">-</div>
   <dl><dt>Nombre de CV</dt><dd id="calc-cvs">-</dd><dt>Offre recommandée</dt><dd id="calc-pkg">-</dd><dt>Prix moyen par étudiant</dt><dd id="calc-avg">-</dd></dl>
   <strong>Livrables inclus</strong><ul class="tick" id="calc-del" style="margin:10px 0 20px"></ul>
   <button class="btn btn-primary" id="calc-go" type="button">Demander un devis personnalisé</button>
  </div>
 </div>
</div></section>

<section class="sec" id="etapes" aria-labelledby="h-st"><div class="wrap">
 <div class="reveal"><h2 id="h-st">De la salle de classe au monde professionnel, en six étapes.</h2></div>
 <ol class="steps">
  <li class="reveal"><h3>Demande de devis</h3></li>
  <li class="reveal"><h3>Validation du partenariat</h3></li>
  <li class="reveal"><h3>Collecte des informations</h3></li>
  <li class="reveal"><h3>Rédaction et conception</h3></li>
  <li class="reveal"><h3>Contrôle qualité</h3></li>
  <li class="reveal"><h3>Livraison</h3></li>
 </ol>
</div></section>

<section class="sec sand" id="devis" aria-labelledby="h-devis"><div class="wrap">
 <div class="reveal"><h2 id="h-devis">Parlons de votre établissement et de vos besoins.</h2>
 </div>
 <form id="quote-form" class="panel reveal" novalidate autocomplete="on">
  <div class="pick full" id="pick" style="margin-bottom:18px" aria-live="polite"></div>
  <div class="fgrid">
   <div class="fld"><label for="f-institution_name">Nom de l’établissement *</label><input id="f-institution_name" name="institution_name" maxlength="150" required autocomplete="organization"><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-institution_type">Type d’établissement *</label><select id="f-institution_type" name="institution_type" required><option value="">Choisir…</option><option value="universite">Université (publique ou privée)</option><option value="grande_ecole">Grande école</option><option value="institut">Institut supérieur</option><option value="ecole_ingenieurs">École d’ingénieurs</option><option value="ecole_commerce">École de commerce et de management</option><option value="ecole_sante">École de santé</option><option value="centre_formation">Centre de formation professionnelle</option><option value="etablissement_technique">Établissement technique</option><option value="ong">ONG ou programme d’insertion professionnelle</option><option value="programme_jeunes">Programme d’accompagnement des jeunes</option><option value="autre">Autre</option></select><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-city">Ville *</label><input id="f-city" name="city" maxlength="80" required autocomplete="address-level2"><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-contact_name">Nom et prénom du responsable *</label><input id="f-contact_name" name="contact_name" maxlength="100" required autocomplete="name"><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-contact_role">Fonction du responsable *</label><input id="f-contact_role" name="contact_role" maxlength="100" required autocomplete="organization-title"><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-email">Adresse e-mail *</label><input id="f-email" name="email" type="email" maxlength="150" required autocomplete="email"><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-phone">Téléphone ou WhatsApp *</label><input id="f-phone" name="phone" type="tel" maxlength="30" required autocomplete="tel" placeholder="+237 6XX XXX XXX"><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-students">Nombre d’étudiants concernés *</label><input id="f-students" name="students" type="number" inputmode="numeric" min="1" max="100000" required><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-website">Site web de l’établissement <small>(facultatif)</small></label><input id="f-website" name="website" maxlength="200" autocomplete="url" placeholder="https://"><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-programs">Filières concernées <small>(facultatif)</small></label><input id="f-programs" name="programs" maxlength="300"><div class="err" role="alert"></div></div>
   <div class="fld"><label for="f-cv_language">Langue souhaitée des CV</label><select id="f-cv_language" name="cv_language"><option value="fr">Français</option><option value="en">Anglais</option><option value="fr_en">Français et anglais</option></select></div>
   <div class="fld"><label for="f-deadline">Date de livraison souhaitée <small>(facultatif)</small></label><input id="f-deadline" name="deadline" type="date" min="2026-12-13"><div class="err" role="alert"></div></div>
   <fieldset class="fld full" style="border:0;padding:0;margin:0"><legend style="font-weight:700;font-size:.92rem;margin-bottom:8px;color:var(--navy)">Services complémentaires souhaités <small>(facultatif, sur devis)</small></legend>
    <div class="ext"><label><input type="checkbox" name="extras" value="lettres"> Lettres de motivation</label><label><input type="checkbox" name="extras" value="linkedin"> Optimisation de profils LinkedIn</label><label><input type="checkbox" name="extras" value="entretiens"> Préparation aux entretiens</label><label><input type="checkbox" name="extras" value="ateliers"> Ateliers de recherche d’emploi</label><label><input type="checkbox" name="extras" value="insertion"> Accompagnement à l’insertion</label><label><input type="checkbox" name="extras" value="ressources"> Ressources et guides emploi</label><label><input type="checkbox" name="extras" value="offres"> Diffusion d’offres de stage et d’emploi</label><label><input type="checkbox" name="extras" value="jeunes_diplomes"> Accompagnement des jeunes diplômés</label></div></fieldset>
   <div class="fld full"><label for="f-message">Informations supplémentaires <small>(facultatif)</small></label><textarea id="f-message" name="message" maxlength="1500"></textarea></div>
   <div class="hp" aria-hidden="true"><label for="f-company_site">Ne pas remplir</label><input id="f-company_site" name="company_site" tabindex="-1" autocomplete="off"></div>
   <div class="fld full"><label class="consent" style="font-weight:500;color:var(--ink)"><input type="checkbox" id="f-consent" name="consent"> <span>J’accepte que HireMe utilise ces informations pour traiter ma demande de devis et me recontacter. Aucune donnée individuelle d’étudiant n’est collectée à ce stade. Je peux demander la suppression de mes données à admin@hiremegroup.com.</span></label><div class="err" id="err-consent" style="display:none;color:#b3261e;font-size:.86rem;margin-top:5px" role="alert">Votre accord est nécessaire pour traiter votre demande.</div></div>
  </div>
  <div class="cta-row" style="margin-top:24px"><button class="btn btn-primary" id="f-submit" type="submit"><span class="spin" aria-hidden="true"></span>Envoyer ma demande de devis</button>
   <a class="btn btn-wa" href="https://wa.me/237654250688?text=Bonjour%20HireMe%2C%20je%20souhaite%20un%20devis%20pour%20le%20service%20CV%20de%20notre%20%C3%A9tablissement." target="_blank" rel="noopener">Préférer WhatsApp</a></div>
  <div class="formmsg" id="form-msg" tabindex="-1"></div>
 </form>
</div></section>

<section class="sec" id="faq" aria-labelledby="h-faq"><div class="wrap">
 <div class="reveal"><h2 id="h-faq">Tout ce que votre établissement veut savoir.</h2></div>
 <div class="faq reveal"><details><summary>Quels documents les étudiants doivent-ils fournir ?</summary><div class="ans">Les informations nécessaires (parcours, formations, stages, projets, compétences) sont collectées de manière structurée une fois le partenariat validé. Les modalités précises sont définies avec chaque établissement.</div></details><details><summary>Peut-on commander moins de 400 CV ?</summary><div class="ans">Oui, sur devis personnalisé. Indiquez votre effectif dans le formulaire et nous établirons une proposition adaptée.</div></details><details><summary>Peut-on commander plus de 1 000 CV ?</summary><div class="ans">Oui, sur devis personnalisé, adapté à votre volume et à votre calendrier.</div></details><details><summary>Quels sont les délais de livraison ?</summary><div class="ans">Les délais dépendent du nombre de CV et du calendrier de collecte des informations. Ils sont convenus avec chaque établissement dans le devis personnalisé et l’accord de partenariat.</div></details><details><summary>Comment les informations des étudiants sont-elles protégées ?</summary><div class="ans">Nous appliquons le principe de minimisation : aucune information individuelle d’étudiant n’est demandée au stade du devis, et les données collectées ensuite sont traitées de façon confidentielle selon les conditions de l’accord de partenariat.</div></details><details><summary>Comment effectuer le paiement ?</summary><div class="ans">Les modalités de paiement sont précisées dans le devis personnalisé et l’accord de partenariat. Aucun paiement n’est demandé sur cette page.</div></details><details><summary>Garantissez-vous l’obtention d’un emploi ?</summary><div class="ans">Non. Un CV professionnel améliore la présentation d’un profil, mais nous ne garantissons ni entretien, ni stage, ni emploi.</div></details></div>
</div></section>

<section class="sec dark final" aria-labelledby="h-final"><div class="wrap reveal">
 <h2 id="h-final">Leur diplôme est une étape. Leur avenir professionnel commence maintenant.</h2>
 <p class="lede" style="margin:0 auto">Ensemble, donnons à vos étudiants les outils nécessaires pour entrer dans le monde professionnel avec confiance et crédibilité.</p>
 <div class="cta-row"><a class="btn btn-wa" href="#devis" style="background:#fff;color:var(--navy)">Devenir un établissement partenaire</a><a class="btn btn-ghost" href="https://wa.me/237654250688" target="_blank" rel="noopener">Discuter avec notre équipe sur WhatsApp</a></div>
 <div class="contacts"><span>Téléphone : <a href="tel:+237654250688">+237 654 250 688</a></span><span>WhatsApp : <a href="https://wa.me/237654250688" target="_blank" rel="noopener">wa.me/237654250688</a></span></div>
</div></section>
</main>
<footer><div class="wrap">© 2026 HireMe · MonCVPro · <a href="/">Retour à l’accueil</a></div></footer>
<div class="stickybar"><span>Devis gratuit<br>pour votre établissement</span><a class="btn btn-primary" href="#devis">Demander un devis</a></div>
<a class="fwa" href="https://wa.me/237654250688?text=Bonjour%20HireMe%2C%20je%20souhaite%20des%20informations%20sur%20le%20service%20CV%20pour%20%C3%A9tablissements." target="_blank" rel="noopener" aria-label="Discuter avec HireMe sur WhatsApp"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3C9 3 3.4 8.6 3.4 15.5c0 2.4.7 4.7 1.9 6.6L3 29l7.1-2.2c1.8 1 3.8 1.5 5.9 1.5 6.9 0 12.6-5.6 12.6-12.6C28.6 8.6 22.9 3 16 3zm0 22.9c-1.9 0-3.700-.5-5.300-1.500l-.4-.2-4.200 1.300 1.400-4.100-.3-.4a10.300 10.300 0 0 1-1.600-5.500C5.600 9.800 10.300 5.200 16 5.200s10.400 4.600 10.400 10.300S21.700 25.900 16 25.900zm5.700-7.700c-.3-.2-1.900-.9-2.200-1s-.5-.2-.7.200-.8 1-.9 1.100c-.2.200-.3.200-.6.100-.3-.2-1.300-.5-2.500-1.500-.9-.8-1.500-1.800-1.700-2.100-.2-.3 0-.5.100-.6l.5-.5c.1-.2.200-.3.300-.5s0-.4 0-.5c-.100-.2-.7-1.700-1-2.300-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.100-.8.400-.3.300-1.100 1.100-1.100 2.600s1.100 3 1.300 3.200c.2.200 2.200 3.400 5.300 4.700 3.100 1.300 3.100.9 3.600.8.600-.1 1.900-.8 2.100-1.500.3-.7.3-1.400.2-1.500-.1-.2-.3-.2-.6-.4z"/></svg></a>
<script src="/assets/js/campus.js?v=20261212c" defer></script>
</body>
</html>
