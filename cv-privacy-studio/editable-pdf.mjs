import {imageRegions,overlapsImage} from './pdf-image-regions.mjs';
let workerPromise=null;
export async function editablePage(page,onProgress) {
 const base=page.getViewport({scale:1}),scale=2200/Math.max(base.width,base.height),view=page.getViewport({scale});
 const canvas=document.createElement('canvas');canvas.width=Math.ceil(view.width);canvas.height=Math.ceil(view.height);const ctx=canvas.getContext('2d');
 await page.render({canvasContext:ctx,viewport:view}).promise;
 const content=await page.getTextContent();let boxes=[];
 const nativeText=content.items.some(item=>item.str?.trim());
 // Scanned pages consist of one large image; OCR must still rebuild their text.
 const protectedImages=nativeText?await imageRegions(page,view):[];
 let preservedTextRegions=0;
 if(content.items.some(item=>item.str?.trim())) {
  boxes=content.items.filter(item=>item.str?.trim()).map(item=>{const [x,y]=view.convertToViewportPoint(item.transform[4],item.transform[5]);const height=Math.max(7,item.height*scale),style=content.styles[item.fontName]||{},ascent=style.ascent??.8,descent=Math.abs(style.descent??-.2);return {text:item.str,x:Math.max(0,x),y:Math.max(0,y-height*ascent),w:Math.max(5,item.width*scale),h:height*(ascent+descent),size:height};});
 } else {
  if(!workerPromise)workerPromise=Tesseract.createWorker(['fra','eng'],1,{workerPath:new URL('./vendor/ocr/worker.min.js',import.meta.url).href,corePath:new URL('./vendor/ocr/',import.meta.url).href,langPath:new URL('./vendor/ocr/',import.meta.url).href.replace(/\/$/,''),gzip:false,workerBlobURL:false,logger:m=>{if(m.status==='recognizing text')onProgress(Math.round(m.progress*100));}});
  const worker=await workerPromise;const {data}=await worker.recognize(canvas);
  boxes=(data.lines||[]).filter(line=>line.text.trim()).map(line=>({text:line.text.trim(),x:line.bbox.x0,y:line.bbox.y0,w:line.bbox.x1-line.bbox.x0,h:line.bbox.y1-line.bbox.y0}));
 }
 const snapshot=ctx.getImageData(0,0,canvas.width,canvas.height),at=(x,y)=>{const pos=(Math.max(0,Math.min(canvas.height-1,Math.round(y)))*canvas.width+Math.max(0,Math.min(canvas.width-1,Math.round(x))))*4;return [snapshot.data[pos],snapshot.data[pos+1],snapshot.data[pos+2]];};
 const lines=[];
 for(const box of boxes){
  if(overlapsImage(box,protectedImages)){preservedTextRegions++;continue;}
  // Rebuild editable text in its approximate original position, preserving the rest of the page.
  // Use the dominant area colour rather than a row that may intersect glyphs.
  const backgrounds=new Map();for(let y=box.y-2;y<box.y+box.h+2;y+=2)for(let x=box.x;x<box.x+box.w;x+=2){const colour=at(x,y).join(',');backgrounds.set(colour,(backgrounds.get(colour)||0)+1);}
  const ranked=[...backgrounds.entries()].sort((a,b)=>b[1]-a[1]);
  // Do not replace a varied photographic area with one flat colour after OCR.
  if(!nativeText&&ranked[0][1]/[...backgrounds.values()].reduce((a,b)=>a+b,0)<.35){preservedTextRegions++;continue;}
  const bg=ranked[0][0];
  const background=bg.split(',').map(Number);let foreground=[34,34,34],contrast=-1;
  for(let y=box.y;y<box.y+box.h;y++)for(let x=box.x;x<box.x+box.w;x++){const pixel=at(x,y),distance=pixel.reduce((sum,n,i)=>sum+(n-background[i])**2,0);if(distance>contrast){contrast=distance;foreground=pixel;}}
  ctx.fillStyle='rgb('+bg+')';ctx.fillRect(box.x-1,box.y-1,box.w+2,box.h+2);
  lines.push({text:box.text,x:box.x/scale,y:box.y/scale,w:box.w/scale,h:box.h/scale,size:(box.size||box.h)/scale,colour:foreground.map(n=>n.toString(16).padStart(2,'0')).join('')});
 }
 const merged=[];
 for(const line of lines){const previous=merged.at(-1),gap=previous?line.x-previous.x-previous.w:Infinity;
  if(previous&&Math.abs(line.y-previous.y)<1&&Math.abs(line.size-previous.size)<.5&&line.colour===previous.colour&&gap>=-1&&gap<line.size*.8){previous.text+=(gap>line.size*.18&&!previous.text.endsWith(' ')?' ':'')+line.text;previous.w=line.x+line.w-previous.x;previous.h=Math.max(previous.h,line.h);}
  else merged.push({...line});
 }
 for(const line of merged){ctx.font=`${line.size*scale}px Arial`;const measured=ctx.measureText(line.text).width/scale;line.fontScale=Math.max(50,Math.min(200,Math.round(line.w/Math.max(1,measured)*100)));}
 const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',.96));if(!blob)throw new Error('Reconstruction de page impossible.');
 return {data:await blob.arrayBuffer(),width:base.width,height:base.height,lines:merged,preservedTextRegions};
}
export async function terminateOcr(){if(workerPromise){try{await (await workerPromise).terminate();}finally{workerPromise=null;}}}
