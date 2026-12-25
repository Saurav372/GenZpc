
const scene=new THREE.Scene(),T=THREE,glass=new T.Group(),caseBody=new T.Group();scene.add(caseBody,glass)
const black=0x101115,metal=0x383a40,rim=0x515359,hole=0x08090c,gold=0xffdb22;
const cube=new T.BoxGeometry(),cyl=new T.CylinderGeometry(1,1,1,20),mats={};
function put(x,y,z,w,h,d,c=metal,parent=caseBody,geo=cube){
 let m=new T.Mesh(geo,mats[c]??=new T.MeshStandardMaterial({color:c,roughness:.53,metalness:.16}));m.scale.set(w,h,d);m.position.set(x,y,z);parent.add(m);return m}
function screw(x,y,z,r=.035,parent=caseBody,c=black){let m=put(x,y,z,r,.052,r,c,parent,cyl);m.rotation.x=Math.PI/2;put(x,y,z+.027,r*.95,r*.21,.004,rim,parent).rotation.z=.7}
const brandMap=new T.TextureLoader().load(document.getElementById('brand').src);
brandMap.colorSpace=T.SRGBColorSpace;brandMap.repeat.set(.9,300/900);brandMap.offset.set(90/1600,338/900);brandMap.anisotropy=4;
const badgeMat=new T.MeshBasicMaterial({map:brandMap});function logo(x,y,z,s,front=false){
let g=new T.Group();g.position.set(x,y,z);g.rotation.y=front?Math.PI/2:0;caseBody.add(g);g.scale.setScalar(s);
put(0,0,0,1.04,.225,.022,black,g);
let badge=new T.Mesh(new T.PlaneGeometry(1.04,.21667),badgeMat);badge.position.z=.012;g.add(badge)}

function grille(parent,name,x,y,z,rotation,w,h,n,m,border,bar,rail,depth,color){
 const g=new T.Group();g.name=name;g.position.set(x,y,z);g.rotation.set(...rotation);parent.add(g)
 const mesh=new T.InstancedMesh(cube,new T.MeshStandardMaterial({color,metalness:.22,roughness:.55}),4+n-1+(m-1)*n)
 let count=0
 function strip(X,Y,W,H){mesh.setMatrixAt(count++,new T.Matrix4().makeScale(W,H,depth).setPosition(X,Y,0))}
 const W=w-2*border,H=h-2*border,dx=(W+bar)/n,dy=(H+rail)/m
 for(let k of [-1,1]){strip(k*(w-border)/2,0,border,h);strip(0,k*(h-border)/2,W,border)}
 for(let i=0;i<n;i++){
 let left=-W/2+i*dx
 if(i)strip(left-bar/2,0,bar,H)
 for(let j=1;j<m;j++)strip(left+(dx-bar)/2,-H/2+j*dy-rail/2,dx-bar,rail)
 }
 mesh.count=count;g.add(mesh)
}
put(0,2.48,0,4.46,.105,2.26)
grille(caseBody,'PSU floor',-1.12,-2.48,0,[-Math.PI/2,0,0],2.22,2.26,19,17,.18,.039,.039,.049,0x32353a)
put(1.11,-2.48,0,2.24,.105,2.26)
for(let x of [-2.17,2.17])for(let z of [-1.07,1.07]){put(x,0,z,.115,4.88,.11);put(x*.89,-2.6,z*.83,.32,.16,.26,black)}
put(0,0,-1.094,4.26,4.87,.055,0x292c32)
put(-.08,.55,-.94,4.09,3.74,.08,0x292d34)
for(let [x,y,w,h] of [[-.52,1.13,1.99,1.4],[1.58,1.16,.25,.84],[1.58,-.6,.25,.81],[-1.19,-.91,.58,.16],[-.31,-.91,.58,.16],[.55,-.91,.58,.16]]){
 put(x,y,-.893,w+.06,h+.06,.025,rim);put(x,y,-.875,w,h,.02,h>1?0x181b21:hole)}
for(let x of [-1.86,.66,1.21])for(let y of [-1.13,.12,2.06])screw(x,y,-.84,.032,caseBody,0xa18038)
for(let x of [-1.7,.96])for(let y of [-.58,.48,1.77])put(x,y,-.87,.065,.23,.032,black)
logo(-.46,2.22,-.838,1)

