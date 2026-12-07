<?php
require_once __DIR__.'/../includes/magic-box.php'; mb_session();
$products=json_decode(file_get_contents(__DIR__.'/../includes/magic-box-products.json'),true);
$edition=null;$stock=null;
try {$pdo=hiremeDatabaseConnect();$edition=mb_edition($pdo);if($edition)$stock=mb_stock($pdo,(int)$edition['id']);}catch(Throwable $e){}
$available=$edition && $edition['status']==='open' && $edition['rights_confirmed'] && $edition['product_id'] && getenv('CHARIOW_API_KEY') && (int)$stock['used']<(int)$edition['capacity'];
$price=$edition['price']??5000;
$products=mb_products($pdo??null,$edition);
$available=$available && count($products)>0;
$sceneCovers=array_column(json_decode(file_get_contents(__DIR__.'/../includes/magic-box-products.json'),true),'scene_image','image');
$catalogueValue=array_sum(array_column($products,'price'));
$money=fn($v)=>number_format((int)$v,0,',',' ');
?><!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0b1f3a"><meta name="csrf-token" content="<?=mb_escape($_SESSION['mb_csrf'])?>">
<title>HireMe Magic Box — <?=count($products)?> produits numériques à <?=$money($price)?> FCFA</title>
<meta name="description" content="Découvrez la HireMe Magic Box : <?=count($products)?> produits numériques pour votre carrière et 30 jours Premium sur @HireMeJobsBot à <?=$money($price)?> FCFA. 10 coffrets par mois au Cameroun.">
<link rel="canonical" href="https://moncvpro.hiremeguide.com/magic-box/">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta property="og:type" content="website">
<meta property="og:site_name" content="HireMe Cameroon">
<meta property="og:locale" content="fr_CM">
<meta property="og:url" content="https://moncvpro.hiremeguide.com/magic-box/">
<meta property="og:title" content="HireMe Magic Box — <?=count($products)?> produits numériques à <?=$money($price)?> FCFA">
<meta property="og:description" content="<?=count($products)?> ressources numériques + 30 jours Premium HireMe sur Telegram. Un paiement unique de <?=$money($price)?> FCFA. 10 coffrets par édition mensuelle.">
<meta property="og:image" content="https://moncvpro.hiremeguide.com/assets/magic-box/og-magic-box.jpg">
<meta property="og:image:secure_url" content="https://moncvpro.hiremeguide.com/assets/magic-box/og-magic-box.jpg">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta property="og:image:alt" content="HireMe Magic Box : le coffret de ressources numériques pour votre carrière">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="HireMe Magic Box — <?=count($products)?> produits numériques à <?=$money($price)?> FCFA">
<meta name="twitter:description" content="Les ressources HireMe et 30 jours Premium sur @HireMeJobsBot. Paiement unique, 10 coffrets par mois.">
<meta name="twitter:image" content="https://moncvpro.hiremeguide.com/assets/magic-box/og-magic-box.jpg">
<meta name="twitter:image:alt" content="Le coffret numérique HireMe Magic Box">
<?php $faviconBase='/'; require __DIR__.'/../includes/site-favicons.php'; ?>
<link rel="stylesheet" href="/assets/css/magic-box-v2.css?v=20261122-1"><script defer src="/assets/js/magic-box.js?v=20261119-ic"></script><script defer src="/assets/js/magic-box-chat-v2.js?v=20261119-1"></script>
<script type="application/ld+json"><?=json_encode(['@context'=>'https://schema.org','@type'=>'Product','name'=>'HireMe Magic Box','url'=>'https://moncvpro.hiremeguide.com/magic-box/','image'=>'https://moncvpro.hiremeguide.com/assets/magic-box/og-magic-box.jpg','description'=>count($products).' produits numériques et 30 jours Premium HireMe sur Telegram.','brand'=>['@type'=>'Brand','name'=>'HireMe Cameroon'],'offers'=>['@type'=>'Offer','url'=>'https://moncvpro.hiremeguide.com/magic-box/','seller'=>['@type'=>'Organization','name'=>'HireMe Cameroon'],'price'=>(string)$price,'priceCurrency'=>'XAF','availability'=>'https://schema.org/'.($available?'InStock':'OutOfStock')]],JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE)?></script><?php require __DIR__.'/../includes/meta-pixel.php'; ?><script>window.MB_PRICE=<?=(int)$price?>;fbq('track','ViewContent',{content_name:'HireMe Magic Box',content_type:'product',value:<?=(int)$price?>,currency:'XAF'});</script></head>
<?php
/* ====== À PERSONNALISER (laisser vide '' pour masquer le bloc) ====== */
$mbPayMethods  = 'MTN MoMo, Orange Money, carte bancaire ou paiement bancaire';          // ex. 'MTN Mobile Money, Orange Money ou carte bancaire'
$mbRefund      = 'Satisfait ou remboursé : si vous ne recevez pas tout ce que vous avez payé, ou si vous n’êtes pas satisfait, nous vous remboursons.';                      // ex. 'Si vous ne recevez pas vos ressources sous 48 h, nous vous remboursons intégralement.'
$mbDelivery    = 'immédiatement';                      // ex. 'en moins de 24 h (jours ouvrables)'
$mbPastBuyers  = 3;                       // achats réels avant cette édition
$mbFounderName = 'Ndintek Handson Njai';                      // ex. 'Handson, fondateur de HireMe'
$mbFounderPhoto= '/assets/magic-box/fondateur.jpg?v=3';                      // ex. '/assets/magic-box/fondateur.jpg'
$mbTestimonials= [                        // avis RÉELS uniquement, avec l’accord du client
  // ['name'=>'Prénom','city'=>'Douala','text'=>'Ce que la personne a écrit.'],
];
/* ===================================================================== */
$moisFr=['01'=>'janvier','02'=>'février','03'=>'mars','04'=>'avril','05'=>'mai','06'=>'juin','07'=>'juillet','08'=>'août','09'=>'septembre','10'=>'octobre','11'=>'novembre','12'=>'décembre'];
$editionMonth=$moisFr[substr((string)($edition['month_key']??date('Y-m')),5,2)]??'';
$left=($edition&&$stock)?max(0,(int)$edition['capacity']-(int)$stock['used']):null;
$capacity=(int)($edition['capacity']??10);
$buyers=$mbPastBuyers+(int)($stock['paid']??0);
$wa=preg_replace('/\D+/','',(string)($edition['whatsapp']??''));
$waLink=$wa?'https://wa.me/'.$wa.'?text='.rawurlencode('Bonjour HireMe, j’ai une question sur la Magic Box.'):'';
$waPayLink=$wa?'https://wa.me/'.$wa.'?text='.rawurlencode('Bonjour HireMe, mon paiement Magic Box n’a pas abouti. Pouvez-vous m’aider ?'):'';
$benefits=[
 'Modèles de CV'=>['Postuler','Un CV propre et moderne en une soirée : choisissez un modèle, remplacez le texte, exportez.'],
 'cabinets RH'=>['Où postuler','Les cabinets de recrutement au Cameroun, pour savoir à qui envoyer votre CV.'],
 'Formations Premium'=>['Se former','Une grande bibliothèque de formations et de produits digitaux pour apprendre à votre rythme.'],
 'Lettres de Motivation'=>['Postuler','Des modèles de lettres pour ne plus jamais partir d’une page blanche.'],
 'Apprenez n’importe quoi'=>['Se former','Les plateformes où vous former gratuitement en ligne, classées et expliquées.'],
 'Questions d’entretien'=>['Entretien','Les questions que posent les recruteurs, et comment y répondre avec assurance.'],
 'messages professionnels'=>['Postuler','Des messages prêts à copier pour postuler et relancer un recruteur avec politesse.'],
 'Annuaire'=>['Où postuler','Une liste d’entreprises camerounaises pour cibler vos candidatures spontanées.'],
 'tu chômes'=>['Rebondir','Un regard honnête sur ce qui bloque votre recherche, et un plan d’action sur 30 jours.'],
 'TikTok'=>['Revenus en ligne','Un guide pas à pas pour créer et faire grandir un compte TikTok depuis l’Afrique.'],
 'Anti-Arnaques'=>['Se protéger','Repérer les fausses offres d’emploi et les arnaques au recrutement avant qu’elles ne vous coûtent.'],
];
$benefit=function($p)use($benefits){foreach($benefits as $k=>$v){if(mb_stripos($p['name'],$k)!==false){if(!empty($p['description']))$v[1]=$p['description'];return $v;}}return ['Inclus',$p['description']?:'Ressource numérique du catalogue HireMe.'];};
$cover=fn($p)=>$sceneCovers[$p['image']]??$p['image'];
$buyAttr=$available?'':'disabled';
?>
<body class="mb2">
<a class="skip" href="#contenu">Aller au contenu</a>
<div class="topbar"><?php if($left!==null):?><span class="pulse"></span> Édition de <?=mb_escape($editionMonth)?> : <strong><?=$left?> coffret<?=$left>1?'s':''?> restant<?=$left>1?'s':''?></strong> sur <?=$capacity?><?php else:?>La prochaine édition se prépare<?php endif;?></div>
<header class="nav"><a href="/" class="brand">HireMe<span>.</span></a><nav aria-label="Navigation Magic Box"><a href="#contenu">Le contenu</a><a href="#paiement">Le paiement</a><a href="#questions">Questions</a></nav><?php if($waLink):?><a class="nav-wa" href="<?=mb_escape($waLink)?>" target="_blank" rel="noopener">WhatsApp</a><?php endif;?></header>

