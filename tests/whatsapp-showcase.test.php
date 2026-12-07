<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../admin/includes/whatsapp-showcase.php';
$leads=[
 ['name'=>'Alice','email'=>'alice@example.invalid','whatsapp'=>'611111111','status'=>'lead_audit'],
 ['name'=>'Duplicate','email'=>'duplicate@example.invalid','whatsapp'=>'+237 611111111','status'=>'pending'],
 ['name'=>'Paid','email'=>'paid@example.invalid','whatsapp'=>'622222222','status'=>'pending'],
 ['name'=>'LinkedIn paid','email'=>'linked@example.invalid','whatsapp'=>'655555555','status'=>'pending'],
 ['name'=>'No phone','email'=>'none@example.invalid','whatsapp'=>'','status'=>'pending']
];
$orders=[
 ['name'=>'Cart','email'=>'cart@example.invalid','whatsapp'=>'644444444','status'=>'pending'],
 ['name'=>'Ignored','email'=>'ignored@example.invalid','whatsapp'=>'633333333','status'=>'pending']
];
$paid=[['email'=>'paid@example.invalid','whatsapp'=>'+237 622222222'],['email'=>'linked@example.invalid','whatsapp'=>'+237 655555555']];
$ignored=[['email'=>'ignored@example.invalid','whatsapp'=>'+237 633333333']];
$rows=whatsappShowcaseFilter($leads,$orders,$paid,$ignored);
if(count($rows)!==2 || array_column($rows,'phone')!==['237611111111','237644444444'])throw new RuntimeException('Audience filtering failed');
$message=whatsappShowcaseMessage($rows[0],'https://example.invalid/cv');
if(!str_contains($message,'Alice')||!str_contains($message,'audit')||!str_contains($message,'https://example.invalid/cv'))throw new RuntimeException('Message failed');
echo "PASS: paid/ignored contacts excluded, audit and cart included, no-phone contacts excluded, duplicate phones removed, personalised message.\n";
