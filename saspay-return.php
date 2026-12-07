<?php
require_once __DIR__ . '/includes/saspay-payment.php';
require_once __DIR__ . '/admin/config/db.php';
$token = (string)($_GET['token'] ?? '');
$payment = null;
if (preg_match('/^[a-f0-9]{48}$/', $token)) {
    $stmt = $pdo->prepare('SELECT p.*,o.name,o.email,o.package_name FROM saspay_payments p JOIN orders o ON o.id=p.order_id WHERE p.return_token=? LIMIT 1');
    $stmt->execute([hash('sha256', $token)]); $payment = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (!$payment) { http_response_code(404); exit('Lien de paiement invalide.'); }
$paid = $payment['status'] === 'SUCCESS';
$detailsUrl = saspay_details_url($payment);
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Statut du paiement — HireMe</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen bg-slate-50 grid place-items-center p-5"><main class="w-full max-w-lg bg-white rounded-3xl shadow-xl p-8 text-center"><div class="text-5xl mb-5"><?= $paid ? '✓' : '…' ?></div><h1 class="text-2xl font-black text-slate-900 mb-3"><?= $paid ? 'Paiement confirmé' : 'Confirmation en cours' ?></h1><p class="text-slate-600 mb-6"><?= $paid ? 'Merci, votre paiement est confirmé. Redirection vers vos informations…' : 'Votre paiement est revenu de SasPay. Nous vérifions sa confirmation sécurisée.' ?></p><p class="text-sm text-slate-400 mb-6">Commande <?= htmlspecialchars($payment['order_ref']) ?> · <?= htmlspecialchars($payment['package_name']) ?></p><button id="verify" class="w-full rounded-xl bg-sky-600 text-white font-bold py-3">Vérifier le paiement</button><p id="state" class="text-sm mt-4 text-slate-500"></p><a class="inline-block mt-5 text-sky-700 font-semibold" href="index.html">Retour à l’accueil</a></main><script>const button=document.getElementById('verify'),state=document.getElementById('state'),detailsUrl=<?= json_encode($detailsUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;button.addEventListener('click',async()=>{button.disabled=true;state.textContent='Vérification…';try{const r=await fetch('api/saspay-status.php?token=<?= rawurlencode($token) ?>',{cache:'no-store'}),d=await r.json();if(d.paid&&d.redirect_url){location.replace(d.redirect_url);return;}state.textContent='Paiement encore en attente. Réessayez dans quelques instants.';}catch(e){state.textContent='Vérification indisponible. Réessayez.';}finally{button.disabled=false;}});<?= $paid ? "button.remove();setTimeout(()=>location.replace(detailsUrl),900);" : "setTimeout(()=>button.click(),1500);" ?></script></body></html>