<main>
<section class="hero">
 <div class="hero-copy">
  <p class="kicker">HireMe Magic Box · Cameroun</p>
  <h1>Arrêtez de chercher<br>un emploi <em>seul.</em></h1>
  <p class="lead"><?=count($products)?> ressources pour votre CV, vos lettres et vos entretiens, plus <strong>30 jours d’offres d’emploi sur Telegram</strong>, par métier et par ville.</p>
  <div class="price-card">
   <div><span class="label">Valeur des ressources</span><s><?=$money($catalogueValue)?> FCFA</s></div>
   <div><span class="label">Votre prix</span><strong><?=$money($price)?> <small>FCFA</small></strong></div>
   <span class="once">Une seule fois · pas d’abonnement</span>
  </div>
  <button class="primary big" data-buy <?=$buyAttr?>>Je veux ma Magic Box <span aria-hidden="true">→</span></button>
  <ul class="trust">
   <li>🔒 Paiement sécurisé par Chariow</li>
   <li>📱 MoMo, Orange Money, carte</li>
   <li>⚡ Accès immédiat après paiement</li>
   <?php if($mbRefund):?><li>↩️ Satisfait ou remboursé</li><?php endif;?>
   <?php if($waLink):?><li>💬 <a href="<?=mb_escape($waLink)?>" target="_blank" rel="noopener">Une question ? WhatsApp</a></li><?php endif;?>
  </ul>
  <?php if($mbFounderPhoto):?><a class="founder-chip" href="#fondateur"><img src="<?=mb_escape($mbFounderPhoto)?>" alt="" width="44" height="44"><span>Préparé par <strong><?=mb_escape($mbFounderName)?></strong><small>500+ CV conçus · 300+ recruteurs partenaires</small></span></a><?php endif;?>
  <?php if($buyers>0):?><p class="social-proof"><span class="avatars" aria-hidden="true"><i>✓</i><i>✓</i><i>✓</i></span><?=$buyers?> membres de la communauté ont déjà leur coffret</p><?php endif;?>
 </div>
 <div class="hero-visual" aria-hidden="true">
  <div class="box">
   <div class="covers"><?php foreach(array_slice($products,0,6) as $p):?><img src="<?=mb_escape($cover($p))?>" alt="" width="160" height="160" loading="eager" referrerpolicy="no-referrer"><?php endforeach;?></div>
   <div class="box-label"><strong>MAGIC BOX</strong><span><?=count($products)?> ressources + 30 jours Premium</span></div>
  </div>
  <div class="sticker"><span>+30 j<br>Premium</span></div>
 </div>
