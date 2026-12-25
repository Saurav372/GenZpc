const scene=new THREE.Scene(),T=THREE,glass=new T.Group(),caseBody=new T.Group();scene.add(caseBody,glass)
const black=0x101115,metal=0x383a40,rim=0x515359,hole=0x08090c,gold=0xffdb22;
const cube=new T.BoxGeometry(),cyl=new T.CylinderGeometry(1,1,1,20),mats={};
function put(x,y,z,w,h,d,c=metal,parent=caseBody,geo=cube){
 let m=new T.Mesh(geo,mats[c]??=new T.MeshStandardMaterial({color:c,roughness:.53,metalness:.16}));m.scale.set(w,h,d);m.position.set(x,y,z);parent.add(m);return m}
function screw(x,y,z,r=.035,parent=caseBody,c=black){let m=put(x,y,z,r,.052,r,c,parent,cyl);m.rotation.x=Math.PI/2;put(x,y,z+.027,r*.95,r*.21,.004,rim,parent).rotation.z=.7}
const brandMap=new T.TextureLoader().load(document.getElementById('brand').src);
brandMap.colorSpace=T.SRGBColorSpace;brandMap.repeat.set(.9,300/900);brandMap.offset.set(90/1600,338/900);brandMap.anisotropy=4;
const badgeMat=new T.MeshBasicMaterial({map:brandMap});function logo(x,y,z,s,front=false){
let g=new T.Group();g.position.set(x,y,z);g.rotation.y=front?Math.PI/2:0;(front?frontMesh:caseBody).add(g);g.scale.setScalar(s);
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
// Keep the roof rails and I/O strip in place when the filter is lifted.
const roofMesh=new T.Group(),frontMesh=new T.Group();
roofMesh.name='Roof filter';frontMesh.name='Front filter';
caseBody.add(roofMesh,frontMesh);
for(const z of [-.99,.99])put(0,2.48,z,4.46,.105,.28);
put(-2.02,2.48,0,.42,.105,1.70);
put(1.77,2.48,0,.92,.105,1.70);
put(-.25,2.48,0,3.12,.105,1.70,metal,roofMesh);
grille(caseBody,'PSU floor',-1.12,-2.48,0,[-Math.PI/2,0,0],2.22,2.26,19,17,.18,.039,.039,.049,0x32353a)
put(1.11,-2.48,0,2.24,.105,2.26)
for(let x of [-2.17,2.17])for(let z of [-1.07,1.07]){put(x,0,z,.115,4.88,.11);put(x*.89,-2.6,z*.83,.32,.16,.26,black)}
const sideCover=put(0,0,-1.094,4.26,4.87,.055,0x292c32)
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
grille(frontMesh,'Front intake',2.13,0,0,[0,Math.PI/2,0],2.16,4.85,8,44,.145,.038,.033,.032,grey)
for(let y of [-1.44,0,1.44])for(let offset of [-.66,.66])for(let z of [-.68,.68]){const mount=put(2.10,y+offset,z,.044,.058,.044,black,caseBody,cyl);mount.rotation.z=Math.PI/2}

for(let j=0;j<40;j++){let z=-.97+j*.05;put(2.234,0,z,.126,4.57,.024,0x25272b,frontMesh);put(2.298,0,z,.006,4.56,.009,rim,frontMesh)}
for(let z of [-1.07,1.07])put(2.26,0,z,.15,5.06,.105)
for(let y of [-2.455,2.455])put(2.26,y,0,.15,.15,2.08)
logo(2.32,2.03,.59,.59,true)
put(-.25,2.539,0,3.14,.014,1.69,hole,roofMesh)
for(let j=0;j<58;j++)put(-1.79+j*.054,2.55,0,.015,.011,1.68,metal,roofMesh)
for(let j=0;j<31;j++)put(-.25,2.549,-.81+j*.054,3.12,.01,.013,metal,roofMesh)
put(1.93,2.556,.77,.092,.024,.092,gold,caseBody,cyl)
for(let z of [.42,.13])put(1.93,2.544,z,.17,.02,.068,hole)
let panel=put(0,.56,1.146,4.34,3.72,.025,0xadc9df,glass);panel.material.transparent=true;panel.material.opacity=.105;panel.material.depthWrite=false
for(let x of [-2.09,2.09]){for(let y of [-1.19,2.31])screw(x,y,1.19,.066,glass);put(x*1.035,.56,1.15,.018,3.72,.02,rim,glass)}
for(let y of [-1.29,2.41])put(0,y,1.15,4.35,.019,.02,rim,glass)
