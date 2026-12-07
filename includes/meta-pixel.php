<?php
// Meta Pixel "MAgic Box sales" (dataset 1424060829707402) — ad account 764606485440411
$mbPixelId = getenv('META_PIXEL_ID') ?: '1424060829707402';
// Second Pixel "Xinping Yung - Pixel" (ad account 558241848611794)
$mbPixelId2 = getenv('META_PIXEL_ID_2') ?: '2037366346879762';
?>
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init','<?=htmlspecialchars($mbPixelId,ENT_QUOTES)?>');
fbq('init','<?=htmlspecialchars($mbPixelId2,ENT_QUOTES)?>');
fbq('track','PageView');
</script>
<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=<?=htmlspecialchars($mbPixelId,ENT_QUOTES)?>&ev=PageView&noscript=1"><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=<?=htmlspecialchars($mbPixelId2,ENT_QUOTES)?>&ev=PageView&noscript=1"></noscript>