</section>

<section class="letter section" id="fondateur">
 <div class="letter-card">
  <?php if($mbFounderPhoto):?><img class="founder" src="<?=mb_escape($mbFounderPhoto)?>" alt="<?=mb_escape($mbFounderName?:'L’équipe HireMe')?>" width="96" height="96" loading="lazy"><?php else:?><div class="founder initials" aria-hidden="true">NH</div><?php endif;?>
  <p class="kicker">Un mot du fondateur</p>
  <h2>Vous n’avez pas à chercher un emploi seul</h2>
  <ul class="creds"><li><strong>500+</strong><span>CV conçus</span></li><li><strong>10 000+</strong><span>personnes ont trouvé un emploi grâce à HireMe</span></li><li><strong>300+</strong><span>recruteurs avec qui je travaille</span></li></ul>
  <p>Je suis spécialiste en recrutement (talent sourcing) et concepteur de CV. J’ai créé HireMe au Cameroun pour rendre les opportunités d’emploi et les ressources de carrière plus accessibles. Aujourd’hui, nous partageons chaque jour des offres avec plus de <strong>30 000 chercheurs d’emploi</strong>, et notre chatbot Telegram aide chacun à trouver les offres qui lui correspondent.</p>
  <p>Chaque jour aussi, on nous pose les mêmes questions : <em>« Comment faire un bon CV ? Que répondre en entretien ? À qui envoyer ma candidature ? »</em></p>
  <p>Alors nous avons réuni dans un seul coffret les ressources que nous recommandons le plus : guides, modèles, annuaires de recrutement et outils pour vous former, à un prix accessible.</p>
  <p>Soyons honnêtes : aucun coffret ne garantit un emploi. Mais c’est un vrai coup de main pour postuler mieux, plus vite, et sans vous sentir seul.</p>
  <p>Notre ambition : aider <strong>un million de Camerounais</strong> à trouver un emploi d’ici 2035. Merci de faire partie de l’aventure.</p>
  <p class="sign">— <?=mb_escape($mbFounderName?:'L’équipe HireMe Cameroon')?><?php if($mbFounderName):?><span>Fondateur de HireMe · Talent sourcing &amp; conception de CV</span><?php endif;?></p>
 </div>
