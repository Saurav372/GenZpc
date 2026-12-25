const cards={},lights=[],fansGPU=[];
for(const n of [2,3]){
 const g=cards[n]=group(caseBody),L=n===2?2.72:3.67,x=-2.12+L/2,end=x+L/2;
 const slab=(u,y,z,w,h,d,c)=>put(u,y,z,w,h,d,c,g)
 slab(x,.25,.06,L,.048,1.22,0x23262b)
 slab(x,.215,.674,L-.06,.012,.01,0xb59855)
 slab(x,.085,.06,L-.08,.23,1.13,0x111217)
 slab(x,-.091,.676,L,.135,.084,0x272a32)
 slab(x,.267,.69,L,.038,.05,metal)
 for(let i=0;i<Math.floor((L-.22)/.031);i++){
 let u=-2.01+i*.031;if(Math.abs(u-x)<.09)continue
 slab(u,.079,.642,.009,.203,.05,0x797b7a)}
 for(let j of [-1,1]){
 slab(x+j*(L/2-.052),.06,.64,.104,.39,.123,black)
 slab(x+j*(L/2-.28),-.06,.72,.47,.074,.024,grey).rotation.z=j*.16
 for(let i=0;i<5;i++){
 let u=x+j*(L/2-.14);
 put(u,.283,-.4+i*.219,.025,.018,.025,rim,g,cyl)}
 }
 for(let i=0;i<11;i++)slab(end-.47+i*.029,.277,.06,.014,.012,.82,hole).rotation.y=.24
 slab(x+.24,.155,.69,.258,.135,.084,black)
 for(let i=0;i<4;i++)for(let j=0;j<2;j++)slab(x+.154+i*.057,.123+j*.057,.737,.04,.042,.012,rim)
 let badge=new T.Mesh(new T.PlaneGeometry(.59,.12),badgeMat);badge.position.set(x,-.078,.727);g.add(badge)
 for(let i=0;i<36;i++){let m=slab(x+(i-17.5)*(L-.2)/36,.19,.743,(L-.2)/36,.027,.01,black);m.material=new T.MeshBasicMaterial();lights.push([m,i/36])}
 for(let i=0;i<n;i++){
 let mount=group(g,x+(i-(n-1)/2)*1.125,-.094,.061);
 blower(mount,0,0,0,true);let [,rotor]=rotors.pop();fansGPU.push([g,rotor])
 let ring=new T.Mesh(new T.TorusGeometry(.515,.012,6,64),new T.MeshBasicMaterial());ring.rotation.x=Math.PI/2;ring.position.y=-.093;mount.add(ring);lights.push([ring,i/n])
 }
}
let gpuTime=-10000;
function selectGPU(n){
 for(const k of [2,3])cards[k].visible=n===k
 gpu.visible=n!==0;covers.visible=!gpu.visible;
 $('card').value=String(n);$('rgbGpu').disabled=!n;$('under').disabled=!n;
 gpuTime=performance.now();go(.45,.16,1.15)
}
$('card').onchange=()=>selectGPU(+$('card').value)
$('under').onclick=()=>go(.23,-.51,1.36)
$('rgbGpu').onclick=()=>{glow=!glow;$('rgbGpu').setAttribute('aria-pressed',glow)}
let glow=false;selectGPU(3);gpuTime=-10000
function gpuFrame(now,dt){
 let t=reduced?1:Math.max(0,Math.min(1,(now-gpuTime)/540))
 for(let g of Object.values(cards))g.position.z=1.48*(1-t)**3
 if(t<1&&gpu.visible)panel.visible=false
 for(let [g,r] of fansGPU)if(g.visible&&!reduced)r.rotation.z-=4*dt
 for(let [m,hue] of lights){m.visible=glow;if(glow)m.material.color.setHSL((hue+(reduced?0:now*.00013))%1,.96,.6)}
}