grille(caseBody,'Shroud',0,-1.31,0,[-Math.PI/2,0,0],4.36,2.18,14,16,.16,.045,.053,.033,0x42454a);
put(0,-1.31,0,.104,.043,1.93,metal);
put(.97,-1.88,1.04,2.41,1.1,.09)
for(let i=0;i<19;i++)put(.12+i*.068,-1.9,1.09,.032,.58,.012,hole)
logo(1.1,-1.89,1.114,.91)
const rear=new T.Group();rear.rotation.y=-Math.PI/2;rear.position.x=-2.17;caseBody.add(rear);
function sub(){let m=new T.Group();rear.add(m);return m}
const board=sub(),gpu=sub(),psu=sub(),covers=sub();board.visible=gpu.visible=psu.visible=false;
function plate(x,y,w,h,c=metal,z=.02,g=rear,d=.045){return put(x,y,z,w,h,d,c,g)}
const edge=0x64676d,grey=0x454950;
for(let x of [-.923,.923])plate(x,0,.21,4.88,grey);
for(let [y,h] of [[2.31,.26],[.423,.095],[-1.305,.19],[-2.365,.15]])plate(0,y,1.65,h,grey);
plate(-.252,1.325,.1,1.72,grey)
for(let x of [-.808,-.303])plate(x,1.325,.028,1.735,edge,.05)
for(let x of [-.76,.76])plate(x,-1.847,.127,.9,grey)
for(let y of [1.325,-1.85])for(let x of [-.976,.976])screw(x,y,.065,.04,rear)
for(let x of [-.83,0,.83])for(let y of [-2.398,2.398])screw(x,y,.062,.024,rear)
grille(rear,'Rear exhaust',.306,1.325,.042,[0,0,0],1.035,1.72,5,19,.051,.033,.032,.032,0x565a61)
for(let x of [-.076,.693])for(let y of [.673,1.982]){plate(x,y,.071,.21,black,.089);plate(x,y,.04,.178,hole,.116)}
for(let i=0;i<7;i++){let y=.254-i*.222,g=i<2?covers:rear;grille(g,'PCI '+i,-.21,y,.04,[0,0,0],1.18,.207,26,1,.039,.018,.014,.028,grey);screw(.5,y,.157,.03,rear)}
plate(.609,-.429,.443,1.66,grey);plate(.52,-.426,.205,1.626,black,.106,rear,.085);screw(.69,-.42,.125,.048,rear)
for(let x of [-.945,.945])plate(x,-.16,.046,.955,black,.089)
plate(-.551,1.326,.508,1.72,0x262930,.01,board)
for(let j=0;j<4;j++)for(let x of [-.665,-.449]){let y=1.99-j*.22;plate(x,y,.161,.107,edge,.057,board);plate(x,y,.138,.084,hole,.083,board);plate(x,y,.112,.027,[black,0x2286c8,0xc04035,0x2387bb][j],.108,board)}
plate(-.554,1.08,.235,.207,edge,.058,board);plate(-.554,1.08,.204,.178,hole,.085,board)
for(let j=0;j<3;j++)screw(-.697+j*.146,.72,.072,.051,board,[0x3993da,0x66b792,0xe78290][j])
plate(-.21,.144,1.18,.43,edge,.044,gpu)
for(let j=0;j<4;j++){let x=-.625+j*.275;plate(x,.238,.224,.111,black,.076,gpu);plate(x,.24,.157,.018,j===0?gold:rim,.103,gpu)}
for(let j=0;j<18;j++)plate(-.717+j*.06,.047,.03,.111,hole,.076,gpu)
plate(0,-1.845,1.425,.898,black,.018,psu)
for(let j=0;j<10;j++)for(let i=0;i<11;i++)plate(-.64+i*.071+(j%2)*.027,-2.19+j*.077,.045,.049,rim,.048,psu,.012)
plate(.437,-1.985,.394,.254,hole,.064,psu);for(let j=-1;j<=1;j++)plate(.437+j*.097,j?-2.012:-1.942,.025,.079,edge,.095,psu)
plate(.44,-1.633,.223,.184,grey,.067,psu);plate(.44,-1.633,.175,.147,hole,.094,psu);plate(.44,-1.61,.012,.043,0xffffff,.12,psu)
grille(caseBody,'Front intake',2.13,0,0,[0,Math.PI/2,0],2.16,4.85,8,44,.145,.038,.033,.032,grey)
for(let y of [-1.44,0,1.44])for(let offset of [-.66,.66])for(let z of [-.68,.68]){const mount=put(2.10,y+offset,z,.044,.058,.044,black,caseBody,cyl);mount.rotation.z=Math.PI/2}

for(let j=0;j<40;j++){let z=-.97+j*.05;put(2.234,0,z,.126,4.57,.024,0x25272b);put(2.298,0,z,.006,4.56,.009,rim)}
for(let z of [-1.07,1.07])put(2.26,0,z,.15,5.06,.105)
for(let y of [-2.455,2.455])put(2.26,y,0,.15,.15,2.08)
logo(2.32,2.03,.59,.59,true)
put(-.25,2.539,0,3.14,.014,1.69,hole)
for(let j=0;j<58;j++)put(-1.79+j*.054,2.55,0,.015,.011,1.68,metal)
for(let j=0;j<31;j++)put(-.25,2.549,-.81+j*.054,3.12,.01,.013,metal)
put(1.93,2.556,.77,.092,.024,.092,gold,caseBody,cyl)
for(let z of [.42,.13])put(1.93,2.544,z,.17,.02,.068,hole)
let panel=put(0,.56,1.146,4.34,3.72,.025,0xadc9df,glass);panel.material.transparent=true;panel.material.opacity=.105;panel.material.depthWrite=false
for(let x of [-2.09,2.09]){for(let y of [-1.19,2.31])screw(x,y,1.19,.066,glass);put(x*1.035,.56,1.15,.018,3.72,.02,rim,glass)}
for(let y of [-1.29,2.41])put(0,y,1.15,4.35,.019,.02,rim,glass)
const pcb=new T.Group(),chip=new T.Group(),arm=new T.Group();caseBody.add(pcb);pcb.add(chip,arm);
const block=(x,y,w,h,col=black,z=-.68,d=.09,g=pcb)=>put(x,y,z,w,h,d,col,g)
block(-.61,.45,2.86,3.28,0x191d21,-.77,.06)
for(let j=0;j<32;j++)block(-1.96+j*.086,.4,.008,3.04,0x373c40,-.733,.006)
for(let x of [-1.95,.7,-.19])for(let y of [-1.08,.03,1.99])screw(x,y,-.68,.032,pcb,edge)
block(-1.78,1.32,.46,1.54,grey,-.49,.48)
for(let j=0;j<16;j++)block(-1.98+j*.027,1.29,.012,1.36,black,-.24)
block(-.86,1.91,1.19,.27,grey,-.55,.24)
for(let i=0;i<15;i++)block(-1.4+i*.074,1.91,.028,.26,metal,-.406)
for(let i=0;i<4;i++){let x=.015+i*.138;block(x,1.24,.106,1.5,grey,-.65,.16);block(x,1.24,.05,1.39,hole,-.56,.015);for(let y of [.515,1.96])block(x,y,.093,.065,edge,-.55)}
for(let y of [.23,-.43,-.91]){block(-1.03,y,1.69,.104,0x909597);block(-1.03,y,1.57,.043,hole,-.625,.025)}
for(let y of [-.11]){block(-1.06,y,1.47,.267,metal);block(-1.06,y,1.26,.024,rim,-.623)}
block(.32,-.52,.72,.73,grey,-.63,.18)
for(let i=0;i<11;i++)block(.05+i*.053,-.52,.017,.59,black,-.52)
block(.675,1.23,.14,.845,black,-.6,.25)
for(let i=0;i<12;i++)for(let x of [.644,.705])block(x,.86+i*.066,.038,.042,rim,-.47,.013)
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
const ref=new T.TextureLoader().load('texture3.webp'),wide=new T.TextureLoader().load('texture2.webp');
function detail(x,y,z,w,h,u,v,W,H,src=ref){
const geo=new T.PlaneGeometry(w,h),uv=geo.attributes.uv,sw=src===ref?864:954,sh=src===ref?1152:1072;
for(let i=0;i<4;i++)uv.setXY(i,(u+W*uv.getX(i))/sw,1-(v+H*(1-uv.getY(i)))/sh);
src.colorSpace=T.SRGBColorSpace;src.anisotropy=4;
const m=new T.Mesh(geo,new T.MeshBasicMaterial({map:src}));m.position.set(x,y,z);pcb.add(m)}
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