</section>

<section id="contenu" class="section">
 <div class="heading"><p class="kicker">Ce que vous recevez</p><h2><?=count($products)?> ressources, pour chaque étape<br>de votre recherche</h2></div>
 <div class="product-grid">
 <?php foreach($products as $i=>$product):[$tag,$text]=$benefit($product);?>
  <article class="product-card reveal">
   <img src="<?=mb_escape($cover($product))?>" alt="Couverture — <?=mb_escape(str_replace('_',' ',$product['name']))?>" loading="lazy" width="120" height="120" referrerpolicy="no-referrer">
   <div><span class="tag"><?=mb_escape($tag)?></span><h3><?=mb_escape(str_replace('_',' ',$product['name']))?></h3><p><?=mb_escape($text)?></p><span class="value">Valeur : <?=$money($product['price'])?> FCFA</span></div>
  </article>
 <?php endforeach;?>
  <article class="product-card bonus reveal"><div class="bonus-icon" aria-hidden="true">✦</div><div><span class="tag">Bonus</span><h3>30 jours Premium sur @HireMeJobsBot</h3><p>Recherches illimitées et alertes emploi sur Telegram : tapez un métier et une ville, le bot trouve les offres.</p></div></article>
 </div>
 <div class="total"><span>Valeur totale des ressources : <s><?=$money($catalogueValue)?> FCFA</s></span><strong>Aujourd’hui : <?=$money($price)?> FCFA</strong><button class="primary" data-buy <?=$buyAttr?>>Je prends ma Magic Box →</button></div>
 <p class="fine">Valeurs de référence du catalogue HireMe. Certains guides figurent aussi dans d’autres packs : les contenus qui se recoupent ne constituent pas une économie supplémentaire.</p>
