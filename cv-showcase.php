<?php
require_once __DIR__.'/admin/config/db.php';
$id=(int)($_GET['id']??0);
$query=$pdo->prepare("SELECT title,image_path FROM cv_designs WHERE id=? AND image_path LIKE 'uploads/designs/masked-%'");$query->execute([$id]);$design=$query->fetch();
if(!$design){http_response_code(404);exit('Exemple introuvable.');}
$image='https://moncvpro.hiremeguide.com/'.$design['image_path'];
header('Cache-Control: no-store');
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Un exemple de CV professionnel — HireMe</title><meta property="og:title" content="Découvrez un CV professionnel réalisé par HireMe"><meta property="og:description" content="Un exemple anonymisé de notre travail. Préparez votre prochain CV avec HireMe."><meta property="og:image" content="<?=htmlspecialchars($image,ENT_QUOTES)?>"><meta property="og:type" content="website"><meta name="twitter:card" content="summary_large_image"><style>body{font:16px system-ui;background:#eef4fc;color:#132947;margin:0}main{max-width:850px;margin:auto;padding:30px 18px;text-align:center}img{display:block;max-width:100%;max-height:1100px;margin:25px auto;box-shadow:0 12px 40px #1232}a{display:inline-block;padding:15px 25px;border-radius:30px;background:#1266df;color:white;text-decoration:none;font-weight:700}p{color:#5b7190}</style></head><body><main><h1>Votre parcours mérite un CV professionnel.</h1><p>Découvrez un exemple anonymisé réalisé par HireMe.</p><a href="index.html#pricing">Découvrir nos offres CV</a><img src="<?=htmlspecialchars($design['image_path'],ENT_QUOTES)?>" alt="Exemple anonymisé de CV professionnel HireMe"><a href="index.html#pricing">Préparer mon CV avec HireMe</a></main></body></html>