function view(t){
 let a=.57+t*Math.PI*2,tilt=.27+.13*Math.sin(4*Math.PI*t);
 let lift=Math.sin(Math.PI*Math.min(1,Math.max(0,(t-.76)/.24)))**2;
 return [a,tilt,1+.19*lift,lift]}
const $=id=>document.getElementById(id),cam=new T.PerspectiveCamera(30,1,.1,100),ren=new T.WebGLRenderer({alpha:true,antialias:true});
document.body.append(ren.domElement);ren.setPixelRatio(Math.min(innerWidth<821?1.25:1.65,devicePixelRatio));scene.add(new T.HemisphereLight(0xffffff,0x999aaa,1.65))
for(let [x,y,z,i] of [[-4,7,4,2.2],[5,2,2,1.2],[1,6,-5,2]]){let l=new T.DirectionalLight(0xffffff,i);l.position.set(x,y,z);scene.add(l)}
let a=.88,b=.14,z=1,goal=[a,b,z],opening=false,spin=false,drag,last=0;
let supplyView=false;let nvActive=false;let inspect=false;let action=null,installed=false,selected=true,focus=0;
const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
function sync(){
pcb.visible=selected||installed||!!$("disk").value||Number($('memory').value)>0;board.visible=selected;chip.visible=installed;arm.rotation.x=0;
$('mb').textContent=selected?'Remove board':'Install board';$('mb').setAttribute('aria-pressed',selected);
$('cpu').textContent=installed?'Remove CPU':'Install CPU';$('cpu').setAttribute('aria-pressed',installed);
$('info').textContent='Illustrative preview';}
function stopAction(){supplyView=false;nvActive=false;ramView=false;inspect=false;action=null;chip.position.z=pcb.position.z=board.position.x=0;panel.visible=true;sync()}
function install(cpu){
let saved=inspect?[.47,.19,1]:action?.saved||[...goal];stopAction();goal=saved;pause();if(cpu)installed=!installed;else selected=!selected;sync();
if(reduced||!(cpu?installed:selected))return;
action={cpu,start:performance.now(),saved};goal=[.08,.07,cpu?4.6:1.32];panel.visible=false}