</section>

<section class="section video-sec">
 <div class="heading"><p class="kicker">En 1 minute</p><h2>Ouvrez le coffret avec nous</h2></div>
 <video controls playsinline preload="none" poster="/assets/magic-box/video-poster.jpg" width="720"><source src="/assets/magic-box/magic-box-video-2.mp4" type="video/mp4"></video>
</section>

<section id="premium" class="premium section"><div class="phone-demo reveal" data-chat-demo>
<div class="phone tg"><div class="phone-top"><span aria-hidden="true">←</span><img class="bot-avatar" src="/assets/magic-box/hireme-bot-sm.png" alt="Photo de profil HireMe Jobs Bot" width="40" height="40" loading="lazy"><span>HireMe 🇨🇲 | Offres d’emploi<small data-chat-status>bot</small></span></div>
<div class="demo-log" tabindex="0" role="region" aria-label="Conversation avec HireMe Jobs Bot" aria-live="off">
<div class="bubble user" data-chat-step data-at="1600" data-type="/start">/start<small>14:25 ✓✓</small></div>
<div class="bubble bot" data-chat-step data-at="3600">Bonjour ! Je suis HireMe Jobs 🇨🇲<br>Dites-moi le métier et la ville que vous cherchez (ex : « comptable à Douala »), je cherche pour vous dans nos offres et sur les sites d’emploi du Cameroun.<br><span class="tg-muted">3 recherches gratuites par jour · <b>/premium</b> pour l’illimité et les alertes.</span></div>
<div class="tg-keys" data-chat-step data-at="4600"><span>🔎 Chercher un emploi</span><span>🏢 Infos entreprise</span><span>🔔 Alertes emploi (Premium)</span><span>⭐ Premium</span><span>📄 Faire créer mon CV</span><span>🛡️ Anti-arnaque</span></div>
<div class="bubble user" data-chat-step data-at="8200" data-type="Comptable Douala">Comptable Douala<small>14:25 ✓✓</small></div>
<div class="bubble bot" data-chat-step data-at="10000">🔎 <b>10 offres trouvées</b> — touchez « Voir plus » pour lire l’offre complète.</div>
<div class="bubble bot job" data-chat-step data-at="11400"><b>1. Accounting Assistant</b><br>🏢 HORIZON ETS GROUP<br>📍 Douala<span class="tg-btn">📖 Voir plus</span></div>
<div class="bubble bot job" data-chat-step data-at="12900"><b>2. Chief Accountant</b><br>🏢 TIM HILLS CAMEROON<br>📍 Douala · 📄 CDI<span class="tg-btn">📖 Voir plus</span></div>
<div class="bubble bot job" data-chat-step data-at="14400"><b>3. Accountant</b><br>🏢 NDECCUL (microfinance)<br>📍 Douala<span class="tg-btn">📖 Voir plus</span></div>
<div class="bubble bot demo-bonus" data-chat-step data-at="16600">⭐ Avec <b>Premium</b> : recherches illimitées et alertes emploi. 30 jours inclus dans votre Magic Box.</div>
<div class="demo-typing" data-chat-typing hidden aria-hidden="true"><span></span><span></span><span></span><small>HireMe écrit…</small></div>
</div>
<div class="phone-input" aria-hidden="true"><span data-chat-draft>Message</span><b>➤</b></div>
</div>
<div class="demo-controls" hidden><button type="button" data-chat-pause aria-pressed="false">Mettre en pause</button><button type="button" data-chat-replay>↻ Rejouer</button></div>
<p class="fine demo-caption">Reconstitution d’une vraie recherche sur @HireMeJobsBot (novembre 2026). Les offres affichées peuvent avoir expiré.</p>
</div><div class="premium-copy"><p class="kicker">Le bonus inclus</p><h2>Les offres d’emploi viennent à vous, sur Telegram</h2><p>Écrivez simplement un métier et une ville, par exemple <strong>« comptable Douala »</strong>. <strong>@HireMeJobsBot</strong> cherche pour vous dans les offres HireMe et sur les sites d’emploi du Cameroun.</p><p>Gratuitement, vous avez 3 recherches par jour. Votre Magic Box vous offre <strong>30 jours Premium</strong> :</p><ul class="checks"><li>Recherches illimitées</li><li>Alertes emploi</li><li>Activé par notre équipe après votre paiement</li><li>Aucun renouvellement automatique</li></ul><p class="fine">Service Premium HireMe sur Telegram, à ne pas confondre avec l’abonnement Telegram Premium.</p></div></section>

