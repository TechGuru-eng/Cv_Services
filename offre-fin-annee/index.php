<?php
require_once __DIR__ . '/../includes/order-pricing.php';
if (str_ends_with(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/offre-fin-annee')) {
    header('Location: offre-fin-annee/', true, 301);
    exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Offre de Noël : CV et lettre de motivation à prix libre | HireMe</title>
<meta name="description" content="Pour Noël, commandez un CV personnalisé en PDF ou Word et une lettre de motivation sur mesure. Choisissez jusqu’à deux documents et fixez votre prix en FCFA.">
<link rel="canonical" href="https://moncvpro.hiremeguide.com/offre-fin-annee/">
<meta property="og:type" content="website">
<meta property="og:site_name" content="HireMe">
<meta property="og:locale" content="fr_CM">
<meta property="og:url" content="https://moncvpro.hiremeguide.com/offre-fin-annee/">
<meta property="og:title" content="Offre de Noël : votre CV, votre prix | HireMe">
<meta property="og:description" content="CV PDF, CV Word + PDF ou lettre de motivation. Choisissez jusqu’à deux documents et payez le montant que vous décidez en FCFA.">
<meta property="og:image" content="https://moncvpro.hiremeguide.com/offre-fin-annee/social.png">
<meta property="og:image:secure_url" content="https://moncvpro.hiremeguide.com/offre-fin-annee/social.png">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1732">
<meta property="og:image:height" content="908">
<meta property="og:image:alt" content="Offre de Noël HireMe : votre CV, votre prix, avec le Père Noël">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Offre de Noël : votre CV, votre prix | HireMe">
<meta name="twitter:description" content="CV PDF, CV Word + PDF ou lettre de motivation. Choisissez jusqu’à deux documents et payez le montant que vous décidez en FCFA.">
<meta name="twitter:image" content="https://moncvpro.hiremeguide.com/offre-fin-annee/social.png">
<meta name="twitter:image:alt" content="Offre de Noël HireMe : votre CV, votre prix, avec le Père Noël">
<link rel="icon" href="../assets/favicons/favicon-32.png">
<link rel="stylesheet" href="offre.css">
<script src="../assets/vendor/gsap-3.15.0.min.js" defer></script>
<script src="offre.js" defer></script>
<script src="../assets/js/site-language.js?v=11" defer></script>
</head>
<body>
<header class="shell masthead">
    <a class="brand" href="../"><img src="../assets/favicons/favicon-48.png" width="40" height="40" alt="">HireMe</a>
    <div class="header-actions">
        <a class="header-link" href="#commande">Commander <span aria-hidden="true">↗</span></a>
        <div class="offer-language" data-language-slot></div>
    </div>
</header>
<noscript><p class="shell">Pour commander, activez JavaScript ou contactez <a href="https://wa.me/237654250688">HireMe sur WhatsApp</a>.</p></noscript>
<main class="offer-flow">
    <section class="shell hero" aria-labelledby="titre">
        <div class="pitch">
            <p class="eyebrow">✦ Édition de Noël · HireMe</p>
            <h1 id="titre">Votre CV, votre prix.</h1>
            <p>Pour Noël, on prépare votre CV ou votre lettre de motivation. Choisissez jusqu’à deux documents et fixez votre prix en FCFA.</p>
            <ul class="perks">
                <li>CV prêt à envoyer ou modifiable</li>
                <li>Lettre adaptée au poste que vous visez</li>
            </ul>
            <a class="button primary" href="#commande">Composer ma commande <span aria-hidden="true">→</span></a>
        </div>
        <figure class="scene">
            <span class="scene-badge" aria-hidden="true">✦ Prix libre</span>
            <svg viewBox="0 0 440 440" role="img" aria-label="Père Noël qui danse entre deux documents et un cadeau doré">
                <defs>
                    <linearGradient id="suit" x2="1" y2="1">
                        <stop stop-color="#ff746c"/><stop offset=".42" stop-color="#e93236"/><stop offset="1" stop-color="#8c132d"/>
                    </linearGradient>
                    <radialGradient id="skin" cx=".32" cy=".25" r=".75">
                        <stop stop-color="#fff1d4"/><stop offset=".62" stop-color="#ffd2a5"/><stop offset="1" stop-color="#e49377"/>
                    </radialGradient>
                    <linearGradient id="snow" x2=".65" y2="1">
                        <stop stop-color="#fff"/><stop offset=".5" stop-color="#f5fbfd"/><stop offset="1" stop-color="#bdd7e4"/>
                    </linearGradient>
                    <linearGradient id="gold" x2="1" y2=".38">
                        <stop stop-color="#a55300"/><stop offset=".23" stop-color="#ffb900"/><stop offset=".47" stop-color="#fff1a0"/><stop offset=".7" stop-color="#ffc300"/><stop offset="1" stop-color="#b76c00"/>
                    </linearGradient>
                    <linearGradient id="ink" x2=".9" y2="1">
                        <stop stop-color="#43545d"/><stop offset=".48" stop-color="#24333d"/><stop offset="1" stop-color="#0a141b"/>
                    </linearGradient>
                    <filter id="lift" x="-.35" y="-.35" width="1.7" height="1.8">
                        <feDropShadow dx="0" dy="12" stdDeviation="9" flood-color="#092b38" flood-opacity=".28"/>
                    </filter>
                    <filter id="floor-shadow"><feGaussianBlur stdDeviation="7"/></filter>
                </defs>
                <ellipse cx="227" cy="369" rx="126" ry="17" fill="#005a5b" opacity=".34" filter="url(#floor-shadow)"/>
                <circle cx="220" cy="215" r="133" fill="#e4f6fb" opacity=".75"/>
                <path d="M56 274C94 365 315 340 385 214" stroke="#008288" stroke-width="5" fill="none"/>
                <g fill="url(#snow)">
                    <path d="M57 59h7v30h-7zM46 71h30v7H46zM363 119h6v24h-6zM354 128h24v6h-24z"/>
                    <circle cx="95" cy="213" r="5"/><circle cx="312" cy="56" r="6"/><circle cx="378" cy="263" r="6"/>
                </g>
                <g filter="url(#lift)" transform="translate(39 126) rotate(-14)">
                    <rect width="73" height="88" rx="11" fill="url(#snow)"/>
                    <circle cx="23" cy="23" r="8" fill="#0b686f"/>
                    <path d="M14 40q9-17 18 0M15 53h43m-43 10h43m-43 10h28" fill="#0b686f" stroke="#0b686f" stroke-width="4" stroke-linecap="round"/>
                </g>
                <g filter="url(#lift)" transform="translate(330 171) rotate(14)">
                    <rect width="68" height="83" rx="11" fill="url(#snow)"/>
                    <path d="M15 22h37M15 34h37M15 46h25M15 58h19" stroke="#0b686f" stroke-width="4" stroke-linecap="round"/>
                    <path d="m31 68 25-36 7 5-25 36-10 6z" fill="#ffb700"/>
                </g>
                <g class="santa" filter="url(#lift)">
                    <path d="M199 301l-20 40m69-39 29 31" stroke="#a42128" stroke-width="26" stroke-linecap="round"/>
                    <path d="m180 336-27 18m119-26 29 13" stroke="url(#ink)" stroke-width="22" stroke-linecap="round"/>
                    <path d="M185 222q-36 4-52-34m124 30q29-5 39-44" stroke="url(#suit)" stroke-width="26" fill="none" stroke-linecap="round"/>
                    <circle cx="131" cy="181" r="16" fill="url(#snow)"/><circle cx="298" cy="168" r="16" fill="url(#snow)"/>
                    <rect x="170" y="202" width="101" height="112" rx="43" fill="url(#suit)"/>
                    <path d="M174 278h93" stroke="#18252b" stroke-width="17"/>
                    <rect x="210" y="268" width="25" height="21" rx="4" fill="url(#gold)"/>
                    <rect x="216" y="274" width="13" height="9" rx="2" fill="#18252b"/>
                    <circle cx="221" cy="169" r="47" fill="url(#skin)"/>
                    <path d="M176 176q45 23 90 0c4 62-89 78-90 0z" fill="url(#snow)"/>
                    <path d="M206 191q15 15 30 0" stroke="#96332c" stroke-width="4" fill="none" stroke-linecap="round"/>
                    <circle cx="206" cy="163" r="4" fill="#172326"/><circle cx="236" cy="163" r="4" fill="#172326"/>
                    <ellipse cx="221" cy="177" rx="9" ry="6" fill="#f59980"/>
                    <path d="M175 144q4-62 54-65 34-2 53 35l-30-7 12 39z" fill="url(#suit)"/>
                    <rect x="168" y="135" width="103" height="19" rx="9" fill="url(#snow)"/>
                    <circle cx="284" cy="115" r="13" fill="url(#snow)"/>
                </g>
                <g filter="url(#lift)" transform="translate(313 303) rotate(9)">
                    <path d="M36 14Q2 9 12-4q9-10 24 18Q55-10 63-3q12 13-27 17" stroke="url(#gold)" stroke-width="7" fill="none"/>
                    <rect y="17" width="73" height="56" rx="9" fill="url(#ink)"/>
                    <rect x="-4" y="14" width="81" height="16" rx="6" fill="url(#ink)"/>
                    <path d="M30 14h13v59H30z" fill="url(#gold)"/>
                </g>
            </svg>
            <figcaption>Joyeuses fêtes <span aria-hidden="true">✦</span></figcaption>
        </figure>
    </section>

    <section class="order-section" id="commande" hidden>
        <div class="shell order-layout">
            <div class="order-intro">
                <p class="eyebrow">L’offre à prix libre</p>
                <h2>De quoi avez-vous besoin ?</h2>
                <p>Choisissez un ou deux documents et indiquez le montant total que vous souhaitez payer.</p>
                <p>Vous avez déjà un CV, des notes ou une annonce ? Après la commande, envoyez-les sur WhatsApp pour que nous puissions préparer vos documents.</p>
            </div>
            <form id="order" method="post" action="../save-order.php" enctype="multipart/form-data" novalidate>
                <p class="step-count" id="step-count"></p>
                <progress id="step-progress" max="3" value="1" aria-label="Progression de la commande"></progress>
                <fieldset data-step>
                    <legend><span>01</span> Choisissez vos documents</legend>
                    <p class="hint" id="choice-help">Sélectionnez jusqu’à deux produits.</p>
                    <div class="choices" aria-describedby="choice-help">
                        <?php foreach (HOLIDAY_PRODUCTS as $id => $label): ?>
                        <label class="choice"><input type="checkbox" value="<?= $id ?>"><span><strong><?= $label ?></strong><small><?= match ($id) {
                            'cv-pdf' => 'Prêt à envoyer',
                            'cv-word' => 'Modifiable et prêt à envoyer',
                            'lettre' => 'Adaptée au poste que vous visez',
                        } ?></small></span></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <fieldset data-step hidden>
                    <legend><span>02</span> Fixez votre prix</legend>
                    <label for="amount">Montant total proposé</label>
                    <div class="amount"><input id="amount" name="amount" type="number" inputmode="numeric" min="1" max="10000000" step="1" required><strong>FCFA</strong></div>
                </fieldset>
                <fieldset data-step hidden>
                    <legend><span>03</span> Choisissez comment commander</legend>
                    <p class="checkout-summary" id="checkout-summary"></p>
                    <div class="payment-options">
                        <button class="button primary" id="mobile-money" type="button" aria-expanded="false" aria-controls="payment-form">Payer par Mobile Money</button>
                        <button class="button secondary" id="whatsapp" type="button">Payer via WhatsApp ↗</button>
                    </div>
                    <div id="payment-form" hidden>
                    <p class="hint">Payez le montant choisi, puis envoyez votre référence et une capture du paiement.</p>
                    <div class="fields">
                        <label>Nom complet<input name="name" autocomplete="name" maxlength="100" required></label>
                        <label>Adresse e-mail<input name="email" type="email" autocomplete="email" maxlength="150" required></label>
                        <label>Votre numéro WhatsApp<input name="whatsapp" type="tel" autocomplete="tel" pattern="\+?[0-9][0-9 .\(\)\-]{7,22}" required></label>
                        <label>Mode de paiement<select name="paymentMethod"><option value="MTN">MTN Mobile Money</option><option value="Orange">Orange Money</option></select></label>
                    </div>
                    <div class="payment">
                        <p id="payment-details"></p>
                        <a id="dial" hidden>Ouvrir le code de paiement</a>
                    </div>
                    <div class="fields">
                        <label>Référence de transaction<input name="transactionId" maxlength="100" required></label>
                        <label>Capture de paiement<input name="proofFile" type="file" accept=".jpg,.jpeg,.png" required><small>JPG ou PNG, 5 Mo maximum.</small></label>
                    </div>
                    <p class="hint payment-note">Votre commande sera traitée après vérification du paiement.</p>
                    </div>
                </fieldset>
                <p id="message" role="status" aria-live="polite" hidden></p>
                <div class="step-actions">
                    <button class="button secondary" id="step-back" type="button">← Retour</button>
                    <button class="button primary" id="step-next" type="submit">Continuer →</button>
                </div>
            </form>
            <section id="confirmation" tabindex="-1" hidden>
                <h2>Commande reçue !</h2>
                <p id="reference"></p>
                <p>Nous devons encore vérifier votre paiement. Envoyez-nous les informations dont vous disposez sur WhatsApp avec votre référence de commande.</p>
                <a class="button secondary" id="send-materials" href="https://wa.me/237654250688">Envoyer mes documents sur WhatsApp ↗</a>
            </section>
        </div>
    </section>
</main>
<footer class="shell footer"><strong>HireMe</strong><a href="../politique-confidentialite.html">Confidentialité</a><a href="https://wa.me/237654250688">Contact</a></footer>
<a class="quick-whatsapp" id="quick-whatsapp" href="https://wa.me/237654250688?text=Bonjour%20HireMe%20!%20J%27ai%20une%20question%20sur%20l%27offre%20de%20No%C3%ABl." target="_blank" rel="noopener noreferrer" aria-label="Assistance rapide sur WhatsApp" title="Assistance rapide sur WhatsApp">
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.06 2.87 1.21 3.07.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35zM12.05 0C5.5 0 .17 5.33.17 11.89c0 2.1.55 4.15 1.59 5.95L.07 24l6.31-1.65a11.9 11.9 0 005.67 1.44c6.55 0 11.88-5.33 11.88-11.89A11.89 11.89 0 0012.05 0zm0 21.78h-.01a9.88 9.88 0 01-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.87 9.87 0 01-1.51-5.26C2.16 6.44 6.6 2 12.06 2a9.89 9.89 0 019.88 9.9c0 5.45-4.43 9.88-9.89 9.88z"/></svg>
</a>
</body>
</html>
