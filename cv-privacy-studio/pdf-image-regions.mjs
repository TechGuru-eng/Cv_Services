import {OPS} from './vendor/pdf.mjs';

// Track PDF graphics transforms so text cleanup never paints over photographs.
export async function imageRegions(page, viewport) {
 const operators=await page.getOperatorList(),regions=[],stack=[];
 let matrix=[1,0,0,1,0,0];
 const multiply=(a,b)=>[a[0]*b[0]+a[2]*b[1],a[1]*b[0]+a[3]*b[1],a[0]*b[2]+a[2]*b[3],a[1]*b[2]+a[3]*b[3],a[0]*b[4]+a[2]*b[5]+a[4],a[1]*b[4]+a[3]*b[5]+a[5]];
 const add=transform=>{
  const points=[[0,0],[1,0],[0,1],[1,1]].map(([x,y])=>viewport.convertToViewportPoint(transform[0]*x+transform[2]*y+transform[4],transform[1]*x+transform[3]*y+transform[5]));
  const xs=points.map(p=>p[0]),ys=points.map(p=>p[1]);
  regions.push({x:Math.min(...xs),y:Math.min(...ys),w:Math.max(...xs)-Math.min(...xs),h:Math.max(...ys)-Math.min(...ys)});
 };
 for(let i=0;i<operators.fnArray.length;i++){
  const fn=operators.fnArray[i],args=operators.argsArray[i];
  if(fn===OPS.save)stack.push([...matrix]);
  else if(fn===OPS.restore)matrix=stack.pop()||[1,0,0,1,0,0];
  else if(fn===OPS.transform)matrix=multiply(matrix,args);
  else if(fn===OPS.paintImageXObject||fn===OPS.paintInlineImageXObject||fn===OPS.paintImageMaskXObject)add(matrix);
  else if(fn===OPS.paintInlineImageXObjectGroup){for(const item of args[1])add(multiply(matrix,item.transform));}
  else if(fn===OPS.paintImageMaskXObjectGroup){for(const item of args[0])add(multiply(matrix,item.transform));}
  else if(fn===OPS.paintImageMaskXObjectRepeat){
   const positions=args[5];for(let n=0;n<positions.length;n+=2)add(multiply(matrix,[args[1],args[2],args[3],args[4],positions[n],positions[n+1]]));
  }
  else if(fn===OPS.paintImageXObjectRepeat){
   const positions=args.at(-1);for(let n=0;n<positions.length;n+=2)add(multiply(matrix,[args[1],0,0,args[2],positions[n],positions[n+1]]));
  }
 }
 return regions;
}

export function overlapsImage(box,regions){
 return regions.some(image=>box.x-1<image.x+image.w&&box.x+box.w+1>image.x&&box.y-1<image.y+image.h&&box.y+box.h+1>image.y);
}