<section class="section audience">
 <div class="heading"><p class="kicker">Pour qui ?</p><h2>Ce coffret est fait pour vous si…</h2></div>
 <div class="audience-grid">
  <div><span>🎓</span><h3>Vous sortez de l’école</h3><p>Et vous ne savez pas par où commencer : CV, lettre, premières candidatures.</p></div>
  <div><span>🔎</span><h3>Vous cherchez depuis longtemps</h3><p>Vous envoyez des candidatures sans réponse et voulez changer de méthode.</p></div>
  <div><span>🔁</span><h3>Vous voulez changer de voie</h3><p>Vous voulez vous former et présenter votre parcours sous un nouveau jour.</p></div>
 </div>
</section>

<?php if($mbTestimonials):?>
<section class="section reviews"><div class="heading"><p class="kicker">Ils ont leur coffret</p><h2>Ce qu’en disent nos membres</h2></div><div class="review-grid"><?php foreach($mbTestimonials as $t):?><figure><blockquote>« <?=mb_escape($t['text'])?> »</blockquote><figcaption><strong><?=mb_escape($t['name'])?></strong><?=!empty($t['city'])?' · '.mb_escape($t['city']):''?></figcaption></figure><?php endforeach;?></div></section>
<?php endif;?>

<section id="paiement" class="section pay">
 <div class="heading"><p class="kicker">Simple et sécurisé</p><h2>Comment se passe la commande</h2></div>
 <ol class="pay-steps">
  <li><b>1</b><div><h3>Vos coordonnées</h3><p>Cliquez sur « Je veux ma Magic Box » et indiquez votre nom, votre email et votre numéro WhatsApp. 30 secondes.</p></div></li>
  <li><b>2</b><div><h3>La page de paiement Chariow</h3><p>Vous êtes dirigé vers la page de paiement sécurisée de Chariow. Choisissez votre moyen de paiement (<?=mb_escape($mbPayMethods)?>).</p></div></li>
  <li><b>3</b><div><h3>Validez sur votre téléphone</h3><p>Une demande de paiement apparaît sur votre téléphone. <strong>Entrez votre code secret pour confirmer</strong> : sans cette validation, le paiement n’aboutit pas.</p></div></li>
  <li><b>4</b><div><h3>Recevez votre coffret</h3><p>Vous recevez <strong>toutes vos ressources immédiatement</strong> après le paiement. Un bouton WhatsApp vous permet ensuite d’activer vos 30 jours Premium avec notre équipe.</p></div></li>
 </ol>
 <div class="pay-help">
  <h3>Le paiement n’a pas marché ?</h3>
  <ul><li>Vérifiez que votre solde couvre <?=$money($price)?> FCFA et les frais éventuels de votre opérateur.</li><li>Validez la demande rapidement sur votre téléphone : elle expire au bout de quelques minutes.</li><li>Vérifiez que le numéro saisi sur Chariow est bien celui de votre compte Mobile Money.</li></ul>
  <p>Votre commande reste enregistrée.<?php if($waPayLink):?> <a href="<?=mb_escape($waPayLink)?>" target="_blank" rel="noopener">Écrivez-nous sur WhatsApp</a> : on vous aide à finaliser.<?php endif;?></p>
 </div>
