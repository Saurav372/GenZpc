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
