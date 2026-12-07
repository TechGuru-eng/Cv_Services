import * as THREE from '../vendor/three.module.min.js';
export function mountScene(container, button) {
  const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
  const renderer=new THREE.WebGLRenderer({alpha:true,antialias:devicePixelRatio<2});
  renderer.setPixelRatio(Math.min(devicePixelRatio,1.5));renderer.setClearColor(0,0);renderer.outputColorSpace=THREE.SRGBColorSpace;
  const scene=new THREE.Scene(), camera=new THREE.PerspectiveCamera(36,1,.1,100);camera.position.set(4.6,3.6,9.8);camera.lookAt(0,.9,0);
  scene.add(new THREE.HemisphereLight(0xe0edff,0x10182a,3));const key=new THREE.DirectionalLight(0xffe7ad,6);key.position.set(3,6,5);scene.add(key);const rim=new THREE.PointLight(0xffce24,30,12);rim.position.set(-3,1,-2);scene.add(rim);
  const root=new THREE.Group();scene.add(root);
  const navy=new THREE.MeshStandardMaterial({color:0x091b32,metalness:.6,roughness:.3});const gold=new THREE.MeshStandardMaterial({color:0xffd34f,metalness:.8,roughness:.22});
  const mesh=(w,h,d,material,parent,x=0,y=0,z=0)=>{const m=new THREE.Mesh(new THREE.BoxGeometry(w,h,d),material);m.position.set(x,y,z);parent.add(m);return m;};
  mesh(2.5,1.85,2.1,navy,root,0,-.15,0);
  const lid=new THREE.Group();lid.position.set(0,.85,-1.05);root.add(lid);mesh(2.65,.25,2.25,navy,lid,0,0,1.05);
  mesh(.32,1.86,2.12,gold,root,0,-.15,0);mesh(2.52,1.86,.26,gold,root,0,-.15,0);mesh(.34,.27,2.27,gold,lid,0,0,1.05);mesh(2.67,.27,.28,gold,lid,0,0,1.05);
  const edges=new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(2.53,1.88,2.13)),new THREE.LineBasicMaterial({color:0xd4ad49}));edges.position.y=-.15;root.add(edges);
  const bow=new THREE.Group();lid.add(bow);for(const side of [-1,1]){const loop=new THREE.Mesh(new THREE.TorusGeometry(.31,.065,8,30),gold);loop.scale.set(1.6,.65,1);loop.rotation.set(Math.PI/2,.3*side,.4*side);loop.position.set(side*.37,.2,1.05);bow.add(loop);}
  const canvas=document.createElement('canvas');canvas.width=512;canvas.height=512;const c=canvas.getContext('2d');c.fillStyle='#0b1c32';c.fillRect(0,0,512,512);c.textAlign='center';c.fillStyle='#ffe394';c.font='28px sans-serif';c.fillText('H I R E M E',256,150);c.font='bold 77px sans-serif';c.fillText('MAGIC',256,255);c.fillText('BOX',256,340);c.font='13px sans-serif';c.fillText('VOTRE PROCHAIN CHAPITRE',256,420);
  const texture=new THREE.CanvasTexture(canvas);texture.colorSpace=THREE.SRGBColorSpace;
  const plaque=new THREE.Mesh(new THREE.PlaneGeometry(1.48,1.48),new THREE.MeshStandardMaterial({map:texture,roughness:.5}));plaque.position.set(.38,-.12,1.071);root.add(plaque);
  const catalogue=Array.from(document.querySelectorAll('.product-card img')).map(img=>({image:img.dataset.sceneCover||img.src,title:img.dataset.sceneTitle||img.alt}));
  const books=[],coverMaterials=[],textures=[texture];
  function coverTexture(title, picture) {
    const surface=document.createElement('canvas');surface.width=384;surface.height=512;
    const ctx=surface.getContext('2d');ctx.fillStyle='#10213a';ctx.fillRect(0,0,384,512);
    ctx.fillStyle='#ffd000';ctx.font='bold 16px sans-serif';ctx.fillText('HIREME',22,32);
    if(picture){const scale=Math.min(352/picture.width,360/picture.height);const w=picture.width*scale,h=picture.height*scale;ctx.drawImage(picture,(384-w)/2,52+(360-h)/2,w,h);}
    else {ctx.fillStyle='#d9b34c';ctx.font='bold 86px sans-serif';ctx.fillText('✦',145,250);}
    ctx.fillStyle='#ffffff';ctx.font='18px sans-serif';const words=title.split(/\s+/);let line='',y=438;
    for(const word of words){if(ctx.measureText(line+' '+word).width>340&&line){ctx.fillText(line,22,y);y+=23;line=word;}else line+=(line?' ':'')+word;if(y>488)break;}if(y<=488)ctx.fillText(line,22,y);
    const map=new THREE.CanvasTexture(surface);map.colorSpace=THREE.SRGBColorSpace;textures.push(map);return map;
  }
  catalogue.forEach((product,i)=>{
    const book=new THREE.Group();book.visible=false;scene.add(book);
    mesh(.8,1.04,.09,navy,book);mesh(.035,1.04,.1,gold,book,-.4);
    const material=new THREE.MeshBasicMaterial({map:coverTexture(product.title),toneMapped:false});
    const face=new THREE.Mesh(new THREE.PlaneGeometry(.76,1),material);face.position.z=.051;book.add(face);
    coverMaterials.push(material);books.push(book);
  });
  let coversLoaded=false;
  function loadCovers(){if(coversLoaded)return;coversLoaded=true;const loader=new THREE.TextureLoader();
    catalogue.forEach((product,i)=>loader.load(product.image,loaded=>{const previous=coverMaterials[i].map;coverMaterials[i].map=coverTexture(product.title,loaded.image);coverMaterials[i].needsUpdate=true;previous.dispose();loaded.dispose();},undefined,()=>{}));
  }
  const points=new Float32Array(45*3);for(let i=0;i<45;i++){points[i*3]=(Math.random()-.5)*5;points[i*3+1]=Math.random()*4-1;points[i*3+2]=(Math.random()-.5)*4;}
  const geometry=new THREE.BufferGeometry();geometry.setAttribute('position',new THREE.BufferAttribute(points,3));const particles=new THREE.Points(geometry,new THREE.PointsMaterial({color:0xffd34f,size:.025,transparent:true,opacity:.65}));scene.add(particles);
  let opened=false,progress=0,angle=0,target=0,last=0,visible=true,frame=0;
  function open(){loadCovers();opened=!opened;button.textContent=opened?'↻ Rejouer l’ouverture':'✦ Ouvrir ma Magic Box';if(!opened){progress=0;setTimeout(()=>{opened=true;button.textContent='↻ Rejouer l’ouverture';},250);}}
  button.addEventListener('click',open);container.addEventListener('click',open);
  container.addEventListener('pointermove',e=>{const r=container.getBoundingClientRect();target=((e.clientX-r.left)/r.width-.5)*.7;});container.addEventListener('pointerleave',()=>target=0);
  const resize=()=>{const w=container.clientWidth,h=container.clientHeight;renderer.setSize(w,h);camera.aspect=w/h;camera.updateProjectionMatrix();};resize();new ResizeObserver(resize).observe(container);
  container.querySelector('.box-fallback')?.remove();container.append(renderer.domElement);
  new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;}).observe(container);
  function animate(t){frame=requestAnimationFrame(animate);if(!visible||document.hidden)return;const dt=Math.min((t-last)/1000,.05);last=t;angle+=(target-angle)*.05;root.rotation.y=angle+(reduced?0:Math.sin(t*.0004)*.1);root.position.y=-.6+(reduced?0:Math.sin(t*.001)*.06);progress=reduced?(opened?1:0):THREE.MathUtils.damp(progress,opened?1:0,3,dt);lid.rotation.x=-progress*1.9;bow.scale.setScalar(1-progress*.25);books.forEach((b,i)=>{const row=Math.floor(i/4),count=Math.min(4,books.length-row*4),col=i%4;const p=Math.max(0,(progress-i*.018)/(1-i*.018));b.visible=p>.05;b.position.set((col-(count-1)/2)*.95*p,.2+p*(.85+row*1.13),1.25);b.quaternion.copy(camera.quaternion);b.scale.setScalar(p);});if(!reduced)particles.rotation.y=t*.00003;renderer.render(scene,camera);}
  frame=requestAnimationFrame(animate);
  window.addEventListener('pagehide',()=>{cancelAnimationFrame(frame);renderer.dispose();textures.forEach(t=>t.dispose());scene.traverse(object=>{object.geometry?.dispose();if(Array.isArray(object.material))object.material.forEach(m=>m.dispose());else object.material?.dispose();});},{once:true});
}