</section>

<section class="section offer">
 <p class="kicker">Édition de <?=mb_escape($editionMonth)?></p>
 <h2>Votre coffret vous attend</h2>
 <div class="offer-price"><s><?=$money($catalogueValue)?></s> <?=$money($price)?> <small>FCFA</small></div>
 <p><?=count($products)?> ressources numériques + 30 jours Premium HireMe</p>
 <?php if($left!==null):?><div class="stock"><div class="bar"><span style="width:<?=$capacity?round(100*($capacity-$left)/$capacity):0?>%"></span></div><p><?=$left?> coffret<?=$left>1?'s':''?> restant<?=$left>1?'s':''?> sur <?=$capacity?> pour cette édition</p></div><?php else:?><p class="stock">La prochaine édition se prépare. Les ventes ne sont pas encore ouvertes.</p><?php endif;?>
 <button class="primary big" data-buy <?=$buyAttr?>>Je veux ma Magic Box — <?=$money($price)?> FCFA →</button>
 <ul class="guarantees"><li>✓ Paiement unique, sans abonnement</li><li>✓ Paiement sécurisé par Chariow</li><li>✓ Une vraie équipe sur WhatsApp</li><?php if($mbRefund):?><li>✓ <?=mb_escape($mbRefund)?></li><?php endif;?></ul>
 <?php if($waLink):?><p class="ask">Une hésitation ? <a href="<?=mb_escape($waLink)?>" target="_blank" rel="noopener">Posez-nous votre question sur WhatsApp</a></p><?php endif;?>
</section>

<section id="questions" class="section faq"><div class="heading"><p class="kicker">Questions fréquentes</p><h2>Tout savoir avant de commander</h2></div><?php
$faq=[
'Que contient la Magic Box ?'=>'Les '.count($products).' ressources numériques présentées sur cette page et 30 jours de service Premium HireMe sur @HireMeJobsBot.',
'Comment vais-je recevoir mes produits ?'=>'Immédiatement après le paiement, vous recevez toutes les ressources du coffret. Pour activer vos 30 jours Premium, un bouton WhatsApp sur votre page de confirmation vous met en contact avec notre équipe.',
'Quels moyens de paiement acceptez-vous ?'=>'Le paiement se fait sur la page sécurisée de Chariow : '.$mbPayMethods.'. HireMe ne voit jamais vos codes ni vos identifiants de paiement.',
'Mon paiement a échoué, que faire ?'=>'Vérifiez votre solde, puis relancez le paiement et validez rapidement la demande sur votre téléphone. Votre commande reste enregistrée : écrivez-nous sur WhatsApp et nous vous aidons à finaliser.',
'Est-ce un abonnement ?'=>'Non. Le paiement est unique. Le service Premium expire après 30 jours. Vous conservez les fichiers téléchargés selon leur licence.',
'Pourquoi seulement '.$capacity.' coffrets ?'=>'Chaque édition mensuelle compte '.$capacity.' places, pour que notre équipe puisse livrer et accompagner chaque membre sur WhatsApp. Les places affichées proviennent des commandes enregistrées.',
'Le coffret garantit-il un emploi ?'=>'Non. HireMe fournit des ressources et un accompagnement dans votre recherche. Aucune embauche ni aucun revenu ne sont garantis.',
'Comment mes données sont-elles utilisées ?'=>'Vos coordonnées servent au traitement de votre commande et à la livraison. La réception d’offres nécessite un accord distinct et facultatif. Consultez notre notice de confidentialité.',
];
if($mbRefund)$faq=array_slice($faq,0,5,true)+['Puis-je être remboursé ?'=>$mbRefund.' Écrivez-nous sur WhatsApp ou à admin@hiremegroup.com avec votre référence de commande.']+array_slice($faq,5,null,true);
foreach($faq as $q=>$a):?><details><summary><?=mb_escape($q)?></summary><p><?=mb_escape($a)?></p></details><?php endforeach;?></section>
</main>

