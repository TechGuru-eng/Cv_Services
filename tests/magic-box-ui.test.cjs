const test=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {execFileSync}=require('node:child_process');
const {JSDOM}=require('jsdom');
const root=path.resolve(__dirname,'..');
function setup(){
 const html=execFileSync('php',['magic-box/index.php'],{cwd:root,encoding:'utf8'});
 const dom=new JSDOM(html,{url:'https://hireme.test/magic-box/',runScripts:'outside-only'});
 const w=dom.window, requests=[];
 w.IntersectionObserver=class{observe(){}disconnect(){}};
 w.matchMedia=()=>({matches:true});
 const dialog=w.document.querySelector('dialog');dialog.showModal=()=>dialog.setAttribute('open','');dialog.close=()=>dialog.removeAttribute('open');
 w.fetch=async(url,opts)=>{const body=JSON.parse(opts.body);requests.push(body);return {ok:body.action!=='checkout',json:async()=>body.action==='checkout'?{error:'Paiement indisponible pour ce test.'}:{ok:true}};};
 w.eval(fs.readFileSync(path.join(root,'assets/js/magic-box.js'),'utf8'));
 return {dom,w,requests,dialog};
}
test('Magic Box renders all official resources and keeps marketing opt-in unchecked',()=>{
 const {dom,w}=setup();assert.equal(w.document.querySelectorAll('.product-card').length,11);assert.equal(w.document.querySelector('[name=marketing]').checked,false);assert.equal(w.document.querySelectorAll('.product-card img[loading=lazy]').length,11);dom.window.close();
});
test('Magic Box purchase opens the information dialog and never skips lead capture',async()=>{
 const {dom,w,requests,dialog}=setup();const button=w.document.querySelector('[data-buy]');button.disabled=false;button.click();assert.ok(dialog.open);assert.ok(requests.some(r=>r.event==='form_opened'));assert.ok(!requests.some(r=>r.action==='checkout'));
 const form=w.document.querySelector('#lead-form');form.dispatchEvent(new w.Event('submit',{cancelable:true}));assert.ok(!requests.some(r=>r.action==='checkout'),'invalid data never reaches checkout');
 form.elements.name.value='Jean Dupont';form.elements.email.value='jean@example.com';form.elements.phone.value='+237654250688';form.elements.consent.checked=true;
 form.dispatchEvent(new w.Event('submit',{cancelable:true}));await new Promise(resolve=>setImmediate(resolve));
 const request=requests.find(r=>r.action==='checkout');assert.ok(request);assert.equal(request.marketing,false);assert.equal(request.consent,true);assert.equal(request.country,'CM');assert.ok(w.document.querySelector('#form-error').textContent.includes('indisponible'));assert.equal(form.querySelector('[type=submit]').disabled,false);dom.window.close();
});

test('Magic Box handles an HTML error page without exposing a JSON parser error',async()=>{
 const {dom,w}=setup();let destination='';
 w.fetch=async(url,opts)=>{destination=url;return {ok:false,status:404,headers:{get:()=> 'text/html'},json:async()=>{throw new SyntaxError('Unexpected token <');}};};
 const form=w.document.querySelector('#lead-form');
 form.elements.name.value='Jean Dupont';form.elements.email.value='jean@example.com';form.elements.phone.value='+237654250688';form.elements.consent.checked=true;
 form.dispatchEvent(new w.Event('submit',{cancelable:true}));await new Promise(resolve=>setImmediate(resolve));
 assert.equal(destination,'/magic-box/api/');
 const message=w.document.querySelector('#form-error').textContent;
 assert.ok(message.includes('HTTP 404'));assert.ok(!message.includes('Unexpected token'));assert.equal(form.querySelector('[type=submit]').disabled,false);dom.window.close();
});
