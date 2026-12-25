const inlineView = location.hash === '#inline';
let xray = false;
if (inlineView) document.body.classList.add('inline');
const engrave = location.search === '?intel' ? createINTELSocket() : createAMDSocket();
const $=id=>document.getElementById(id),cam=new T.PerspectiveCamera(30,1,.1,100),ren=new T.WebGLRenderer({alpha:true,antialias:true});
document.body.append(ren.domElement);ren.setPixelRatio(Math.min(innerWidth<821?1.25:1.65,devicePixelRatio));scene.add(new T.HemisphereLight(0xffffff,0x999aaa,1.65))
for(let [x,y,z,i] of [[-4,7,4,2.2],[5,2,2,1.2],[1,6,-5,2]]){let l=new T.DirectionalLight(0xffffff,i);l.position.set(x,y,z);scene.add(l)}
let a=.88,b=.14,z=1,goal=[a,b,z],opening=false,spin=false,drag,last=0;
let supplyView=false;let nvActive=false;let inspect=false;let action=null,installed=false,selected=true,focus=0;
let reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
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

$('inspect').onclick=()=>{if(!pcb.visible){selected=true;sync()}go(.025,.018,7.1);inspect=true;panel.visible=false};
$('mb').onclick=()=>install(false);sync()
function motion(now,k){
let target=inspect?1:0;
if(action){let {cpu,start,saved}=action,t=Math.max(0,(now-start)/(inlineView?480:cpu?1060:740)),ease=x=>{x=Math.min(1,Math.max(0,x));return x*x*(3-2*x)};
if(cpu){target=1;chip.position.z=1.7*(1-ease((t-.21)/.46));arm.rotation.x=-.48*ease(t/.18)*(1-ease((t-.67)/.18))}
else{pcb.position.z=1.96*(1-ease(t*1.5));board.position.x=pcb.position.z}
if(t>=1){goal=saved;stopAction();target=0}}
if(inspect)panel.visible=false;focus+=(target-focus)*k}
function size(){let w=!inlineView&&innerWidth>820?innerWidth-352:innerWidth,h=inlineView?innerHeight:innerWidth>820?innerHeight:innerHeight*.54;ren.setSize(w,h);cam.aspect=w/h;cam.updateProjectionMatrix()}onresize=size;size()
function pause(v=true){spin=!v;$('play').textContent=spin?'Pause':'Orbit'}pause(!spin)
$('play').onclick=()=>pause(spin)
function go(x,y,s){if(window.readyExtra){reveal=0;refreshExtras()}stopAction();pause();goal=[a+Math.atan2(Math.sin(x-a),Math.cos(x-a)),y,s]}
$('front').onclick=()=>go(Math.PI/2,.04,1.09);$('side').onclick=()=>go(0,.02,1.08);$('roof').onclick=()=>go(.025,1.51,1.28)
$('vent').onclick=()=>go(-.96,.37,1.14);$('exhaust').onclick=()=>go(.99,.38,1.14);$('back').onclick=()=>go(-Math.PI/2,.04,1);
function panelState(v){opening=v;$('open').textContent=v?'Close glass':'Open glass'}
$('open').onclick=()=>{panelState(!opening);go(.52,.19,opening?.82:1)}
$('xrayToggle').onclick=()=>{
 xray=!xray;
 $('xrayToggle').setAttribute('aria-pressed',xray);
};
$('reset').onclick=()=>{panelState(false);go(.57,.27,1)}
let c=ren.domElement;c.onpointerdown=e=>{stopAction();pause();drag=[e.clientX,e.clientY,a,b];c.setPointerCapture(e.pointerId)};c.onlostpointercapture=()=>drag=null;c.onpointermove=e=>{if(drag)goal=[drag[2]-(e.clientX-drag[0])*.009,Math.max(-.6,Math.min(1.54,drag[3]+(e.clientY-drag[1])*.008)),z]};c.onwheel=e=>{e.preventDefault();goal[2]=Math.min(7,Math.max(.65,goal[2]*Math.exp(-e.deltaY*.001)))}

