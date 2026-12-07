<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../includes/magic-box.php';
$pdo=hiremeDatabaseConnect();$checked=0;$errors=0;
$month=(new DateTimeImmutable('now',new DateTimeZone('Africa/Douala')))->format('Y-m');
$pdo->prepare('INSERT IGNORE INTO magic_box_editions(month_key,name) VALUES (?,?)')->execute([$month,'Magic Box — '.$month]);
$orders=$pdo->query("SELECT o.*,c.email FROM magic_box_orders o JOIN magic_box_customers c ON c.id=o.customer_id WHERE sale_id IS NOT NULL AND payment_status IN ('pending','review') ORDER BY checked_at ASC LIMIT 50")->fetchAll();
foreach($orders as $order){try{mb_verify($pdo,$order);$checked++;}catch(Throwable $e){$errors++;}}
echo "Checked: $checked; unavailable: $errors\n";
exit($errors?1:0);