<footer><a class="brand" href="/">HireMe<span>.</span></a><p>HireMe — Vous n’avez pas à chercher un emploi seul.</p><a href="mailto:admin@hiremegroup.com">admin@hiremegroup.com</a><a href="/magic-box/privacy">Confidentialité et données</a><span>© <?=date('Y')?> HireMe Cameroon</span></footer>

<?php if($waLink):?><a class="wa-float" href="<?=mb_escape($waLink)?>" target="_blank" rel="noopener" aria-label="Écrire à HireMe sur WhatsApp"><span class="wa-ring" aria-hidden="true"></span><svg viewBox="0 0 32 32" width="26" height="26" aria-hidden="true"><path fill="currentColor" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.6c-2 0-4-.6-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.6 10.6 0 1 1 16 26.6zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.4 6.4 0 0 0 1.3 3.4c.2.2 2.2 3.4 5.4 4.8 2 .9 2.8.9 3.8.8.6-.1 1.9-.8 2.2-1.5s.3-1.4.2-1.5-.3-.2-.6-.4z"/></svg></a><?php endif;?>
<div class="mobile-bar"><span><s><?=$money($catalogueValue)?></s><strong><?=$money($price)?> FCFA</strong></span><button class="primary" data-buy <?=$buyAttr?>>Je veux ma Box →</button></div>

<dialog id="lead-dialog"><form id="lead-form"><button type="button" class="close" aria-label="Fermer le formulaire">×</button><p class="kicker">Étape 1 sur 2 · Vos coordonnées</p><h2>Votre Magic Box vous attend</h2><p class="dlg-sub">Indiquez où vous livrer. À l’étape 2, vous payez <?=$money($price)?> FCFA sur la page sécurisée de Chariow.</p><label>Prénom et nom<input name="name" autocomplete="name" required maxlength="101" placeholder="Votre prénom et votre nom"></label><label>Email<input name="email" type="email" autocomplete="email" required maxlength="254" placeholder="vous@exemple.com"></label><div class="phone-fields"><label>Pays<select name="country"><option value="CM">Cameroun +237</option><option value="CI">Côte d’Ivoire +225</option><option value="SN">Sénégal +221</option><option value="GA">Gabon +241</option><option value="CG">Congo +242</option><option value="TD">Tchad +235</option><option value="FR">France +33</option><option value="BE">Belgique +32</option><option value="CA">Canada +1</option><option value="US">États-Unis +1</option><option value="NG">Nigeria +234</option></select></label><label>Numéro WhatsApp<input name="phone" type="tel" autocomplete="tel" required maxlength="24" placeholder="+237 6XX XXX XXX"></label></div><label class="consent"><input name="consent" type="checkbox" required><span>J’accepte que HireMe utilise mes coordonnées pour traiter ma commande et me contacter concernant mon achat. <a href="/magic-box/privacy">Confidentialité</a></span></label><label class="consent"><input name="marketing" type="checkbox"><span>Je souhaite recevoir les offres et actualités HireMe par email ou WhatsApp (facultatif).</span></label><p id="form-error" role="alert"></p><button class="primary big" type="submit">Continuer vers le paiement ↗</button><?php if($wa):?><a class="dlg-wa" href="<?=mb_escape('https://wa.me/'.$wa.'?text='.rawurlencode('Bonjour HireMe, je veux commander la Magic Box ('.$money($price).' FCFA).'))?>" target="_blank" rel="noopener"><svg viewBox="0 0 32 32" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.6c-2 0-4-.6-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.6 10.6 0 1 1 16 26.6z"/></svg>Vous préférez commander sur WhatsApp&nbsp;? Écrivez-nous</a><?php endif;?><p class="dlg-tip">📱 Gardez votre téléphone à portée de main : vous devrez valider le paiement avec votre code secret.</p><p class="fine">Chariow traite votre paiement. HireMe ne collecte aucun code ni identifiant de paiement.</p></form></dialog>
</body></html>
