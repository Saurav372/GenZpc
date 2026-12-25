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