function choose(){if(!$('pick').value){if(installed)install(true);return}engrave('Intel '+$('pick').value);installed=false;install(true)}
$('pick').onchange=choose;
$('cpu').onclick=()=>{if(installed){$('pick').value='';install(true)}else{$('pick').value='Core i7-14700K';choose()}};
$('inspect').onclick=()=>{if(!pcb.visible){selected=true;sync()}go(.025,.018,Math.min(7.9,6.2+cam.aspect*1.7));inspect=true;panel.visible=false};
$('mb').onclick=()=>install(false);sync()
function motion(now,k){
let target=inspect?1:0;
if(action){let {cpu,start,saved}=action,t=Math.max(0,(now-start)/(cpu?1060:740)),ease=x=>{x=Math.min(1,Math.max(0,x));return x*x*(3-2*x)};
if(cpu){target=1;chip.position.z=1.7*(1-ease((t-.21)/.46));arm.rotation.x=-.48*ease(t/.18)*(1-ease((t-.67)/.18))}
else{pcb.position.z=1.96*(1-ease(t*1.5));board.position.x=pcb.position.z}
if(t>=1){goal=saved;stopAction();target=0}}
if(inspect)panel.visible=false;focus+=(target-focus)*k}
function size(){let w=innerWidth>820?innerWidth-352:innerWidth,h=innerWidth>820?innerHeight:innerHeight*.54;ren.setSize(w,h);cam.aspect=w/h;cam.updateProjectionMatrix()}onresize=size;size()
function pause(v=true){spin=!v;$('play').textContent=spin?'Pause':'Orbit'}pause(!spin)
$('play').onclick=()=>pause(spin)
function go(x,y,s){if(window.readyExtra){reveal=0;refreshExtras()}stopAction();pause();goal=[a+Math.atan2(Math.sin(x-a),Math.cos(x-a)),y,s]}
$('front').onclick=()=>go(Math.PI/2,.04,1.09);$('side').onclick=()=>go(0,.02,1.08);$('roof').onclick=()=>go(.2,1.48,1.22)
$('vent').onclick=()=>go(-.96,.37,1.14);$('exhaust').onclick=()=>go(.99,.38,1.14);$('back').onclick=()=>go(-Math.PI/2,.04,1);
function panelState(v){opening=v;$('open').textContent=v?'Close glass':'Open glass'}
$('open').onclick=()=>{panelState(!opening);go(.52,.19,opening?.82:1)}
$('reset').onclick=()=>{panelState(false);go(.57,.27,1)}
let c=ren.domElement;c.onpointerdown=e=>{stopAction();pause();drag=[e.clientX,e.clientY,a,b];c.setPointerCapture(e.pointerId)};c.onlostpointercapture=()=>drag=null;c.onpointermove=e=>{if(drag)goal=[drag[2]-(e.clientX-drag[0])*.009,Math.max(-.6,Math.min(1.54,drag[3]+(e.clientY-drag[1])*.008)),z]};c.onwheel=e=>{e.preventDefault();goal[2]=Math.min(7,Math.max(.65,goal[2]*Math.exp(-e.deltaY*.001)))}
$('pick').value='Core i7-14700K';engrave('Intel '+$('pick').value);installed=true;sync();const coolers=[],rotors=[];
function group(parent,x=0,y=0,z=0){const obj=new T.Group();parent.add(obj);obj.position.set(x,y,z);return obj}
function pipe(parent,points,r,color){
 const curve=new T.CatmullRomCurve3(points.map(v=>new T.Vector3(...v)));
 const hose=new T.Mesh(new T.TubeGeometry(curve,56,r,12,false),new T.MeshStandardMaterial({color,roughness:.53}));parent.add(hose)
}
function blower(parent,x,y,z,top){
 const shell=group(parent,x,y,z);if(top)shell.rotation.x=Math.PI/2;else shell.rotation.y=Math.PI/2;
 const rotor=group(shell);rotors.push([parent,rotor]);
 const contour=new T.Shape();contour.moveTo(-.56,-.56);contour.lineTo(.56,-.56);contour.lineTo(.56,.56);contour.lineTo(-.56,.56);contour.closePath();
 let cut=new T.Path();cut.absarc(0,0,.527,0,2*Math.PI,true);contour.holes.push(cut);
 let frameMesh=new T.Mesh(new T.ExtrudeGeometry(contour,{depth:.14,bevelThickness:.009,bevelSize:.008,bevelSegments:2}),new T.MeshStandardMaterial({color:0x22252a}));frameMesh.position.z=-.07;shell.add(frameMesh);
 for(let i of [-1,1])for(let j of [-1,1])screw(.49*i,.49*j,.073,.04,shell)
 for(let i=0;i<4;i++){let strut=group(shell);strut.rotation.z=i*Math.PI/2+.785;put(.32,0,-.07,.48,.044,.027,black,strut)}
 const blade=new T.Shape();blade.moveTo(.123,-.07);blade.bezierCurveTo(.28,-.21,.47,-.16,.5,-.08);blade.quadraticCurveTo(.51,.02,.472,.166);blade.bezierCurveTo(.36,.005,.21,.012,.125,.054);blade.closePath();
 let geo=new T.ExtrudeGeometry(blade,{depth:.014,bevelSize:.004,bevelThickness:.004,bevelSegments:2}),mat=new T.MeshStandardMaterial({color:0x393d44,roughness:.44})
 for(let i=0;i<9;i++){let m=new T.Mesh(geo,mat);m.rotation.order='ZXY';m.rotation.z=i*2*Math.PI/9;m.rotation.x=.29;rotor.add(m)}
 let hub=put(0,0,0,.176,.16,.176,black,rotor,cyl);hub.rotation.x=Math.PI/2;
 let cap=put(0,0,.084,.142,.011,.142,metal,rotor,cyl);cap.rotation.x=Math.PI/2
}
for(let n=1;n<=3;n++){
 const g=group(caseBody);coolers.push(g);g.visible=false
 put(-.844,1.2,-.34,.59,.58,.123,rim,g)
 if(n===1){
 for(let j=0;j<38;j++)put(-.89,1.2,-.176+j*.028,.595,1.19,.015,j%2?0x3d4046:0x303339,g)
 put(-.89,1.2,.881,.61,1.19,.035,0x282a2f,g)
 for(let i of [-1,1])for(let j of [-1,1])for(let k of [.22,.442]){
 let x=-.89+i*.172,y=1.2+j*k;
 pipe(g,[[-.85+i*.102,1.2+j*.1,-.295],[x,y,-.247],[x,y,.01],[x,y,.91]],.032,0x676361)
 screw(x,y,.918,.042,g)}
 blower(g,-.49,1.2,.308,false)
 }else{
 const length=n*1.16+.22,mid=n===2?-.37:0,right=mid+length/2;
 put(mid,2.30,.268,length,.223,1.16,black,g)
 put(mid,2.305,.859,length-.06,.18,.028,metal,g)
 for(let j=0;j<Math.floor(length/.043);j++)put(mid-length/2+.03+j*.043,2.182,.268,.018,.022,1.08,rim,g)
 let plaque=new T.Mesh(new T.PlaneGeometry(.86,.169),badgeMat);plaque.position.set(mid,2.30,.877);g.add(plaque)
 for(let j=0;j<n;j++)blower(g,mid+(j-(n-1)/2)*1.16,2.08,.268,true)
 for(let i of [-1,1])for(let j of [-1,1]){put(-.844+.334*i,1.2+.325*j,-.248,.126,.126,.19,metal,g);screw(-.844+.334*i,1.2+.325*j,-.133,.048,g)}
 for(let [r,depth,col] of [[.372,.342,black],[.349,.373,rim],[.325,.39,0x23262c]]){
 let pump=put(-.844,1.2,-.089,r,depth,r,col,g,new T.CylinderGeometry(1,1,1,8));pump.rotation.order='ZXY';pump.rotation.x=Math.PI/2;pump.rotation.z=Math.PI/8}
 for(let i=0;i<2;i++){
 let y=1.22+i*.135,end=right-.048;
 put(-.452,y,-.06,.165,.113,.111,metal,g)
 pipe(g,[[-.42,y,-.065],[-.308,y-.103,.124],[-.29,.745+i*.12,.39+i*.11],[.085,.556+i*.12,.56+i*.128],[end-.14,1.29,.46+i*.27],[end,1.87,.32+i*.36],[end,2.212,.32+i*.36]],.048,0x191b20)
 put(end,2.16,.32+i*.36,.046,.137,.046,metal,g,cyl)
 }
 }}
let cooling=1,changeTime=-5000;
function setCool(n){
 go(n===1?.88:.29,n===1?.14:-.19,1.18);cooling=n;refreshExtras();changeTime=performance.now();
 for(let j=0;j<4;j++)$('cool'+j).setAttribute('aria-pressed',j===n)
}
for(let j=0;j<4;j++)$('cool'+j).onclick=()=>setCool(j);
function coolFrame(now,dt){
 const t=reduced?1:Math.min(1,Math.max(0,(now-changeTime)/460))
 coolers.forEach((g,j)=>{g.visible=cooling===j+1&&!inspect&&!action;g.position.z=.65*(1-t)**3})
 if(!reduced)for(let [g,m] of rotors)if(g.visible)m.rotation.z-=dt*3.2
 if(t<1)panel.visible=false;else if(!inspect&&!action)panel.visible=true
}
$('cool1').setAttribute('aria-pressed','true')

