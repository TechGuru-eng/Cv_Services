<?php
require_once __DIR__.'/../includes/magic-box.php';
$checks=0;
function check_mb(bool $ok,string $message): void {global $checks;if(!$ok)throw new RuntimeException($message);$checks++;}
$input=['name'=>'  Jean   Dupont  ','email'=>' JEAN@EXAMPLE.COM ','phone'=>'6 54 25 06 88','country'=>'CM','consent'=>true,'marketing'=>false];
$valid=mb_validate($input);
check_mb($valid['name']==='Jean Dupont','Name normalized');check_mb($valid['email']==='jean@example.com','Email normalized');check_mb($valid['phone']==='+237654250688','Cameroon phone normalized');check_mb(!$valid['marketing'],'Optional consent remains false');
foreach([['email'=>'not-email'],['phone'=>'+237123'],['phone'=>'+33612345678'],['country'=>'XX'],['name'=>'Jean'],['name'=>['bad']],['consent'=>false]] as $change){try{mb_validate(array_replace($input,$change));check_mb(false,'Invalid data accepted');}catch(InvalidArgumentException $e){check_mb(true,'Invalid rejected');}}
$order=['sale_id'=>'sal_fixture','product_id'=>'prd_fixture','amount'=>5000,'email'=>'jean@example.com'];
$sale=['id'=>'sal_fixture','product'=>['id'=>'prd_fixture'],'amount'=>['value'=>5000,'currency'=>'XAF'],'customer'=>['email'=>'jean@example.com'],'status'=>'completed'];
check_mb(mb_sale_valid($sale,$order),'Exact sale accepted');
foreach([['id'=>'sal_other'],['product'=>['id'=>'prd_other']],['amount'=>['value'=>0,'currency'=>'XAF']],['amount'=>['value'=>5000,'currency'=>'EUR']],['customer'=>['email'=>'other@example.com']]] as $change)check_mb(!mb_sale_valid(array_replace($sale,$change),$order),'Mismatched evidence rejected');
// Session-local shadow tables: no production or existing customer data is changed.
$pdo=hiremeDatabaseConnect();
foreach(['magic_box_editions','magic_box_customers','magic_box_orders','magic_box_events','magic_box_history'] as $table){$ddl=$pdo->query('SHOW CREATE TABLE '.$table)->fetch(PDO::FETCH_NUM)[1];$ddl=preg_replace('/^\s*CONSTRAINT.*\R?/m','',$ddl);$ddl=preg_replace('/,\s*\)/',')',$ddl);$pdo->exec(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));}
$pdo->exec("INSERT INTO magic_box_editions(id,month_key,name) VALUES (1,'2099-01','Fixture')");
for($i=1;$i<=10;$i++){$pdo->prepare("INSERT INTO magic_box_customers(id,email,name,phone,country,consent_at) VALUES (?,?,'Fixture Person','+237654250688','CM',NOW())")->execute([$i,"fixture$i@example.com"]);$pdo->prepare("INSERT INTO magic_box_orders(id,reference,customer_id,edition_id,access_hash,idempotency_key,amount,product_id) VALUES (?,?,?,1,?,?,5000,'prd_fixture')")->execute([$i,'FIXTURE-'.$i,$i,hash('sha256','token'.$i),hash('sha256','key'.$i)]);}
check_mb((int)mb_stock($pdo,1)['used']===10,'All 10 reservations consume stock');
$pdo->exec("UPDATE magic_box_orders SET payment_status='paid' WHERE id=1");check_mb((int)mb_stock($pdo,1)['used']===10,'Paid transition consumes no extra stock');check_mb((int)mb_stock($pdo,1)['paid']===1,'Paid count exact');
$_SESSION['mb_access']=['reference'=>'FIXTURE-1','token'=>'wrong'];check_mb(mb_order($pdo)===null,'Wrong browser token cannot read order');
$_SESSION['mb_access']=['reference'=>'FIXTURE-1','token'=>'token1'];check_mb(mb_order($pdo)!==null,'Correct session can read order');
$_GET=['status'=>'success','paid'=>'true'];$_SESSION['mb_access']=['reference'=>'FIXTURE-2','token'=>'token2'];check_mb(mb_order($pdo)['payment_status']==='reserved','Forged success query does not confirm payment');
try{$pdo->exec("INSERT INTO magic_box_orders(reference,customer_id,edition_id,access_hash,idempotency_key,amount,product_id) VALUES ('DUPLICATE',1,1,'hash','new-key',5000,'prd_fixture')");check_mb(false,'Duplicate customer edition accepted');}catch(PDOException $e){check_mb($e->getCode()==='23000','Duplicate customer/edition rejected');}
$pdo->exec("UPDATE magic_box_orders SET premium_at=NOW(),premium_expires_at=DATE_ADD(NOW(),INTERVAL 30 DAY) WHERE id=1 AND premium_at IS NULL");
check_mb($pdo->exec("UPDATE magic_box_orders SET premium_at=NOW() WHERE id=1 AND premium_at IS NULL")===0,'Second activation cannot overwrite first');
$provider=['type'=>'bundle','status'=>'published','pricing'=>['type'=>'one_time','effective'=>['value'=>5000,'currency'=>'XAF']],'quantity'=>['total'=>10,'remaining'=>['value'=>10]],'settings'=>['auto_replenish_quantity'=>['is_enabled'=>false]]];
check_mb(mb_provider_ready($provider,5000,10),'Provider quantity object supported');
$provider['quantity']['total']=11;check_mb(!mb_provider_ready($provider,5000,10),'Provider stock above capacity rejected');
$provider['quantity']=null;check_mb(!mb_provider_ready($provider,5000,10),'Unlimited provider stock rejected');
$provider['quantity']=10;$provider['type']='service';check_mb(!mb_provider_ready($provider,5000,10),'Service provider rejected for API checkout');
check_mb(mb_sale_id_valid('SALEEFHKF3HUKG540IC'),'Actual provider SALE reference accepted');
check_mb(mb_sale_id_valid('sal_fixture'),'Documented provider reference accepted');
check_mb(!mb_sale_id_valid('../sales/other'),'Sale path injection rejected');
$r=mb_checkout_result(['step'=>'payment','purchase'=>['id'=>'SALEEXAMPLE','amount'=>['value'=>5000,'currency'=>'XAF']],'payment'=>['checkout_url'=>'https://payment.example/checkout']],5000);check_mb($r['sale_id']==='SALEEXAMPLE','Actual reference format parses payment response');
$r=mb_checkout_result(['step'=>'completed','purchase'=>['id'=>'SALEFREE','amount'=>['value'=>0,'currency'=>'XAF']],'payment'=>['checkout_url'=>null]],0);check_mb($r['url']===null,'Free completion accepts no checkout URL');
try{mb_checkout_result(['step'=>'completed','purchase'=>['id'=>'SALEFREE','amount'=>['value'=>0,'currency'=>'XAF']]],5000);check_mb(false,'Free response accepted at paid amount');}catch(RuntimeException $e){check_mb(true,'Zero amount cannot confirm full-price order');}
$_SERVER['REMOTE_ADDR']='127.0.0.1';$_SERVER['HTTP_HOST']='127.0.0.1:8787';check_mb(mb_return_url()===null,'Local checkout omits unsupported localhost return');
$_SERVER['HTTP_HOST']='attacker.example';check_mb(str_starts_with(mb_return_url(),'https://'),'Untrusted host cannot inject return URL');
check_mb(str_contains(mb_verification_message(['reference'=>'TEST','sale_id'=>'SALEFAILED','payment_status'=>'pending','provider_state'=>'failed']),'échoué'),'Failed sale gives an explicit result even if reservation stays pending');
check_mb(str_contains(mb_verification_message(['reference'=>'TEST','sale_id'=>'SALEPAID','payment_status'=>'paid']),'paiement confirmé'),'Paid sale gives an explicit result');
check_mb(str_contains(mb_verification_message(['reference'=>'TEST','sale_id'=>null]),'aucune référence'),'Missing provider evidence does not claim verification');
require_once __DIR__.'/../includes/magic-box-whatsapp.php';
$contact=['phone'=>'+237681506575','name'=>'Fixture Customer','reference'=>'TEST-ORDER','payment_status'=>'pending','marketing_consent'=>0];
$url=mb_admin_whatsapp_url($contact,'followup');check_mb(str_starts_with($url,'https://wa.me/237681506575?text='),'Followup uses the customer phone');check_mb(str_contains(rawurldecode($url),'TEST-ORDER'),'Followup includes order reference');
try{mb_admin_whatsapp_url(array_replace($contact,['payment_status'=>'paid']),'followup');check_mb(false,'Paid followup allowed');}catch(InvalidArgumentException $e){check_mb(true,'Paid customers protected from payment followups');}
try{mb_admin_whatsapp_url($contact,'products',[['name'=>'Resource']]);check_mb(false,'Marketing without consent allowed');}catch(InvalidArgumentException $e){check_mb(true,'Marketing requires opt-in');}
$url=mb_admin_whatsapp_url(array_replace($contact,['marketing_consent'=>1]),'products',[['name'=>'Resource One'],['name'=>'Resource Two']]);check_mb(str_contains(rawurldecode($url),'Resource Two'),'Consenting customers receive product list in draft message');
echo "Magic Box: $checks checks passed (validation, payment evidence, inventory, privacy, idempotency).\n";
