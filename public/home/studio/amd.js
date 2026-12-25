function createAMDSocket() {
block(-.844,1.2,.922,.93,0x9c9da0);block(-.844,1.2,.797,.796,hole,-.614,.054)

const pins=new T.InstancedMesh(new T.BoxGeometry(.009,.012,.009),new T.MeshStandardMaterial({color:0xb59a64,metalness:.35,roughness:.4}),1600);
let pinCount=0;
for(let i=0;i<40;i++)for(let j=0;j<40;j++){
 if(i>12&&i<27&&j>11&&j<28)continue;
 pins.setMatrixAt(pinCount++,new T.Matrix4().makeRotationZ(i<20?.43:-.43).setPosition(-.844+(i-19.5)*.017,1.2+(j-19.5)*.016,-.58))
}
pins.count=pinCount;pcb.add(pins)
block(-.844,1.2,.21,.232,0x222324,-.58,.012)
for(let i=0;i<4;i++)for(let j=0;j<5;j++)block(-.912+i*.045,1.11+j*.044,.029,.025,0x434240,-.565,.01)
arm.position.set(-.348,1.644,-.519);
const wire=new T.CatmullRomCurve3([[0,0],[.026,-.055],[.012,-.14],[.012,-.779],[-.007,-.863],[-.066,-.875]].map(([x,y])=>new T.Vector3(x,y,0)),false,'centripetal');
arm.add(new T.Mesh(new T.TubeGeometry(wire,36,.012,10,false),new T.MeshStandardMaterial({color:0xb9b9b6,metalness:.32,roughness:.34})))
for(let x of [-1.222,-.463])for(let y of [.796,1.603]){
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
const ref=loadTex('texture1.webp'),wide=loadTex('texture2.webp');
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
detail(-.844,1.61,-.55,.95,.14,324,435,242,70)
detail(-.844,.782,-.55,.95,.15,324,712,242,80)
for(let j=0;j<2;j++)detail(-.844+(j?1:-1)*.424,1.2,-.55,.109,.7,j?522:325,505,33,206)
for(let j=0;j<7;j++){let m=put(-1.41,1.57-j*.113,-.62,.047,.18,.047,0x47484b,pcb,cyl);m.rotation.x=Math.PI/2;detail(-1.41,1.57-j*.113,-.523,.091,.091,241,485,24,24)}
block(-.844,1.2,.728,.688,0x17393a,-.511,.075,chip)

for(let i of [-1,1])for(let j of [-1,1])for(let n=0;n<5;n++){
 const p=i*(.068+.03*n);
 for(let [x,y] of [[p,.302*j],[.309*j,p]]){
 block(-.844+x,1.2+y,.021,.023,0x151d1b,-.459,.018,chip);
 block(-.844+x,1.2+y,.013,.015,0xb09a63,-.447,.006,chip)
 }}
const path=new T.Shape();
for(let i=0;i<4;i++)for(let [u,v] of [[-.313,.313],[-.211,.313],[-.211,.253],[-.038,.253],[-.038,.313],[.038,.313],[.038,.253],[.211,.253],[.211,.313],[.313,.313]]){
for(let j=0;j<i;j++) [u,v]=[v,-u];if(!i&&u===-.313)path.moveTo(u,v);else path.lineTo(u,v)}
path.closePath()
let lid=new T.Mesh(new T.ExtrudeGeometry(path,{depth:.055,bevelSegments:3,bevelThickness:.009,bevelSize:.009}),new T.MeshStandardMaterial({color:0xcccac3,metalness:.36,roughness:.38}));lid.position.set(-.844,1.2,-.474);chip.add(lid)
const ink=document.createElement('canvas');ink.width=1024;ink.height=1024;
const ctx=ink.getContext('2d'),map=new T.CanvasTexture(ink);map.anisotropy=8;map.colorSpace=T.SRGBColorSpace;
const face=new T.ShapeGeometry(path),uv=face.attributes.uv;
for(let i=0;i<uv.count;i++)uv.setXY(i,uv.getX(i)/.626+.5,uv.getY(i)/.626+.5)
const label=new T.Mesh(face,new T.MeshStandardMaterial({map,roughness:.49,metalness:.22}));label.position.set(-.844,1.2,-.409);chip.add(label)
function engrave(name){
let grad=ctx.createLinearGradient(0,0,850,1000);['#aaa89e','#efede3','#c9c6bd','#e1dfd5','#aba99f'].forEach((c,i)=>grad.addColorStop(i/4,c));ctx.fillStyle=grad;ctx.fillRect(0,0,1024,1024);
for(let y=0;y<1024;y++){ctx.fillStyle='rgba(30,25,20,'+(.065*Math.random())+')';ctx.fillRect(0,y,1024,1)}

ctx.fillStyle='#474540';ctx.font='900 77px Arial';ctx.fillText('AMD',172,250);
ctx.font='900 139px Arial';ctx.fillText('RYZEN',166,388);
ctx.font='bold 61px Arial';ctx.fillText(name,170,502,687);
ctx.fillStyle='#716c61';ctx.fillRect(174,545,667,3);
for(let i=0;i<19;i++)for(let j=0;j<19;j++)if(i===0||j===18||(i*53+j*37+i*j*7)%17<8)ctx.fillRect(174+i*9,599+j*9,8,8)
ctx.font='bold 38px monospace';ctx.fillText('SOCKET AM5',382,646);ctx.font='31px monospace';ctx.fillText('AMD RYZEN',382,702);ctx.fillText('DESKTOP CPU',382,752);
ctx.fillStyle='#b79848';for(let i=0;i<62;i++)ctx.fillRect(29,30+i,62-i,1)
map.needsUpdate=true}


return engrave;
}
