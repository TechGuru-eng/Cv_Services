const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs');
const {execFileSync}=require('node:child_process'),{JSDOM}=require('jsdom');
const html=execFileSync('php',['magic-box/index.php'],{encoding:'utf8'});
function setup(reduced=false){
 const dom=new JSDOM(html,{url:'https://hireme.test/magic-box/',runScripts:'outside-only'}),w=dom.window;
 let time=0,hidden=false,id=0;const timers=new Map(),observers=[];
 w.Date.now=()=>time;w.setTimeout=fn=>{timers.set(++id,fn);return id;};w.clearTimeout=id=>timers.delete(id);
 Object.defineProperty(w.document,'hidden',{get:()=>hidden,configurable:true});
 const motion={matches:reduced,addEventListener(){}};w.matchMedia=()=>motion;
 w.IntersectionObserver=class{constructor(callback){this.callback=callback;observers.push(this);}observe(){}disconnect(){}};
 w.eval(fs.readFileSync('assets/js/magic-box-chat.js','utf8'));
 const visible=value=>observers[0].callback([{isIntersecting:value}]);
 const advance=ms=>{for(let n=0;n<ms;n+=80){time+=Math.min(80,ms-n);const tasks=[...timers.values()];timers.clear();tasks.forEach(fn=>fn());}};
 return {dom,w,visible,advance,timers,hide:value=>{hidden=value;w.document.dispatchEvent(new w.Event('visibilitychange'));},shown:()=>[...w.document.querySelectorAll('[data-chat-step]')].filter(n=>!n.hidden).length};
}
test('Chat starts in view, shows fictitious offers, and loops',()=>{
 const s=setup();assert.equal(s.timers.size,0);s.visible(true);s.advance(3200);assert.equal(s.shown(),1);s.advance(3600);assert.equal(s.shown(),3);assert.ok(s.w.document.querySelector('.demo-log').textContent.includes('Offre fictive'));s.advance(9600);assert.equal(s.shown(),6);s.advance(6000);assert.equal(s.shown(),0);s.dom.window.close();
});
test('Chat pause, replay, offscreen and hidden-tab states stop the timer',()=>{
 const s=setup();s.visible(true);s.advance(3200);s.w.document.querySelector('[data-chat-pause]').click();assert.equal(s.timers.size,0);s.advance(7000);assert.equal(s.shown(),1);assert.equal(s.w.document.querySelector('[data-chat-pause]').getAttribute('aria-pressed'),'true');s.w.document.querySelector('[data-chat-replay]').click();assert.equal(s.shown(),0);s.visible(false);assert.equal(s.timers.size,0);s.visible(true);s.hide(true);assert.equal(s.timers.size,0);s.hide(false);assert.equal(s.timers.size,1);s.dom.window.close();
});
test('Reduced motion leaves a complete static HTML conversation',()=>{
 const s=setup(true);s.visible(true);s.advance(30000);assert.equal(s.shown(),6);assert.equal(s.timers.size,0);assert.equal(s.w.document.querySelector('.demo-controls').hidden,true);assert.equal(s.w.document.querySelector('[data-chat-typing]').hidden,true);s.dom.window.close();
});
