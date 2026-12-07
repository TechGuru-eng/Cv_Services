<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/includes/csrf.php';
require_once __DIR__.'/../includes/magic-box.php';
header('Cache-Control: no-store');
$message='';
$checks=[
 'Connexion PDO existante'=>$pdo instanceof PDO,
 'Fichier SQL Magic Box'=>is_readable(__DIR__.'/sql/magic-box.sql'),
 'Catalogue des produits'=>is_readable(__DIR__.'/../includes/magic-box-products.json'),
 'Configuration privée'=>is_file(__DIR__.'/../includes/magic-box-private.php'),
 'Clé API chargée'=>(bool)getenv('CHARIOW_API_KEY'),
 'Extension HTTPS cURL'=>function_exists('curl_init'),
];
$stage='preflight';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!is_string($_POST['csrf_token']??null) || !hash_equals($_SESSION['csrf_token'],$_POST['csrf_token'])) {http_response_code(403);exit('Requête invalide.');}
    try {
        $stage='fichiers';
        if (!$checks['Fichier SQL Magic Box'] || !$checks['Catalogue des produits']) throw new RuntimeException('Missing setup files');
        $stage='schema';
        foreach(explode(';',file_get_contents(__DIR__.'/sql/magic-box.sql')) as $sql) if(trim($sql)!=='')$pdo->exec($sql);
        $columns=$pdo->query('SHOW COLUMNS FROM magic_box_orders')->fetchAll(PDO::FETCH_COLUMN);
        if(!in_array('provider_state',$columns,true))$pdo->exec('ALTER TABLE magic_box_orders ADD COLUMN provider_state VARCHAR(30) NULL AFTER payment_status');
        $stage='edition';
        $month=(new DateTimeImmutable('now',new DateTimeZone('Africa/Douala')))->format('Y-m');
        $pdo->prepare("INSERT IGNORE INTO magic_box_editions(month_key,name,product_id,whatsapp,rights_confirmed) VALUES (?,?,'prd_6ca6tdfh','+237654250688',1)")->execute([$month,'Magic Box — '.$month]);
        $stage='catalogue';
        $e=mb_edition($pdo);$q=$pdo->prepare('SELECT COUNT(*) FROM magic_box_products WHERE edition_id=?');$q->execute([$e['id']]);
        if(!(int)$q->fetchColumn())foreach(json_decode(file_get_contents(__DIR__.'/../includes/magic-box-products.json'),true) as $i=>$p)$pdo->prepare('INSERT INTO magic_box_products(edition_id,name,price,image,sort_order) VALUES (?,?,?,?,?)')->execute([$e['id'],$p['name'],$p['price'],$p['image'],$i]);
        $stage='chariow';
        $provider=mb_api('products/'.$e['product_id']);
        if(mb_provider_ready($provider,(int)$e['price'],(int)$e['capacity'])) {
            $pdo->prepare("UPDATE magic_box_editions SET status='open' WHERE id=? AND status='draft' AND rights_confirmed=1")->execute([$e['id']]);
            $message='Installation vérifiée. Édition configurée pour 5 000 XAF et 10 coffrets.';
        } else $message='Tables installées. Les ventes restent fermées : vérifiez le prix Chariow (5 000 XAF requis) et le stock.';
        if (function_exists('log_activity')) log_activity('magic_box_install','Schéma additionnel et édition '.$month);
    } catch(Throwable $e){
        http_response_code(503);
        $messages=[
          'fichiers'=>'Fichier manquant : téléversez admin/sql/magic-box.sql et includes/magic-box-products.json.',
          'schema'=>'La création des tables a échoué. Vérifiez les droits CREATE/ALTER de la base existante.',
          'edition'=>'Les tables sont présentes, mais la préparation de l’édition a échoué.',
          'catalogue'=>'La préparation du catalogue a échoué. Vérifiez le fichier JSON et la table magic_box_products.',
          'chariow'=>!getenv('CHARIOW_API_KEY')?'Tables préparées. La clé API Chariow n’est pas chargée : vérifiez includes/magic-box-private.php.':'Tables préparées. La vérification HTTPS Chariow a échoué : vérifiez la clé, ses permissions et les connexions sortantes du serveur.',
        ];
        $message=($messages[$stage]??'Vérification non terminée.').' Étape : '.$stage.'.';
        $code=(string)$e->getCode();
        if ($stage==='schema' && preg_match('/^[A-Z0-9]{5}$/D',$code)) $message.=' SQLSTATE : '.$code.'.';
        if ($stage==='chariow' && in_array((int)$code,[401,403,404,422,429],true)) $message.=' Code HTTP Chariow : '.(int)$code.'.';
        error_log('Magic Box installation: stage='.$stage.' exception='.get_class($e).' code='.preg_replace('/[^A-Za-z0-9_-]/','',$code));
    }
}
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Installation Magic Box — HireMe</title><link rel="stylesheet" href="/assets/css/magic-box.css"><?php $faviconBase='/'; require __DIR__.'/../includes/site-favicons.php'; ?></head><body><main class="admin-wrap"><h1 style="font-size:36px">Installer Magic Box</h1><p>Cette opération ajoute uniquement les tables Magic Box dans la base HireMe existante et prépare l’édition mensuelle. Aucun client ou paiement de test local n’est importé.</p><ul><?php foreach($checks as $label=>$ok):?><li><?=mb_escape($label)?> : <?=$ok?'OK':'MANQUANT'?></li><?php endforeach;?></ul><p role="status"><?=mb_escape($message)?></p><form method="post"><?php csrf_field();?><button class="primary">Installer et vérifier l’édition</button></form><p><a href="/admin/magic-box">Ouvrir le tableau de bord</a> · <a href="/magic-box/">Voir la page publique</a></p></main></body></html>
