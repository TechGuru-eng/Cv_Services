<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../includes/magic-box-database.php';
$pdo=hiremeDatabaseConnect();
foreach (explode(';',file_get_contents(__DIR__.'/../admin/sql/magic-box.sql')) as $sql) {
    if (trim($sql)!=='') $pdo->exec($sql);
}
$columns=$pdo->query('SHOW COLUMNS FROM magic_box_orders')->fetchAll(PDO::FETCH_COLUMN);
if(!in_array('provider_state',$columns,true))$pdo->exec('ALTER TABLE magic_box_orders ADD COLUMN provider_state VARCHAR(30) NULL AFTER payment_status');
echo "Magic Box additive schema applied. Editions remain draft until configured.\n";
