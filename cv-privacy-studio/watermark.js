import * as pdfjs from './vendor/pdf.mjs';
pdfjs.GlobalWorkerOptions.workerSrc = new URL('./vendor/pdf.worker.mjs', import.meta.url).href;
const $=id=>document.getElementById(id);
let pages=[],documents=[],index=0,busy=false,generation=0;
const options=()=>({text:$('text').value.trim()||'CV NON PAYÉ',reference:$('reference').value.trim(),colour:$('colour').value,opacity:Number($('opacity').value)/100,size:Number($('size').value)/100,pattern:$('pattern').value});
function status(message){$('status').textContent=message;}
function controls(){const ready=pages.length>0&&!busy;$('files').disabled=busy;$('download-pdf').disabled=!ready;$('download-page').disabled=!ready;$('previous').disabled=!ready||index===0;$('next').disabled=!ready||index===pages.length-1;$('page-count').textContent=pages.length+' page(s)';$('current-page').textContent=pages.length?(index+1)+' / '+pages.length:'—';}
function stamp(canvas,settings){
 const ctx=canvas.getContext('2d'),w=canvas.width,h=canvas.height;
 ctx.save();ctx.globalAlpha=settings.opacity;ctx.fillStyle=settings.colour;ctx.font=`700 ${Math.max(18,w*.065*settings.size)}px Arial`;ctx.textAlign='center';ctx.textBaseline='middle';
 if(settings.pattern==='center'){ctx.translate(w/2,h/2);ctx.rotate(-Math.PI/6);ctx.fillText(settings.text,0,0,w*.9);}
 else {
  const strong=settings.pattern==='strong',opacity=strong?Math.max(.3,settings.opacity):settings.opacity;
  const gap=strong?w*.20:w*.28;
  ctx.globalAlpha=opacity;
  for(let row=0,y=-w*.2;y<h+w*.4;row++,y+=gap){for(let x=-w*.15+(row%2)*w*.28;x<w*1.3;x+=w*.68){
   ctx.save();ctx.translate(x,y);ctx.rotate(-Math.PI/6);
   ctx.font=`700 ${Math.max(18,w*.065*settings.size)}px Arial`;ctx.fillText(settings.text,0,0,w*.6);
   ctx.font=`700 ${Math.max(12,w*.023)}px Arial`;ctx.fillText('MON CVPRO · APERÇU NON PAYÉ',0,w*.052,w*.6);
   if(settings.reference)ctx.fillText(settings.reference,0,w*.083,w*.56);
   ctx.restore();
  }}
  if(strong){
   ctx.globalAlpha=Math.max(.17,opacity*.55);ctx.font=`600 ${Math.max(12,w*.018)}px Arial`;
   for(let y=w*.07;y<h;y+=w*.12){ctx.save();ctx.translate(w/2,y);ctx.rotate(Math.PI/12);ctx.fillText('MON CVPRO · '+settings.text+(settings.reference?' · '+settings.reference:''),0,0,w*.9);ctx.restore();}
  }
 }
 ctx.globalAlpha=Math.max(.45,settings.opacity);ctx.font=`700 ${Math.max(12,w*.021)}px Arial`;
 ctx.textAlign='center';ctx.fillText('MON CVPRO · moncvpro.hiremeguide.com',w/2,h-w*.025,w*.94);
 ctx.restore();return canvas;
}
async function renderPage(page,longEdge=1800,settings=options()){
 const canvas=document.createElement('canvas');
 if(page.pdf){const p=await page.pdf.getPage(page.number),base=p.getViewport({scale:1});const scale=longEdge/Math.max(base.width,base.height);const view=p.getViewport({scale});canvas.width=Math.ceil(view.width);canvas.height=Math.ceil(view.height);await p.render({canvasContext:canvas.getContext('2d'),viewport:view}).promise;p.cleanup();}
 else {const ratio=Math.min(1,longEdge/Math.max(page.image.naturalWidth,page.image.naturalHeight));canvas.width=Math.round(page.image.naturalWidth*ratio);canvas.height=Math.round(page.image.naturalHeight*ratio);const ctx=canvas.getContext('2d');ctx.fillStyle='white';ctx.fillRect(0,0,canvas.width,canvas.height);ctx.drawImage(page.image,0,0,canvas.width,canvas.height);}
 return stamp(canvas,settings);
}
async function preview(){if(!pages.length)return;const token=++generation;try{const result=await renderPage(pages[index],1200);if(token!==generation)return;const target=$('watermark-preview');target.width=result.width;target.height=result.height;target.getContext('2d').drawImage(result,0,0);target.hidden=false;$('empty-message').hidden=true;controls();}catch(error){status('Impossible d’afficher cette page : '+error.message);}}
$('files').onchange=async()=>{
 const files=Array.from($('files').files);if(!files.length)return;
 if(files.reduce((sum,file)=>sum+file.size,0)>40*1024*1024){status('Maximum 40 Mo au total.');return;}
 busy=true;controls();status('Lecture du document…');const imported=[],loaded=[];
 try{
  for(const file of files){
   if(file.type==='application/pdf'||file.name.toLowerCase().endsWith('.pdf')){
    const pdf=await pdfjs.getDocument({data:new Uint8Array(await file.arrayBuffer()),isEvalSupported:false,standardFontDataUrl:new URL('./vendor/standard_fonts/',import.meta.url).href,cMapUrl:new URL('./vendor/cmaps/',import.meta.url).href,cMapPacked:true}).promise;loaded.push(pdf);
    if(imported.length+pdf.numPages>20)throw new Error('Maximum 20 pages.');
    for(let n=1;n<=pdf.numPages;n++){const p=await pdf.getPage(n),v=p.getViewport({scale:1});imported.push({pdf,number:n,width:v.width,height:v.height});}
   }else if(['image/jpeg','image/png','image/webp'].includes(file.type)){
    const url=URL.createObjectURL(file),image=new Image();try{await new Promise((resolve,reject)=>{image.onload=resolve;image.onerror=()=>reject(new Error('Image illisible.'));image.src=url;});}finally{URL.revokeObjectURL(url);}
    if(image.naturalWidth*image.naturalHeight>24000000)throw new Error('Image trop grande.');
    imported.push({image,width:595.28,height:595.28*image.naturalHeight/image.naturalWidth});
   }else throw new Error('Utilisez un PDF ou des images JPG, PNG, WebP.');
   if(imported.length>20)throw new Error('Maximum 20 pages.');
  }
  for(const doc of documents)await doc.destroy();documents=loaded;pages=imported;index=0;$('document-name').textContent=files.length===1?files[0].name:'Documents assemblés';await preview();status('Document prêt. Vérifiez le filigrane sur chaque page.');
 }catch(error){for(const doc of loaded)await doc.destroy();status(error.name==='PasswordException'?'Ce PDF est protégé par mot de passe. Importez une copie déverrouillée.':error.message);}
 finally{busy=false;controls();}
};
let timer;for(const id of ['text','reference','colour','opacity','size','pattern'])$(id).addEventListener('input',()=>{$('opacity-value').textContent=$('opacity').value+' %';$('size-value').textContent=$('size').value+' %';clearTimeout(timer);timer=setTimeout(preview,180);});
$('previous').onclick=()=>{if(index>0){index--;preview();}};$('next').onclick=()=>{if(index<pages.length-1){index++;preview();}};
function download(blob,name){const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download=name;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);}
$('download-page').onclick=async()=>{busy=true;controls();try{const page=await renderPage(pages[index],2400);const blob=await new Promise(resolve=>page.toBlob(resolve,'image/png'));if(!blob)throw new Error('Export impossible.');download(blob,'cv-non-paye-page-'+(index+1)+'.png');status('Page téléchargée.');}catch(e){status(e.message);}finally{busy=false;controls();}};
$('download-pdf').onclick=async()=>{
 busy=true;controls();const settings=options();try{
  const pdf=await PDFLib.PDFDocument.create();
  for(let n=0;n<pages.length;n++){
   status('Création du PDF : page '+(n+1)+' / '+pages.length);
   const canvas=await renderPage(pages[n],2400,settings),image=await pdf.embedJpg(canvas.toDataURL('image/jpeg',.94));
   const page=pdf.addPage([pages[n].width,pages[n].height]);page.drawImage(image,{x:0,y:0,width:pages[n].width,height:pages[n].height});canvas.width=canvas.height=1;
  }
  pdf.setTitle('CV NON PAYÉ — Mon CVPro');pdf.setCreator('Mon CVPro · Studio filigrane');
  download(new Blob([await pdf.save()],{type:'application/pdf'}),'cv-non-paye.pdf');status('PDF téléchargé : '+pages.length+' page(s) avec filigrane intégré.');
 }catch(error){status('Export impossible : '+error.message);}finally{busy=false;controls();}
};
controls();
