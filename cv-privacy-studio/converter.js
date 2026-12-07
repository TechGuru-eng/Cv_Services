import * as pdfjs from './vendor/pdf.mjs';
import {zipFiles,textDocx,pageImageDocx} from './zip.mjs?v=20261014-3';
import {editablePage,terminateOcr} from './editable-pdf.mjs?v=20261014-3';
pdfjs.GlobalWorkerOptions.workerSrc=new URL('./vendor/pdf.worker.mjs',import.meta.url).href;
const $=id=>document.getElementById(id);let busy=false;
const hints={editable:'Texte reconstruit en zones modifiables avec graphismes en arrière-plan. OCR français/anglais pour les scans. Vérifiez les corrections et la mise en page.',layout:'Chaque page complète est placée dans Word comme une image. Graphiques et mise en page conservés ; texte non modifiable.',docx:'Choisissez un PDF. Word : texte modifiable, mise en page simplifiée. Les images et le design du PDF ne sont pas reproduits.',text:'Choisissez un PDF contenant du texte sélectionnable.',png:'Chaque page devient une image PNG haute résolution, téléchargée dans un ZIP.',jpg:'Chaque page devient une image JPG haute résolution, téléchargée dans un ZIP.',pdf:'Choisissez plusieurs images JPG, PNG ou WebP. Elles seront assemblées dans l’ordre de sélection.'};
function download(blob,name){const url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download=name;document.body.append(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);}
function controls(){$('convert').disabled=busy||!$('input-files').files.length;$('conversion').disabled=$('input-files').disabled=busy;}
$('conversion').onchange=()=>{const images=$('conversion').value==='pdf';$('input-files').accept=images?'image/jpeg,image/png,image/webp':'application/pdf';$('input-files').multiple=images;$('input-files').value='';$('help').textContent=hints[$('conversion').value];$('status').textContent='';controls();};$('input-files').onchange=controls;
function textLines(items){let lines=[],line=[],lastY=null;for(const item of items){if(!item.str)continue;const y=item.transform[5];if(lastY!==null&&Math.abs(y-lastY)>3&&line.length){lines.push(line.join(' '));line=[];}line.push(item.str);lastY=y;if(item.hasEOL){lines.push(line.join(' '));line=[];lastY=null;}}if(line.length)lines.push(line.join(' '));return lines.join('\n');}
$('convert').onclick=async()=>{
 const files=Array.from($('input-files').files),mode=$('conversion').value;if(!files.length)return;
 busy=true;controls();$('status').textContent='Lecture des fichiers…';let source=null;
 try{
  if(files.reduce((sum,file)=>sum+file.size,0)>40*1024*1024)throw new Error('Maximum 40 Mo au total.');
  if(mode==='pdf'){
   if(files.length>30)throw new Error('Maximum 30 images.');const pdf=await PDFLib.PDFDocument.create();
   for(let i=0;i<files.length;i++){
    const file=files[i];if(!['image/png','image/jpeg','image/webp'].includes(file.type))throw new Error('Utilisez des images JPG, PNG ou WebP.');
    const url=URL.createObjectURL(file),image=new Image();try{await new Promise((resolve,reject)=>{image.onload=resolve;image.onerror=()=>reject(new Error('Image illisible.'));image.src=url;});}finally{URL.revokeObjectURL(url);}
    if(image.naturalWidth*image.naturalHeight>24000000)throw new Error('Image trop grande.');
    const canvas=document.createElement('canvas'),scale=Math.min(1,2400/Math.max(image.naturalWidth,image.naturalHeight));canvas.width=Math.round(image.naturalWidth*scale);canvas.height=Math.round(image.naturalHeight*scale);const ctx=canvas.getContext('2d');ctx.fillStyle='white';ctx.fillRect(0,0,canvas.width,canvas.height);ctx.drawImage(image,0,0,canvas.width,canvas.height);
    const embedded=await pdf.embedJpg(canvas.toDataURL('image/jpeg',.95)),w=595.28,h=w*canvas.height/canvas.width;pdf.addPage([w,h]).drawImage(embedded,{x:0,y:0,width:w,height:h});$('status').textContent='Assemblage : '+(i+1)+' / '+files.length;canvas.width=canvas.height=1;
   }download(new Blob([await pdf.save()],{type:'application/pdf'}),'documents-mon-cvpro.pdf');
  }else{
   source=await pdfjs.getDocument({data:new Uint8Array(await files[0].arrayBuffer()),isEvalSupported:false,standardFontDataUrl:new URL('./vendor/standard_fonts/',import.meta.url).href,cMapUrl:new URL('./vendor/cmaps/',import.meta.url).href,cMapPacked:true}).promise;
   if(source.numPages>30)throw new Error('Maximum 30 pages.');const outputs=[],texts=[],empty=[];
   for(let n=1;n<=source.numPages;n++){
    $('status').textContent='Conversion de la page '+n+' / '+source.numPages;const page=await source.getPage(n);
    if(mode==='editable'){outputs.push(await editablePage(page,percent=>{$('status').textContent='OCR page '+n+' / '+source.numPages+' : '+percent+' %';}));}
    else if(mode==='docx'||mode==='text'){const text=textLines((await page.getTextContent()).items);texts.push(text);if(!text.trim())empty.push(n);}
    else{const base=page.getViewport({scale:1}),view=page.getViewport({scale:2400/Math.max(base.width,base.height)}),canvas=document.createElement('canvas');canvas.width=Math.ceil(view.width);canvas.height=Math.ceil(view.height);await page.render({canvasContext:canvas.getContext('2d'),viewport:view}).promise;const blob=await new Promise(resolve=>canvas.toBlob(resolve,mode==='png'?'image/png':'image/jpeg',.95));if(!blob)throw new Error('Export de page impossible.');outputs.push({name:'page-'+String(n).padStart(3,'0')+'.'+mode,data:await blob.arrayBuffer(),width:base.width,height:base.height});canvas.width=canvas.height=1;}page.cleanup();
   }
   if(mode==='editable'&&!outputs.some(page=>page.lines.length||page.preservedTextRegions))throw new Error('Aucun texte reconnu. Essayez un scan plus net ou une résolution supérieure.');
   if(empty.length===source.numPages)throw new Error('Aucun texte détecté. Choisissez Texte éditable + graphismes (OCR) pour ce PDF scanné.');
   if(mode==='editable'||mode==='layout')download(pageImageDocx(outputs),mode==='editable'?'document-editable-mon-cvpro.docx':'document-mise-en-page-mon-cvpro.docx');else if(mode==='docx')download(textDocx(texts),'document-mon-cvpro.docx');else if(mode==='text')download(new Blob([texts.join('\n\n--- PAGE SUIVANTE ---\n\n')],{type:'text/plain;charset=utf-8'}),'document-mon-cvpro.txt');else download(zipFiles(outputs),'pages-mon-cvpro.zip');
   const protectedCount=outputs.reduce((sum,page)=>sum+(page.preservedTextRegions||0),0);
   if(protectedCount){$('status').textContent='Conversion terminée. Photos conservées. '+protectedCount+' zone(s) de texte sur une image conservée(s) dans le fond pour éviter de l’effacer ; ces zones restent non modifiables.';return;}
   if(empty.length){$('status').textContent='Téléchargé. Attention : pages sans texte détecté ('+empty.join(', ')+') non retranscrites. OCR nécessaire pour ces pages.';return;}
  }$('status').textContent='Conversion terminée. Vérifiez le fichier téléchargé avant de le partager.';
 }catch(error){$('status').textContent=error.name==='PasswordException'?'PDF protégé : importez une copie déverrouillée.':error.message||'Conversion impossible.';}
 finally{await terminateOcr();if(source)await source.destroy();busy=false;controls();}
};controls();
