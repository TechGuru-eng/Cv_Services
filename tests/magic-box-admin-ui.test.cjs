const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs');
const {JSDOM}=require('jsdom');
for(const mode of ['failed','outage'])test('Admin verification displays '+mode+' beside the button',async()=>{
 const dom=new JSDOM('<table><tr id="mb-order-1"><td><span data-payment-status>pending</span><form><input name="order_id" value="1"><input name="csrf_token" value="fixture"><button name="action" value="verify">Vérifier avec Chariow</button></form></td></tr></table>',{url:'https://hireme.test/admin/magic-box',runScripts:'outside-only'});
 const w=dom.window;let calls=0;
 w.fetch=async(url,opts)=>{calls++;assert.equal(url,'/admin/magic-box-verify/');assert.equal(opts.body.get('order_id'),'1');return {ok:true,headers:{get:()=>mode==='failed'?'application/json':'text/html'},json:async()=>({message:'Chariow indique un paiement échoué.',status:'pending',provider_state:'failed'})};};
 w.eval(fs.readFileSync('assets/js/magic-box-admin.js','utf8'));const b=w.document.querySelector('button');b.click();assert.equal(b.disabled,true);await new Promise(r=>setImmediate(r));assert.equal(calls,1);assert.equal(b.disabled,false);const message=w.document.querySelector('[data-verification-result]').textContent;assert.ok(message.includes(mode==='failed'?'échoué':'serveur'));dom.window.close();
});

for(const permitted of [true,false])test('WhatsApp draft '+(permitted?'opens after validation':'closes if payment check denies reminder'),async()=>{
 const dom=new JSDOM('<form><input name="order_id" value="1"><input name="csrf_token" value="fixture"><button type="button" data-whatsapp-intent="followup">Relancer</button></form>',{url:'https://hireme.test/admin/magic-box',runScripts:'outside-only'});const w=dom.window;const popup={opener:{},location:{href:''},closed:false,close(){this.closed=true;}};w.open=()=>popup;
 w.fetch=async(url,opts)=>{assert.equal(opts.body.get('intent'),'followup');return {ok:permitted,headers:{get:()=> 'application/json'},json:async()=>permitted?{url:'https://wa.me/237681506575?text=Draft'}:{error:'Paiement déjà confirmé : aucune relance.'}};};
 w.eval(fs.readFileSync('assets/js/magic-box-admin.js','utf8'));w.document.querySelector('button').click();await new Promise(r=>setImmediate(r));assert.equal(w.document.querySelector('button').disabled,false);
 if(permitted){assert.ok(popup.location.href.startsWith('https://wa.me/'));assert.equal(popup.opener,null);}else{assert.equal(popup.closed,true);assert.equal(popup.location.href,'');}dom.window.close();
});
