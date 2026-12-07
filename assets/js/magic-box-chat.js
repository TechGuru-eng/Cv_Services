(() => {
  const demo=document.querySelector('[data-chat-demo]');if(!demo)return;
  const log=demo.querySelector('.demo-log'),messages=[...demo.querySelectorAll('[data-chat-step]')];
  const typing=demo.querySelector('[data-chat-typing]'),draft=demo.querySelector('[data-chat-draft]');
  const controls=demo.querySelector('.demo-controls'),pause=demo.querySelector('[data-chat-pause]'),replay=demo.querySelector('[data-chat-replay]');
  const motion=matchMedia('(prefers-reduced-motion: reduce)');
  const times=[3000,5200,6500,11000,13700,16000],duration=22000;
  const queries=['Bonjour ! Je cherche des offres en informatique à Douala.','Et pour un poste en comptabilité à Yaoundé ?'];
  let elapsed=0,last=0,timer=null,visible=!('IntersectionObserver' in window),paused=false,previous=-1;
  function render(){
    const staticView=motion.matches;
    controls.hidden=staticView;
    demo.classList.toggle('chat-animated',!staticView);demo.classList.toggle('chat-paused',paused||!visible||document.hidden);
    pause.textContent=paused?'Reprendre':'Mettre en pause';pause.setAttribute('aria-pressed',String(paused));
    let shown=0;messages.forEach((message,i)=>{message.hidden=!staticView&&elapsed<times[i];if(!message.hidden)shown++;});
    typing.hidden=staticView||!((elapsed>=3900&&elapsed<5200)||(elapsed>=12000&&elapsed<13700));
    let text='Écrivez votre prochaine ambition…';
    if(!staticView&&elapsed>=300&&elapsed<3000)text=queries[0].slice(0,Math.floor((elapsed-300)/42));
    if(!staticView&&elapsed>=8800&&elapsed<11000)text=queries[1].slice(0,Math.floor((elapsed-8800)/42));
    draft.textContent=text||'…';
    const stage=shown*2+Number(!typing.hidden);
    if(!staticView&&stage!==previous){log.scrollTop=shown?log.scrollHeight:0;previous=stage;}
  }
  function stop(){if(timer!==null){clearTimeout(timer);timer=null;}}
  function sync(){stop();render();if(!paused&&visible&&!document.hidden&&!motion.matches){last=Date.now();timer=setTimeout(tick,80);}}
  function tick(){timer=null;const now=Date.now();elapsed+=(now-last);last=now;if(elapsed>=duration){elapsed%=duration;previous=-1;}render();if(!paused&&visible&&!document.hidden&&!motion.matches)timer=setTimeout(tick,80);}
  pause.addEventListener('click',()=>{paused=!paused;sync();});
  replay.addEventListener('click',()=>{elapsed=0;previous=-1;paused=false;log.scrollTop=0;sync();});
  log.addEventListener('wheel',()=>{paused=true;sync();},{passive:true});
  log.addEventListener('touchstart',()=>{paused=true;sync();},{passive:true});
  document.addEventListener('visibilitychange',sync);
  motion.addEventListener?.('change',()=>{previous=-1;log.scrollTop=0;sync();});
  let observer;
  if('IntersectionObserver' in window){observer=new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;sync();},{threshold:.15});observer.observe(demo);}
  window.addEventListener('pagehide',()=>{stop();observer?.disconnect();},{once:true});
  sync();
})();