let ramView=false,ramFocus=0,ramReturn=0;
const modules=[],leds=[];
for(let i=0;i<4;i++){
 const stick=group(pcb,.015+.138*i,1.24,0);modules.push(stick);stick.name=['A1','A2','B1','B2'][i];
 const bar=(x,y,z,w,h,d,col)=>put(x,y,z,w,h,d,col,stick);
 bar(0,0,-.384,.033,1.34,.368,0x121a1c)
 for(let k of [-1,1]){
 bar(k*.032,0,-.329,.037,1.34,.312,0x262932);
 bar(k*.053,0,-.33,.009,.52,.198,0x111319);
 for(let j=0;j<6;j++)for(let end of [-1,1])bar(k*.052,end*(.32+j*.055),-.317,.011,.022,.261,0x52565d).rotation.x=.32*end;
 bar(0,k*.663,-.32,.108,.043,.324,black)
 let badge=new T.Mesh(new T.PlaneGeometry(.412,.086),badgeMat);badge.position.set(k*.059,0,-.312);badge.rotation.y=k*Math.PI/2;badge.rotateZ(Math.PI/2);stick.add(badge)
 }
 bar(0,0,-.163,.113,1.34,.047,0x101116)
 for(let j=0;j<20;j++){
 let m=bar(0,(j-9.5)*.063,-.127,.085,.0635,.035,0xfefefe);
 m.material=new T.MeshBasicMaterial();leds.push([m.material,j,i])
 }
 for(let side of [-1,1])bar(0,.635*side,-.135,.11,.065,.066,metal)
}
function ramUpdate(){
 const n=Number($('memory').value);
 modules.forEach((m,i)=>{let on=n===4||n===2&&i%2===1||n===1&&i===1;m.visible=on;m.position.z=on&&!reduced?.75:0})
 if(n&&!pcb.visible){selected=true;sync()}
 go(.28,.09,2.55);ramView=true;ramReturn=performance.now()+960;
}
$('memory').onchange=ramUpdate;
$('ramInspect').onclick=()=>{if(!pcb.visible){selected=true;sync()}go(.39,.035,3.38);ramView=true;ramReturn=0}
function ramFrame(now,k){
 if(ramView&&ramReturn&&now>=ramReturn)go(.47,.19,1)
 ramFocus+=((ramView?1:0)-ramFocus)*k;
 for(const m of modules)m.position.z*=1-k;
 if(ramView)panel.visible=false;
 for(const [mat,j,i] of leds){
 if($('led').value==='RGB')mat.color.setHSL((j*.026+i*.08+(reduced?0:now*.00009))%1,.88,.65)
 else mat.color.setHex($('led').value==='Gold'?0xffdf14:0x343840)
 }
}
$('memory').value='2';$('led').value='Gold';modules.forEach((m,i)=>m.visible=i%2===1)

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

let nvFocus=0,nvStart=null;
const bay=group(pcb,-1.06,-.68,-.681),drive=group(bay,.607,0,0);
put(.631,0,.006,.112,.25,.084,black,bay)
put(-.615,0,-.013,.052,.25,.051,grey,bay)
put(-.61,0,.001,1.224,.222,.023,0x102c2b,drive)
for(let i=0;i<16;i++)if(i!==4)put(-.019,-.099+i*.013,.015,.078,.008,.004,0xd5aa55,drive)
for(let j=0;j<4;j++)put(-.215-j*.251,0,.023,.228,.186,.023,black,drive)
for(let j=0;j<7;j++)put(-1.086,-.082+j*.026,.019,.039,.015,.012,rim,drive)
const bolt=group(bay,-.588,0,.026);screw(0,0,0,.041,bolt,rim)
const decal=document.createElement('canvas');decal.width=1024;decal.height=180;
const pen=decal.getContext('2d'),tex=new T.CanvasTexture(decal);tex.colorSpace=T.SRGBColorSpace;tex.anisotropy=8;
const sticker=new T.Mesh(new T.PlaneGeometry(.956,.17),new T.MeshBasicMaterial({map:tex}));sticker.position.set(-.577,0,.037);drive.add(sticker)
function nvLabel(){
 const cap=$('disk').value;pen.fillStyle='#17191d';pen.fillRect(0,0,1024,180);pen.fillStyle='#ffe400';pen.fillRect(0,0,16,180);pen.font='bold 63px Arial';pen.fillText('GENZPC',46,80);pen.fillStyle='white';pen.font='38px monospace';pen.fillText('NVMe  /  M.2 SSD',48,141);pen.font='bold 80px Arial';pen.fillText(cap,705,110,293);tex.needsUpdate=true
}
function nvShow(auto){
 if(!pcb.visible){selected=true;sync()}
 go(.035,.03,Math.min(5.4,4.3+cam.aspect*.55));nvActive=true;nvLabel();nvStart=auto&&$('disk').value&&!reduced?performance.now():null
 if(auto&&!$('disk').value)nvStart=performance.now()-650;
 $('nvlook').textContent='Close SSD'
}
$('disk').onchange=()=>nvShow(true);
$('nvlook').onclick=()=>nvActive?go(.47,.19,1):nvShow(false)
$('disk').value='1 TB';nvLabel()
function nvFrame(now,k){
 let t=nvStart===null?1:Math.max(0,(now-nvStart)/1080)
 if(nvActive&&nvStart!==null&&t>=1)go(.47,.19,1)
 if(!nvActive){nvStart=null;$('nvlook').textContent='Inspect SSD';t=1}
 nvFocus+=((nvActive?1:0)-nvFocus)*k
 drive.visible=!!$('disk').value;bolt.visible=drive.visible&&t>.72
 if(nvActive)panel.visible=false
 let f=Math.max(0,1-t/.55);drive.position.x=.607-.28*f*f;drive.position.z=.43*f*f;drive.rotation.y=.31*Math.min(1,Math.max(0,(.75-t)*3.3));bolt.position.z=.026+.17*Math.max(0,(.88-t)*6)
}

