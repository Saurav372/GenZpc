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
