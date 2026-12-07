<?php
function mb_admin_whatsapp_url(array $order,string $intent,array $products=[]): string {
    if (!preg_match('/^\+[1-9][0-9]{7,14}$/D',$order['phone']??'')) throw new InvalidArgumentException('Numéro WhatsApp invalide.');
    $first=explode(' ',trim($order['name']??''))[0] ?: 'à vous';
    if ($intent==='followup') {
        if (($order['payment_status']??'')==='paid') throw new InvalidArgumentException('Paiement déjà confirmé : aucune relance de paiement.');
        if (in_array($order['payment_status']??'', ['review','initiating'],true)) throw new InvalidArgumentException('Cette commande doit être rapprochée avant une relance.');
        $text='Bonjour '.$first.', ici HireMe. Vous avez commencé une commande HireMe Magic Box (référence '.$order['reference'].'). Avez-vous besoin d’aide pour la finaliser ? Si vous avez déjà payé, indiquez-nous votre référence afin que nous vérifiions votre achat. Aucun nouveau paiement n’est nécessaire avant cette vérification.';
    } elseif ($intent==='products') {
        if (empty($order['marketing_consent'])) throw new InvalidArgumentException('Ce contact n’a pas accepté les offres marketing.');
        $text='Bonjour '.$first.', découvrez les ressources de la HireMe Magic Box :';
        foreach($products as $i=>$product) $text.="\n".($i+1).'. '.($product['name']??'');
        $text.="\n\nDétails et disponibilité : https://moncvpro.hiremeguide.com/magic-box/\nDites-nous si vous ne souhaitez plus recevoir nos offres.";
    } else throw new InvalidArgumentException('Action WhatsApp invalide.');
    return 'https://wa.me/'.substr($order['phone'],1).'?text='.rawurlencode($text);
}