const supply=group(caseBody,-1.29,-1.85,0),loom=group(caseBody),pcie=group(loom),shortCable=group(loom),atx=group(loom);
put(0,0,0,1.696,.86,1.398,0x1d2025,supply)
put(0,0,.705,1.58,.742,.018,0x101115,supply)
for(let x of [-.75,.75])for(let y of [-.33,.33])screw(x,y,.725,.024,supply)
for(let i=0;i<10;i++){let ring=new T.Mesh(new T.TorusGeometry(.12+i*.051,.009,6,48),new T.MeshStandardMaterial({color:rim}));ring.rotation.x=Math.PI/2;ring.position.y=-.451;supply.add(ring)}
for(let a of [-1,1])put(0,-.46,0,1.18,.016,.023,grey,supply).rotation.y=a*.78
for(let i=0;i<3;i++)for(let j=0;j<2;j++)put(.858,-.155+j*.31,-.41+i*.41,.035,.2,.32,black,supply)
const watts=document.createElement('canvas');watts.width=1024;watts.height=384;
const wc=watts.getContext('2d'),wt=new T.CanvasTexture(watts);wt.colorSpace=T.SRGBColorSpace;wt.anisotropy=8;
const stamp=new T.Mesh(new T.PlaneGeometry(1.41,.529),new T.MeshBasicMaterial({map:wt}));stamp.position.z=.719;supply.add(stamp)
for(let i=0;i<8;i++){
 let off=(i-3.5)*.027,col=i%2?0x26282c:0x101115;
 for(let cable of [pcie,shortCable])pipe(cable,[[off,.155,.739],[off,.145,.932],[off,-.15,1.004],[off,-.66,.905],[off,-1.27,.56],[off,-1.58,.38],[-.415+(cable===shortCable?.52:.045),-1.7,.37+off]],.013,col);
 pipe(atx,[[.68,1.25+off*2,-.49],[.77,1.25+off*2,-.21],[1.05,1.25+off*2,-.25],[1.46,1.22+off*2,-.74],[1.52,1+off,-.98],[1.47,-1.12,-.98],[1.35,-1.56,-.65],[-.42,-1.72,-.43+off]],.017,col)
}
for(let cable of [pcie,shortCable]){put(0,.155,.782,.26,.146,.112,black,cable);put(0,-.35,.974,.239,.047,.068,black,cable)}
put(.68,1.25,-.437,.155,.62,.146,black,atx)
let powerStart=-5000,powerFocus=0;
function updateSupply(animate){
 const val=$('watts').value;
 psu.visible=supply.visible=!!val;
 wc.fillStyle='#101114';wc.fillRect(0,0,1024,384);wc.fillStyle='#ffdd00';wc.fillRect(0,0,15,384);wc.font='bold 82px Arial';wc.fillText('GENZPC',64,116);wc.fillStyle='#fff';wc.font='bold 169px Arial';wc.fillText(val+' W',55,306,880);wt.needsUpdate=true
 if(animate){go(.18,.025,1.56);supplyView=true;powerStart=performance.now()}
}
$('watts').value='850';updateSupply(false);
$('watts').onchange=()=>updateSupply(true);
$('power').onclick=()=>{go(.1,.02,2.25);supplyView=true;powerStart=-5000};
function supplyFrame(now,k){
 const u=reduced?1:Math.max(0,Math.min(1,(now-powerStart)/560))
 supply.position.x=-1.29-1.86*(1-u)**3;psu.position.z=1.86*(1-u)**3;
 loom.visible=supply.visible&&u===1;atx.visible=pcb.visible;pcie.visible=gpu.visible&&now-gpuTime>=540;
 shortCable.visible=pcie.visible&&cards[2].visible;pcie.visible=pcie.visible&&cards[3].visible;pcie.position.x=-.045;shortCable.position.x=-.52;
 if(supplyView&&powerStart>=0&&now-powerStart>1180)go(.47,.19,1)
 powerFocus+=((supplyView?1:0)-powerFocus)*k
}

