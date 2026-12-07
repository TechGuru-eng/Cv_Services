<?php
if(PHP_SAPI!=='cli')exit;
session_id(bin2hex(random_bytes(16)));session_start();$_SESSION['admin_logged_in']=true;$_SESSION['admin_email']='render@example.com';session_write_close();
$_SERVER['REQUEST_METHOD']='GET';$_SERVER['SCRIPT_NAME']='/admin/magic-box.php';$_SERVER['PHP_SELF']='/admin/magic-box.php';
ob_start();require __DIR__.'/../admin/magic-box.php';$html=ob_get_clean();
if(!str_contains($html,'Parcours de conversion') || !str_contains($html,'csrf_token') || !str_contains($html,'name="export" value="marketing"'))throw new RuntimeException('Admin page render failed');
session_destroy();echo "Magic Box authenticated dashboard and consent-only export rendered.\n";
