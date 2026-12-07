(() => {
  const demo=document.querySelector('[data-chat-demo]');if(!demo)return;
  const log=demo.querySelector('.demo-log'),steps=[...demo.querySelectorAll('[data-chat-step]')];
  const typing=demo.querySelector('[data-chat-typing]'),draft=demo.querySelector('[data-chat-draft]'),status=demo.querySelector('[data-chat-status]');
  const controls=demo.querySelector('.demo-controls'),pause=demo.querySelector('[data-chat-pause]'),replay=demo.querySelector('[data-chat-replay]');
  const motion=matchMedia('(prefers-reduced-motion: reduce)');
  const at=steps.map(s=>+s.dataset.at||0),duration=at[at.length-1]+7000,TYPE=55,WAIT=1100;
  let elapsed=0,last=0,timer=null,visible=!('IntersectionObserver' in window),paused=false,previous=-1;
  function render(){
    const still=motion.matches;controls.hidden=still;
    demo.classList.toggle('chat-animated',!still);demo.classList.toggle('chat-paused',paused||!visible||document.hidden);
    pause.textContent=paused?'Reprendre':'Mettre en pause';pause.setAttribute('aria-pressed',String(paused));
    let shown=0,text='Message',botTyping=false;
    steps.forEach((s,i)=>{s.hidden=!still&&elapsed<at[i];if(!s.hidden)shown++;
      if(still)return;
      const q=s.dataset.type;
      if(q){const start=at[i]-q.length*TYPE-300;if(elapsed>=start&&elapsed<at[i])text=q.slice(0,Math.max(1,Math.floor((elapsed-start)/TYPE)));}
      else if(s.classList.contains('bot')&&!s.classList.contains('job')&&elapsed>=at[i]-WAIT&&elapsed<at[i])botTyping=true;
    });
    typing.hidden=still||!botTyping;if(status)status.textContent=botTyping?'écrit…':'bot';
    draft.textContent=text;
    const stage=shown*2+Number(botTyping);
    if(!still&&stage!==previous){log.scrollTo({top:shown?log.scrollHeight:0,behavior:'smooth'});previous=stage;}
  }
  function stop(){if(timer!==null){clearTimeout(timer);timer=null;}}
  function run(){return !paused&&visible&&!document.hidden&&!motion.matches;}
  function sync(){stop();render();if(run()){last=Date.now();timer=setTimeout(tick,80);}}
  function tick(){timer=null;const now=Date.now();elapsed+=now-last;last=now;if(elapsed>=duration){elapsed=0;previous=-1;log.scrollTop=0;}render();if(run())timer=setTimeout(tick,80);}
  pause.addEventListener('click',()=>{paused=!paused;sync();});
  replay.addEventListener('click',()=>{elapsed=0;previous=-1;paused=false;log.scrollTop=0;sync();});
  log.addEventListener('wheel',()=>{paused=true;sync();},{passive:true});
  log.addEventListener('touchstart',()=>{paused=true;sync();},{passive:true});
  document.addEventListener('visibilitychange',sync);
  motion.addEventListener?.('change',()=>{previous=-1;log.scrollTop=0;sync();});
  let observer;
  if('IntersectionObserver' in window){observer=new IntersectionObserver(e=>{visible=e[0].isIntersecting;sync();},{threshold:.15});observer.observe(demo);}
  window.addEventListener('pagehide',()=>{stop();observer?.disconnect();},{once:true});
  sync();
})();