const extras=group(caseBody),sets=[],strips=[],extrasFans=[];
const check=id=>$(id).checked;
function caseFan(x,y,z,axis,scale){
 const base=group(extras,x,y,z);base.scale.setScalar(scale);base.rotation.y=axis;
 blower(base,0,0,0,axis===0);extrasFans.push(rotors.pop());
 const m=new T.Mesh(new T.TorusGeometry(.51,.017,8,56),new T.MeshBasicMaterial());m.rotation.x=axis===0?Math.PI/2:0;m.rotation.y=axis===0?0:Math.PI/2;
 m.position[axis===0?'y':'x']=axis===0?-.099:.099;base.add(m);sets.push([m,base]);return base
}
const intakes=[-1.48,-.15,1.18].map(y=>caseFan(1.966,y,.04,Math.PI,1.06));
const exhaust=caseFan(-2.005,1.325,.35,.001,.84);
const ceiling=[0,1,2].map(i=>caseFan(0,2.295,.25,0,.97))
const cableTray=caseBody.children.find(m=>m.isMesh&&Math.abs(m.position.z+1.094)<.001)
const behind=group(extras),hub=group(behind,-.4,.56,-1.007)
put(0,0,0,.8,.5,.064,black,hub)
for(let i=0;i<6;i++)for(let j of [-1,1])put(-.31+i*.123,j*.21,-.041,.075,.08,.04,rim,hub)
const controllerLogo=new T.Mesh(new T.PlaneGeometry(.58,.123),badgeMat);controllerLogo.rotation.y=Math.PI;controllerLogo.position.z=-.037;hub.add(controllerLogo)
const sata=group(behind,.84,-.32,-1.01),hdd=group(extras,1,-1.88,0);
put(0,0,0,.8,1.05,.062,black,sata);put(0,0,-.038,.696,.83,.014,grey,sata)
for(let i=0;i<3;i++)put(0,.26-i*.07,-.049,.56,.018,.01,i?black:gold,sata)
for(let x of [-.336,.336])for(let y of [-.465,.465])put(x,y,-.04,.056,.056,.03,rim,sata)
put(0,0,0,1.4,.28,1.05,black,hdd);put(0,.142,0,1.34,.035,1.02,rim,hdd)
put(.16,.173,0,.418,.03,.418,grey,hdd,cyl)
for(let x of [-.6,.6])for(let z of [-.45,.45])put(x,.176,z,.04,.034,.04,black,hdd,cyl)
for(const [g,x,y,z,rev] of [[sata,0,0,-.053,1],[hdd,0,0,.529,0]]){let tag=new T.Mesh(new T.PlaneGeometry(.58,.12),badgeMat);tag.position.set(x,y,z);tag.rotation.y=rev*Math.PI;g.add(tag)}
const eps=group(loom),trunk=group(loom),sataWire=group(loom),driveWire=group(loom);
for(let i=0;i<6;i++){
 let off=.026*i;
 pipe(eps,[[-1.72+off,2,-.58],[-1.72+off,2.24,-.59],[-1.73+off,2.3,-.998],[-1.77+off,1.93,-1.012],[-1.77+off,-1.28,-1.012],[-.6,-1.64,-.87+off],[-.42,-1.74,-.32+off]],.012,black)
 pipe(trunk,[[1.52+off,1.48,-1.02],[1.5+off,-1.05,-1.02],[1.36,-1.66,-.7+off],[-.42,-1.84,off]],.012,black)
}
put(-1.66,2,-.595,.23,.12,.16,black,eps)
pipe(sataWire,[[.87,-.84,-1.01],[.88,-1.2,-1.01],[.64,-1.66,-.69],[-.42,-1.94,-.36]],.03,black)
pipe(driveWire,[[.31,-1.89,.28],[.05,-1.98,.16],[-.42,-1.99,.11]],.035,black)
const support=group(extras),wifi=group(extras),stand=group(extras);
put(0,-.71,.52,.066,1.105,.08,metal,support);put(0,-1.25,.52,.27,.056,.21,black,support);put(0,-.18,.52,.192,.06,.16,black,support)
put(-1.65,-.905,-.32,.977,.06,.59,black,wifi);put(-1.65,-.84,-.32,.66,.073,.43,grey,wifi)
for(let i of [-1,1]){let m=put(-2.252,-.86,-.28+i*.16,.048,.22,.048,gold,wifi,cyl);m.rotation.z=Math.PI/2;put(-2.36,-.602,-.28+i*.16,.042,.57,.042,black,wifi,cyl)}
put(-.46,-1.232,.72,3.1,.083,.33,metal,stand);put(-1.35,-1.15,.71,1.37,.1,.127,black,stand)
pipe(stand,[[-1.35,.23,-.56],[-1.35,.03,-.22],[-1.35,-1,.19],[-1.35,-1.1,.68]],.049,black)
for(let y of [-1.254,2.397])strips.push(put(0,y,1.021,4.17,.025,.023,gold,extras))
const glowLamp=new T.PointLight(0xffca39,1.2,5);glowLamp.position.set(.25,.55,1);scene.add(glowLamp)
const wireParts=[];for(let g of [eps,trunk,atx,pcie,shortCable])g.traverse(m=>{if(m.geometry?.type==='TubeGeometry'){m.material=m.material.clone();wireParts.push(m)}})
const fillLight=new T.DirectionalLight(0xcddfff,1.6);fillLight.position.set(1,5,5);scene.add(fillLight)
ren.shadowMap.enabled=innerWidth>760;fillLight.castShadow=true;fillLight.shadow.mapSize.set(1024,1024);
for(let g of [...coolers,...Object.values(cards),...modules,pcb])g.traverse(m=>{if(m.isMesh){m.castShadow=true;m.receiveShadow=true}})
panel.material.opacity=.14;panel.material.roughness=.18;
const sheen=new T.Mesh(new T.PlaneGeometry(4.31,3.68),new T.ShaderMaterial({transparent:true,depthWrite:false,vertexShader:'varying vec2 v;void main(){v=uv;gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.);}',fragmentShader:'varying vec2 v;void main(){float f=1.-smoothstep(.0,.16,abs(v.x-v.y*.55-.06));gl_FragColor=vec4(.85,.93,1.,f*.085);}'}));sheen.position.set(0,.56,1.163);glass.add(sheen)
let reveal=0,spread=0,vertical=false;
function refreshExtras(){
 const count=+$('topfans').value,rad=cooling>=2,has=gpu.visible;
 $('topfans').disabled=rad; $('topnote').textContent=rad?'Roof occupied by AIO':'';
 ceiling.forEach((m,i)=>{m.visible=!rad&&i<count;m.position.x=(i-(count-1)/2)*1.125})
 intakes.forEach((m,i)=>m.visible=i<+$('frontfans').value);exhaust.visible=check('rearFan')
 hub.visible=check('hub');sata.visible=sataWire.visible=check('sata');hdd.visible=driveWire.visible=check('hdd');wifi.visible=check('wifi')
 cableTray.visible=!check('tray');behind.visible=check('tray')
 vertical=has&&check('vertical');stand.visible=vertical;
 support.visible=has&&!vertical&&check('support');support.position.x=cards[2].visible?.423:1.31
 $('support').disabled=vertical||!has;$('vertical').disabled=!has
 for(let [m] of sets)m.visible=check('rings')
 for(let m of strips){m.visible=check('strip');if(!m.material.isMeshBasicMaterial)m.material=new T.MeshBasicMaterial();m.material.color.set($('tone').value)}
 for(let [m] of sets)m.material.color.set($('tone').value)
 glowLamp.color.set($('tone').value);glowLamp.intensity=check('strip')||check('rings')?.68:0
 for(let [i,m] of wireParts.entries())m.material.color.set(check('sleeve')&&i%3===1?$('tone').value:'#15161a')
 $('fit').textContent=[vertical?'Riser preview · rear ports illustrative':'',vertical&&cooling===1?'Check tower clearance':'',has&&cards[3].visible&&intakes[0].visible?'Verify long GPU clearance':'',!supply.visible?'No power supply':'',!selected?'Reference board only':'',!installed?'No CPU':''].filter(Boolean).join(' · ')||'Illustrative fit · Verify physical dimensions'
}
function extraFrame(dt,k,now){
 if(reveal){let u=Math.min(1,(now-reveal)/9000);goal=[.47+Math.PI*2*u,.19+.21*Math.sin(6.283*u),1+.17*Math.sin(Math.PI*u)];if(u>=1)reveal=0}
 spread+=((check('explode')?1:0)-spread)*k
 if(!action)pcb.position.z=spread*.87;glass.position.z+=spread*.13*k;glass.visible=!inspect&&!ramView&&!nvActive&&!supplyView
 for(let g of coolers)g.position.z+=spread*2.07
 for(let g of Object.values(cards)){g.rotation.x=vertical?-Math.PI/2:0;g.position.y=vertical?-.57:0;g.position.z+=spread*1.7+(vertical?.88:0)}
 supply.position.x-=spread*.9;loom.visible=loom.visible&&spread<.1;eps.visible=board.visible
 if(vertical){pcie.visible=shortCable.visible=false}
 if(!reduced)for(let [g,r] of extrasFans)if(g.visible)r.rotation.z-=dt*3.4
 sheen.visible=panel.visible;fillLight.castShadow=innerWidth>760
}
$('reveal').onclick=()=>{resetExtra();go(.47,.19,1);reveal=performance.now()}
window.readyExtra=true;function resetExtra(){reveal=0;$('explode').checked=$('tray').checked=false;panelState(false);refreshExtras()}
$('tray').onchange=()=>{refreshExtras();go(check('tray')?Math.PI:.47,.12,1)}
$('explode').onchange=()=>{refreshExtras();go(.88,.29,check('explode')?.7:1)}
$('drives').onclick=()=>{$('tray').checked=true;refreshExtras();go(2.9,-.14,1.1)}
$('options').addEventListener('change',refreshExtras)
$('reset').onclick=()=>{resetExtra();go(.47,.19,1)}
refreshExtras()
let checkAt=0;
function clearance(now){
 if(now<checkAt||spread>.01||action||inspect)return;
 checkAt=now+600;
 const parts=[['GPU',cards[2].visible?cards[2]:cards[3]],['Cooler',coolers[cooling-1]],...intakes.map(g=>['Intake',g]),...ceiling.map(g=>['Top fan',g]),['Rear fan',exhaust],...modules.map(g=>['RAM',g])].filter(([,g])=>g&&g.visible).map(([n,g])=>[n,new T.Box3().setFromObject(g).expandByScalar(-.012)])
 const flags=new Set()
 for(let i=0;i<parts.length;i++)for(let j=0;j<i;j++){
 let [a,x]=parts[i],[b,y]=parts[j];if(a!==b&&x.intersectsBox(y))flags.add(b+' / '+a)}
 $('bounds').textContent=flags.size?'Check possible overlap: '+[...flags].join(', '):''
}

