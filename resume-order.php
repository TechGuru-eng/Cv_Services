<?php
session_start();
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex');
require_once __DIR__.'/admin/config/db.php';
$token=$_GET['token']??'';
if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/',$token)){http_response_code(404);exit('Lien de reprise invalide.');}
try {
 $query=$pdo->prepare("SELECT p.* FROM order_resume_links r JOIN prospects p ON p.id=r.prospect_id WHERE r.token_hash=? AND r.expires_at>NOW() AND p.status IN ('pending','lead_audit')");$query->execute([hash('sha256',$token)]);$p=$query->fetch();
 if(!$p){http_response_code(410);exit('Ce lien a expiré ou votre demande a déjà été traitée.');}
 require_once __DIR__.'/admin/includes/prospect_helper.php';
 $orders=$pdo->query("SELECT email,whatsapp FROM orders WHERE payment_status='verified'")->fetchAll();
 foreach($orders as $o)if(prospectMatches($p,$o)){header('Location: track-cv.php');exit;}
 $query=$pdo->prepare("SELECT order_ref FROM orders WHERE payment_status IN ('pending','pending_draft') AND ((email<>'' AND email=?) OR (whatsapp<>'' AND whatsapp=?)) ORDER BY id DESC LIMIT 1");$query->execute([$p['email'],$p['whatsapp']]);$reference=$query->fetchColumn();
 if($reference){header('Location: track-cv.php?ref='.rawurlencode($reference));exit;}
 $_SESSION['order_resume']=['name'=>$p['name'],'phone'=>$p['whatsapp'],'email'=>$p['email']??''];
 header('Location: index.html?resume=1#order');exit;
}catch(Throwable $e){error_log('Order resume: '.$e->getMessage());http_response_code(503);exit('Reprise indisponible. Réessayez plus tard.');}
