<?php
require_once __DIR__ . '/prospect_helper.php';
function whatsappShowcaseAudience(PDO $pdo): array {
    $paid = $pdo->query("SELECT email,whatsapp FROM orders WHERE payment_status='verified'")->fetchAll();
    $exists=$pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='linkedin_orders'")->fetchColumn();
    if ($exists) $paid=array_merge($paid,$pdo->query("SELECT email,phone AS whatsapp FROM linkedin_orders WHERE payment_status='CONFIRMED'")->fetchAll());
    $ignored=$pdo->query("SELECT email,whatsapp FROM prospects WHERE status='abandoned'")->fetchAll();
    $leads=$pdo->query("SELECT name,email,whatsapp,status FROM prospects WHERE status IN ('pending','lead_audit') ORDER BY updated_at DESC")->fetchAll();
    $orders=$pdo->query("SELECT name,email,whatsapp,'pending' AS status FROM orders WHERE payment_status IN ('pending','failed') ORDER BY created_at DESC")->fetchAll();
    return whatsappShowcaseFilter($leads,$orders,$paid,$ignored);
}
function whatsappShowcaseFilter(array $leads,array $orders,array $paid,array $ignored): array {
    $result=[];
    foreach(array_merge($leads,$orders) as $lead) {
        $phone=prospectPhone($lead['whatsapp']);
        if(!preg_match('/^[1-9][0-9]{7,14}$/',$phone)) continue;
        $exclude=false;
        foreach(array_merge($paid,$ignored) as $record) if(prospectMatches($lead,$record)) { $exclude=true;break; }
        if($exclude || isset($result[$phone])) continue;
        $lead['phone']=$phone; $result[$phone]=$lead;
    }
    return array_values($result);
}
function whatsappShowcaseMessage(array $lead,string $url): string {
    $name=trim(explode(' ',trim($lead['name'] ?? ''))[0]);
    $intro=$lead['status']==='lead_audit' ? 'Suite à votre audit de CV' : 'Suite à votre demande de CV';
    return 'Bonjour'.($name!==''?' '.$name:'')." 👋\n\n".$intro.", voici un exemple anonymisé de notre travail récent :\n".$url."\n\nSouhaitez-vous que nous vous aidions à préparer un CV professionnel qui valorise votre parcours ? Répondez ici et nous vous accompagnons.\n\nL’équipe HireMe\nSi vous ne souhaitez plus recevoir nos messages, dites-le-nous.";
}