function frame(now){if(document.hidden){requestAnimationFrame(frame);return;}let dt=Math.min(.05,(now-last)/1000),k=1-Math.exp(-dt*8);last=now;motion(now,k);coolFrame(now,dt);ramFrame(now,k);gpuFrame(now,dt);nvFrame(now,k);supplyFrame(now,k);extraFrame(dt,k,now);clearance(now);if(spin){goal[0]+=dt*.39;goal[1]=.27+.13*Math.sin(2*(goal[0]-.57))}
a+=(goal[0]-a)*k;b+=(goal[1]-b)*k;z+=(goal[2]-z)*k;glass.position.z+=((opening?1.68:0)-glass.position.z)*k;
let d=Math.max(16.9,11.8/cam.aspect)/z;cam.position.set(d*Math.sin(a)*Math.cos(b),d*Math.sin(b),d*Math.cos(a)*Math.cos(b));cam.position.x-=.844*focus;cam.position.y+=1.2*focus;cam.position.x+=.222*ramFocus;cam.position.y+=1.24*ramFocus;cam.position.x-=1.06*nvFocus;cam.position.y-=.68*nvFocus;cam.position.x-=1.29*powerFocus;cam.position.y-=1.85*powerFocus;cam.lookAt(-.844*focus+.222*ramFocus-1.06*nvFocus-1.29*powerFocus,1.2*focus+1.24*ramFocus-.68*nvFocus-1.85*powerFocus,-.41*focus-.28*ramFocus-.64*nvFocus+.6*powerFocus);ren.render(scene,cam);requestAnimationFrame(frame)}frame(0)

// Inspect a read-only snapshot. Only strings for the eight display slots enter this frame.
function displayParts(rows) {
 const [cpu,mb,ram,ssd,video,fan,powerUnit,boxName]=rows;
 function option(id,value){
   const field=$(id);
   if(!Array.from(field.options).some(o=>o.value===value))field.add(new Option(value,value));
   field.value=value;
 }
 selected=!!mb;installed=!!cpu;
 if(cpu)engrave(cpu.slice(0,44));
 $('memory').value=!ram?'0':/4\s*[x×]/i.test(ram)?'4':/1\s*[x×]/i.test(ram)?'1':'2';
 $('led').value=/rgb/i.test(ram)?'RGB':'Off';
 option('disk',ssd?(ssd.match(/\d+(?:\.\d+)?\s*(?:TB|GB)/i)?.[0]||'SSD'):'');
 nvLabel();
 option('watts',powerUnit?(powerUnit.match(/\d{3,4}/)?.[0]||'PSU'):'');
 updateSupply(false);
 ramUpdate();selectGPU(!video?0:/dual|two.fan|2.fan|5060/i.test(video)?2:3);
 setCool(!fan?0:/360|420|triple/i.test(fan)?3:/aio|liquid|240|280/i.test(fan)?2:1);
 selected=!!mb;glow=/rgb/i.test(video);
 $('rgbGpu').setAttribute('aria-pressed',glow);
 $('frontfans').value='0';$('topfans').value='0';
 for(const key of ['support','rings','rearFan','hub'])$(key).checked=false;
 go(.5,.18,1);refreshExtras();
 $('info').textContent='Illustrative preview';
 $('summary').textContent=rows.filter(Boolean).join(' · ')||'No parts selected';
 $('note').textContent='Models, fit, fan counts and cables are illustrative. Optional effects do not change your order.'+(!mb?' Reference board only.':'')+(!boxName?' Reference case only.':'');
 $('inspect').disabled=!installed;$('ramInspect').disabled=!ram;$('nvlook').disabled=!ssd;$('power').disabled=!powerUnit;
 document.body.style.visibility='visible';
}
window.addEventListener('message',event=>{
 if(event.source!==parent||!Array.isArray(event.data)||event.data.length!==8||!event.data.every(p=>typeof p==='string'))return;
 displayParts(event.data);
},{once:false});
parent.postMessage('genzpc-scene-ready','*');
