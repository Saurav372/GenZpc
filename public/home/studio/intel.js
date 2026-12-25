function createINTELSocket() {
block(-.844,1.2,.806,1.055,0x9c9da0);block(-.844,1.2,.635,.803,hole,-.614,.054)

const pins=new T.InstancedMesh(new T.BoxGeometry(.009,.012,.009),new T.MeshStandardMaterial({color:0xb59a64,metalness:.35,roughness:.4}),1600);
let pinCount=0;
for(let i=0;i<40;i++)for(let j=0;j<40;j++){
 if(i>12&&i<27&&j>11&&j<28)continue;
 pins.setMatrixAt(pinCount++,new T.Matrix4().makeRotationZ(i<20?.43:-.43).setPosition(-.844+(i-19.5)*.014,1.2+(j-19.5)*.0186,-.58))
}
pins.count=pinCount;pcb.add(pins)
block(-.844,1.2,.21,.232,0x222324,-.58,.012)
for(let i=0;i<4;i++)for(let j=0;j<5;j++)block(-.912+i*.045,1.11+j*.044,.029,.025,0x434240,-.565,.01)
arm.position.set(-.427,1.704,-.519);
const wire=new T.CatmullRomCurve3([[0,0],[.026,-.055],[.012,-.14],[.012,-.965],[.021,-1.113],[-.044,-1.16],[-.123,-1.086]].map(([x,y])=>new T.Vector3(x,y,0)),false,'centripetal');
arm.add(new T.Mesh(new T.TubeGeometry(wire,36,.012,10,false),new T.MeshStandardMaterial({color:0xb9b9b6,metalness:.32,roughness:.34})))
for(let x of [-1.152,-.537])for(let y of [.765,1.634]){
 screw(x,y,-.515,.044,pcb,0x9f9c95)
 let ring=new T.Mesh(new T.TorusGeometry(.043,.006,8,24),new T.MeshStandardMaterial({color:0xd5d5cd}));ring.position.set(x,y,-.487);pcb.add(ring)
}
const detailMeshes=[];
function loadTex(file){
 const tex=location.protocol==='file:'?new T.Texture():new T.TextureLoader().load(file,t=>{
  t.colorSpace=T.SRGBColorSpace;t.anisotropy=4;
  for(const [m,src] of detailMeshes)if(src===t)m.visible=true;
 });
 return tex;
}
const ref=loadTex('texture3.webp'),wide=loadTex('texture2.webp');
function detail(x,y,z,w,h,u,v,W,H,src=ref){
const geo=new T.PlaneGeometry(w,h),uv=geo.attributes.uv,sw=src===ref?864:954,sh=src===ref?1152:1072;
for(let i=0;i<4;i++)uv.setXY(i,(u+W*uv.getX(i))/sw,1-(v+H*(1-uv.getY(i)))/sh);
src.colorSpace=T.SRGBColorSpace;src.anisotropy=4;
const m=new T.Mesh(geo,new T.MeshBasicMaterial({map:src}));m.position.set(x,y,z);m.visible=false;detailMeshes.push([m,src]);pcb.add(m)}
detail(-.61,-.45,-.729,2.85,1.42,259,516,336,194,wide)
detail(-.84,1.16,-.73,1.44,1.56,215,350,431,522)
detail(-1.78,1.31,-.187,.46,1.55,212,221,78,222,wide)
detail(-.86,1.91,-.378,1.21,.347,208,193,395,173)
detail(.221,1.24,-.529,.546,1.515,653,266,178,726)
detail(.32,-.52,-.496,.732,.747,476,535,87,112,wide)
for(let y of [-.11])detail(-1.06,y,-.6,1.48,.28,64,886,506,113)

detail(-.844,1.644,-.55,.818,.185,327,434,226,71)
detail(-.844,.756,-.55,.818,.185,327,720,226,74)
for(let j=0;j<2;j++)detail(-.844+(j?1:-1)*.351,1.2,-.55,.117,.716,j?516:327,505,34,215)
block(-.844,1.2,.577,.725,0x103c43,-.511,.075,chip)
for(let i of [-1,1])for(let j of [-1,1])for(let n=0;n<5;n++)
block(-.844+i*.261,1.2+j*(.08+n*.021),.019,.011,0xbba573,-.463,.007,chip)

for(const sign of [-1,1]){
for(let i=0;i<22;i++){
const x=-.844+(i-10.5)*.019;
block(x,1.2+sign*.354,.009,.007,i%4?0x957743:0xe3c995,-.47,.009,chip)}
for(let row of [-1,1])for(let i=0;i<6;i++){
const x=-.844+sign*.267,y=1.2+row*(.203+i*.021);
block(x,y,.026,.014,0x182125,-.467,.014,chip);
for(let end of [-1,1])block(x+end*.011,y,.005,.013,0xcdb77b,-.459,.004,chip)
}}
const path=new T.Shape();
path.moveTo(-.195,.336);path.lineTo(.195,.336);path.quadraticCurveTo(.233,.336,.233,.298);
path.lineTo(.233,.13);path.lineTo(.252,.102);path.lineTo(.252,.055);path.lineTo(.228,.026);path.lineTo(.228,-.026);path.lineTo(.252,-.055);path.lineTo(.252,-.102);path.lineTo(.233,-.13);path.lineTo(.233,-.298);path.quadraticCurveTo(.233,-.336,.195,-.336);
path.lineTo(-.195,-.336);path.quadraticCurveTo(-.233,-.336,-.233,-.298);
path.lineTo(-.233,-.13);path.lineTo(-.252,-.102);path.lineTo(-.252,-.055);path.lineTo(-.228,-.026);path.lineTo(-.228,.026);path.lineTo(-.252,.055);path.lineTo(-.252,.102);path.lineTo(-.233,.13);path.lineTo(-.233,.298);path.quadraticCurveTo(-.233,.336,-.195,.336);path.closePath()
let flange=new T.Mesh(new T.ExtrudeGeometry(path,{depth:.016,bevelThickness:.004,bevelSize:.004,bevelSegments:4}),new T.MeshStandardMaterial({color:0x808581,roughness:.31,metalness:.55}));flange.scale.set(1.03,1.025,1);flange.position.set(-.844,1.2,-.477);chip.add(flange);let lid=new T.Mesh(new T.ExtrudeGeometry(path,{depth:.055,bevelSegments:7,bevelThickness:.009,bevelSize:.010}),new T.MeshStandardMaterial({color:0xcccac3,metalness:.36,roughness:.38}));lid.position.set(-.844,1.2,-.474);chip.add(lid)
const ink=document.createElement('canvas');ink.width=1024;ink.height=1365;
const ctx=ink.getContext('2d'),map=new T.CanvasTexture(ink);map.anisotropy=8;map.colorSpace=T.SRGBColorSpace;
const face=new T.ShapeGeometry(path),uv=face.attributes.uv;
for(let i=0;i<uv.count;i++)uv.setXY(i,uv.getX(i)/.504+.5,uv.getY(i)/.672+.5)
const label=new T.Mesh(face,new T.MeshStandardMaterial({map,roughness:.42,metalness:.28}));label.position.set(-.844,1.2,-.409);chip.add(label)
function engrave(name){
let grad=ctx.createLinearGradient(15,120,1060,1040);
['#9b9f9e','#e9e8e0','#d1cfc6','#dedfd9','#a2a59f'].forEach((c,i)=>grad.addColorStop(i/4,c));ctx.fillStyle=grad;ctx.fillRect(0,0,1024,1365);
let seed=782;const rand=()=>((seed=Math.imul(seed,1664525)+1013904223>>>0)/4294967296);
for(let y=0;y<1365;y++){ctx.fillStyle='rgba(18,22,24,'+rand()*.052+')';ctx.fillRect(0,y,1024,1)}
for(let n=0;n<30000;n++){ctx.fillStyle=n%2?'#ffffff10':'#221e1710';ctx.fillRect(rand()*1024,rand()*1365,1+rand()*26,1)}
for(const [d,col] of [[2,'#ffffffaa'],[0,'#414341']]){
ctx.fillStyle=col;ctx.font='bold 75px Arial';ctx.fillText('INTEL® CORE™ '+(name.match(/i[3579]/i)?.[0] || '').toUpperCase(),151,379+d,722);
ctx.font='bold 78px Arial';ctx.fillText(name,151,492+d,722);
ctx.font='46px monospace';ctx.fillText('LGA1700',153,606+d);ctx.font='35px monospace';ctx.fillText('DESKTOP PROCESSOR',153,680+d)
}
ctx.fillStyle='#575951';
for(let i=0;i<2;i++){let x=154+52*i,y=187+53*i,r=66-32*i;ctx.fillRect(x,y,r,5);ctx.fillRect(x,y,5,r);ctx.fillRect(x+r,y,5,r+5);ctx.fillRect(x,y+r,r,5)}
for(let i=0;i<24;i++)for(let j=0;j<14;j++)if(!i||j===13||rand()>.54)ctx.fillRect(155+i*8,758+j*8,7,7)
ctx.fillStyle='#968053';for(let i=0;i<85;i++){ctx.fillRect(110,1254-i,4,1);ctx.fillRect(110+i,1170+i,4,1)}ctx.fillRect(110,1254,88,4)
map.needsUpdate=true}


return engrave;
}
