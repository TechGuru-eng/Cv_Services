<?php
session_start();if(!isset($_SESSION['admin'])){header('Location: login.php');exit;}
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/csrf.php';
require_once __DIR__.'/includes/whatsapp-showcase.php';
importAbandonedProspects($pdo);
$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 try {
  if(($_POST['anonymized']??'')!=='yes') throw new RuntimeException('Confirmez que toutes les informations privées sont masquées.');
  $file=$_FILES['image']??null;
  if(!$file || $file['error']!==UPLOAD_ERR_OK || $file['size']>20*1024*1024 || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Choisissez une image de moins de 20 Mo.');
  if(!extension_loaded('gd')) throw new RuntimeException('Activez PHP GD pour importer le visuel.');
  $info=getimagesize($file['tmp_name']);
  if(!$info || !in_array($info['mime'],['image/png','image/jpeg','image/webp'],true) || $info[0]*$info[1]>12000000) throw new RuntimeException('Image JPG, PNG ou WebP, maximum 12 millions de pixels.');
  $im=imagecreatefromstring(file_get_contents($file['tmp_name']));if(!$im) throw new RuntimeException('Image invalide.');
  $dir=dirname(__DIR__).'/uploads/designs';if(!is_dir($dir))mkdir($dir,0755,true);
  $path='uploads/designs/masked-campaign-'.bin2hex(random_bytes(16)).'.png';
  try{if(!imagepng($im,dirname(__DIR__).'/'.$path))throw new RuntimeException('Enregistrement impossible.');}finally{imagedestroy($im);}
  $pdo->prepare('INSERT INTO cv_designs(title,image_path,created_at) VALUES(?,?,NOW())')->execute(['Exemple professionnel anonymisé',$path]);
  header('Location: whatsapp-showcase.php?design='.(int)$pdo->lastInsertId());exit;
 } catch(Throwable $e){$error=$e instanceof PDOException?'Importation impossible.':$e->getMessage();}
}
$designs=$pdo->query("SELECT id,title,image_path FROM cv_designs WHERE image_path LIKE 'uploads/designs/masked-%' ORDER BY created_at DESC,id DESC")->fetchAll();
$selected=(int)($_GET['design']??($designs[0]['id']??0));$design=null;foreach($designs as $item)if((int)$item['id']===$selected)$design=$item;
$search=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,150):'';
$audience=whatsappShowcaseAudience($pdo);$count=count($audience);
if($search!=='')$audience=array_values(array_filter($audience,static fn($p)=>mb_stripos($p['name'].' '.$p['email'].' '.$p['phone'],$search)!==false));
$share='https://moncvpro.hiremeguide.com/cv-showcase?id='.$selected;
include __DIR__.'/includes/header.php';
?>
<body class="bg-gray-100"><div class="flex h-screen overflow-hidden"><?php include __DIR__.'/includes/nav.php';?><main class="flex-1 overflow-y-auto p-6"><h1 class="text-3xl font-bold mb-3">Relance WhatsApp · Montrez votre travail</h1><p class="text-gray-600 mb-5">Audits et commandes non finalisées, sans achat approuvé. <?= $count ?> contacts avec un numéro utilisable. Les contacts ignorés sont exclus.</p>
<?php if($error):?><p class="bg-red-100 p-4 mb-4"><?=htmlspecialchars($error)?></p><?php endif;?>
<div class="bg-white p-5 rounded-xl mb-5"><h2 class="font-bold mb-3">1. Choisir un exemple anonymisé</h2><form method="get" class="flex flex-wrap gap-3"><select name="design" class="border p-2 rounded-lg"><?php foreach($designs as $item):?><option value="<?=$item['id']?>" <?=$selected===$item['id']?'selected':''?>><?=htmlspecialchars($item['title'])?></option><?php endforeach;?></select><input type="search" name="q" value="<?=htmlspecialchars($search,ENT_QUOTES)?>" placeholder="Nom, email ou téléphone" aria-label="Rechercher un prospect" class="border p-2 rounded-lg"><button class="bg-blue-600 text-white p-2 rounded-lg">Afficher</button></form>
<?php if($design):?><img src="../<?=htmlspecialchars($design['image_path'],ENT_QUOTES)?>" alt="Visuel sélectionné" style="max-height:260px;max-width:100%;margin-top:16px"><a href="<?=$share?>" target="_blank" rel="noopener" class="text-blue-600 underline">Vérifier la page partagée</a><?php else:?><p class="mt-3">Importez un visuel anonymisé ou masquez un modèle dans la galerie CV.</p><?php endif;?>
<details class="mt-4"><summary>Importer une image préparée dans Studio CV</summary><form method="post" enctype="multipart/form-data" class="mt-3 space-y-3"><?php csrf_field();?><input type="file" name="image" accept="image/png,image/jpeg,image/webp" required><label class="block"><input type="checkbox" name="anonymized" value="yes" required> Les noms, photos et coordonnées personnelles sont entièrement masqués.</label><button class="border p-2 rounded-lg">Importer le visuel public</button></form></details></div>
<div class="bg-white p-5 rounded-xl"><h2 class="font-bold mb-2">2. Ouvrir la relance d’un prospect</h2><p class="text-sm text-gray-500 mb-4">Le bouton ouvre WhatsApp avec le message et le lien du CV. Vérifiez le contenu, puis appuyez sur Envoyer dans WhatsApp. L’image n’est pas jointe automatiquement ; WhatsApp peut afficher son aperçu via le lien.</p>
<div class="overflow-x-auto"><table class="w-full text-left"><thead><tr><th class="p-3">Prospect</th><th class="p-3">Origine</th><th class="p-3">Action</th></tr></thead><tbody><?php foreach($audience as $p):?><tr class="border-t"><td class="p-3"><strong><?=htmlspecialchars($p['name']??'')?></strong><div class="text-sm text-gray-500"><?=htmlspecialchars($p['phone'])?> · <?=htmlspecialchars($p['email']??'')?></div></td><td class="p-3"><?=$p['status']==='lead_audit'?'Audit CV':'Commande non finalisée'?></td><td class="p-3"><?php if($design):?><a target="_blank" rel="noopener" class="inline-block bg-green-600 text-white px-4 py-2 rounded-lg" href="<?=htmlspecialchars('https://wa.me/'.$p['phone'].'?text='.rawurlencode(whatsappShowcaseMessage($p,$share)),ENT_QUOTES)?>">Relancer sur WhatsApp</a><?php else:?>Choisissez un visuel<?php endif;?></td></tr><?php endforeach;?><?php if(!$audience):?><tr><td colspan="3" class="p-5">Aucun prospect correspondant.</td></tr><?php endif;?></tbody></table></div></div></main></div></body></html>
