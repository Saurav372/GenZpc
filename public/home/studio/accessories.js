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
function updateCovers(){
 const openSide=xray||check('tray');
 sideCover.visible=!openSide;
 behind.visible=openSide;
 frontMesh.visible=!xray;
 // Lift just the dust filter for overhead inspection of an installed AIO.
 roofMesh.visible=!xray && !(cooling>=2 && b>1.36);
 if(xray)panel.visible=sheen.visible=false;
}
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
 updateCovers()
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
