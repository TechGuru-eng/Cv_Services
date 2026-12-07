<?php
session_start();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
function followupError(int $status,string $message): void {http_response_code($status);exit(json_encode(['success'=>false,'message'=>$message]));}
if(empty($_SESSION['admin']))followupError(403,'Accès administrateur requis.');
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')followupError(405,'Méthode non autorisée.');
if(empty($_SESSION['sms_csrf'])||!hash_equals($_SESSION['sms_csrf'],(string)($_POST['csrf']??'')))followupError(403,'Formulaire expiré. Rechargez la page.');
if(time()-(int)($_SESSION['ai_followup_last']??0)<8)followupError(429,'Patientez quelques secondes avant de réessayer.');
$_SESSION['ai_followup_last']=time();
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../../includes/ai-runtime.php';
require_once __DIR__.'/../../includes/order-resume.php';
require_once __DIR__.'/../includes/prospect_helper.php';
$level=filter_var($_POST['followup_level']??0,FILTER_VALIDATE_INT);
if($level===false||$level<0||$level>9)followupError(422,'Choisissez un niveau de 0 à 9.');
$type=$_POST['recipient_type']??'';
if(!in_array($type,['prospect','order'],true))followupError(422,'Destinataire invalide.');
$id=(int)($_POST[$type==='prospect'?'prospect_id':'order_id']??0);
$query=$pdo->prepare($type==='prospect'?"SELECT * FROM prospects WHERE id=? AND status IN ('pending','lead_audit')":"SELECT * FROM orders WHERE id=? AND payment_status IN ('pending','pending_draft')");$query->execute([$id]);$recipient=$query->fetch();
if(!$recipient)followupError(422,'Ce destinataire n’est plus éligible.');
$paid=$pdo->query("SELECT email,whatsapp FROM orders WHERE payment_status='verified'")->fetchAll();
foreach($paid as $customer)if(prospectMatches($recipient,$customer))followupError(422,'Ce client a déjà effectué un achat approuvé.');
$key=moncv_ai_setting('GEMINI_API_KEY')?:moncv_ai_setting('GOOGLE_API_KEY');
if(!$key)followupError(503,'Configurez GEMINI_API_KEY sur le serveur.');
if(!function_exists('curl_init'))followupError(503,'Activez PHP cURL sur le serveur.');
$model=moncv_ai_setting('GEMINI_FOLLOWUP_MODEL')?:'gemini-2.5-flash';
if(!preg_match('/^gemini-[a-zA-Z0-9.-]+$/',$model))followupError(503,'Modèle Gemini invalide.');
$situation=$type==='order'?'paiement en attente':(($recipient['status']??'')==='lead_audit'?'audit CV réalisé, aucun achat approuvé':'demande de CV non finalisée');
// No CV, name, email, phone, token or private conversation is sent to Google.
$prompt="Rédige uniquement le corps d’un SMS commercial en français pour HireMe, service de rédaction de CV. Situation: $situation. Niveau de relance: $level sur 9, 0=accueil, 9=dernier rappel poli. Maximum 250 caractères. Ton humain, respectueux et utile. Propose de reprendre la demande ou de répondre pour obtenir de l’aide. Pas de salutation, nom, lien, signature ou instruction STOP: ils seront ajoutés localement. N’invente ni réduction, délai, résultat d’audit précis, témoignage, garantie d’emploi, urgence ou prix. Aucun emoji ni markdown.";
$handle=curl_init('https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent');
curl_setopt_array($handle,[CURLOPT_POST=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json','x-goog-api-key: '.$key],CURLOPT_POSTFIELDS=>json_encode(['contents'=>[['parts'=>[['text'=>$prompt]]]],'generationConfig'=>['temperature'=>0.4,'maxOutputTokens'=>800]]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>40]);
$response=curl_exec($handle);$status=(int)curl_getinfo($handle,CURLINFO_HTTP_CODE);curl_close($handle);
if($response===false||$status!==200){error_log('AI followup provider HTTP '.$status);followupError(502,'Gemini est indisponible. Réessayez ou utilisez la relance standard.');}
$data=json_decode($response,true);$body='';
foreach($data['candidates'][0]['content']['parts']??[] as $part)if(empty($part['thought']))$body.=$part['text']??'';
$body=trim($body);
if($body===''||mb_strlen($body)>600)followupError(502,'Réponse Gemini inutilisable. Réessayez.');
$first=explode(' ',trim($recipient['name']))[0];
$link=$type==='prospect'?createOrderResumeLink($pdo,$id):'https://moncvpro.hiremeguide.com/track-cv.php?ref='.rawurlencode($recipient['order_ref']??'');
$message='Bonjour'.($first!==''?' '.$first:'').', '.$body.' '.$link.' — HireMe. Pour ne plus recevoir de relances, repondez STOP.';
echo json_encode(['success'=>true,'draft'=>$message]);
