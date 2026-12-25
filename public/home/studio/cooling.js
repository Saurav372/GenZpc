const coolers=[],rotors=[];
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
// One removable fin pack per radiator. Leave the end tanks and rails in X-ray.
const finPacks=[];
function radiator(parent,n){
 const span=n*1.16, left=-2.02, mid=left+.11+span/2, right=left+span+.22;
 const rad=group(parent,mid,2.29,.20);
 rad.name='AIO '+n*120+' mm';
 const core=group(rad);
 finPacks.push(core);
 const side=0x373c44;
 for(const sign of [-1,1]){
   put(sign*(span/2+.055),0,0,.11,.222,1.12,0x20242a,rad);
   put(0,0,sign*.568,span+.22,.224,.036,side,rad);
   put(0,.106,sign*.526,span,.016,.082,0x555b62,rad);
   put(0,-.104,sign*.526,span,.016,.082,black,rad);
 }
 // Repeated folded aluminium fins and longitudinal coolant channels.
 const fins=Math.floor(span/.024), channels=10;
 const folds=new T.InstancedMesh(cube,new T.MeshStandardMaterial({
   color:0x494f58,metalness:.55,roughness:.44
 }),fins*channels);
 const matrix=new T.Matrix4();
 for(let row=0;row<channels;row++){
   const depth=-.48+row*.096;
   put(0,0,depth,span,.19,.014,0x22262c,core);
   for(let j=0;j<fins;j++){
     matrix.makeRotationY(j%2?.23:-.23);
     matrix.scale(new T.Vector3(.006,.174,.091));
     matrix.setPosition(-span/2+(j+.5)*span/fins,0,depth+.048);
     folds.setMatrixAt(row*fins+j,matrix);
   }
 }
 core.add(folds);
 for(let j=0;j<n;j++){
   const x=(j-(n-1)/2)*1.16;
   blower(parent,mid+x,2.08,.20,true);
   for(const dx of [-.49,.49])for(const dz of [-.49,.49]){
     const bracket=group(rad,x+dx,.114,dz);
     put(0,0,0,.154,.014,.113,side,bracket);
     put(0,.007,0,.041,.017,.041,black,bracket,cyl);
     for(const a of [0,Math.PI/2])
       put(0,.016,0,.048,.003,.008,rim,bracket).rotation.y=a;
   }
 }
 const plaque=new T.Mesh(new T.PlaneGeometry(.86,.169),badgeMat);
 plaque.position.set(0,0,.588);rad.add(plaque);
 return right;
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
 const right=radiator(g,n);
 for(let i of [-1,1])for(let j of [-1,1]){put(-.844+.334*i,1.2+.325*j,-.248,.126,.126,.19,metal,g);screw(-.844+.334*i,1.2+.325*j,-.133,.048,g)}
 for(let [r,depth,col] of [[.372,.342,black],[.349,.373,rim],[.325,.39,0x23262c]]){
 let pump=put(-.844,1.2,-.089,r,depth,r,col,g,new T.CylinderGeometry(1,1,1,8));pump.rotation.order='ZXY';pump.rotation.x=Math.PI/2;pump.rotation.z=Math.PI/8}
 for(let i=0;i<2;i++){
 let y=1.22+i*.135,end=right-.055;
 put(-.452,y,-.06,.165,.113,.111,metal,g)
 pipe(g,[[-.42,y,-.065],[-.308,y-.103,.124],[-.29,.745+i*.12,.39+i*.11],[.085,.556+i*.12,.56+i*.128],[end-.14,1.29,.46+i*.27],[end,1.87,.32+i*.36],[end,2.212,.32+i*.36]],.048,0x191b20)
 for(const [height,radius,width,color] of [[2.17,.070,.046,metal],[2.122,.058,.065,black],[2.09,.062,.018,rim]])
   put(end,height,.32+i*.36,radius,width,radius,color,g,cyl)
 }
 }}
let cooling=1,changeTime=-5000;
function setCool(n){
 go(n===1?.88:.29,n===1?.14:-.19,1.18);cooling=n;refreshExtras();changeTime=performance.now();
 for(let j=0;j<4;j++)$('cool'+j).setAttribute('aria-pressed',j===n)
}
for(let j=0;j<4;j++)$('cool'+j).onclick=()=>setCool(j);
function coolFrame(now,dt){
 for(const pack of finPacks)pack.visible=!xray;
 const t=reduced?1:Math.min(1,Math.max(0,(now-changeTime)/460))
 coolers.forEach((g,j)=>{g.visible=cooling===j+1&&!inspect&&!action;g.position.z=.65*(1-t)**3})
 if(!reduced)for(let [g,m] of rotors)if(g.visible)m.rotation.z-=dt*3.2
 if(t<1)panel.visible=false;else if(!inspect&&!action)panel.visible=true
}
$('cool1').setAttribute('aria-pressed','true')
