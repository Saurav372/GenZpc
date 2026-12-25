let previous, profile = {}, lastProfile = {};
const fields = [null,null,'modules','capacity','fans','cooler','watts'];
function displayParts(rows) {
 const savedView = previous ? [...goal] : [.5,.18,1];
 const changed = index => previous?.[index] !== rows[index] ||
   profile[fields[index]] !== lastProfile[fields[index]];
 const [cpu,mb,ram,ssd,video,fan,powerUnit,boxName]=rows;
 function option(id,value){
   const field=$(id);
   if(!Array.from(field.options).some(o=>o.value===value))field.add(new Option(value,value));
   field.value=value;
 }
 selected=!!mb;installed=!!cpu;
 if(cpu && changed(0))engrave(cpu.slice(0,44));
 $('memory').value=!ram?'0':profile.modules?String(profile.modules):/4\s*[x×]/i.test(ram)?'4':/1\s*[x×]/i.test(ram)?'1':'2';
 $('led').value=(profile.ramRGB ?? /rgb/i.test(ram))?'RGB':'Off';
 option('disk',ssd?(profile.capacity||ssd.match(/\d+(?:\.\d+)?\s*(?:TB|GB)/i)?.[0]||'SSD'):'');
 if(changed(3))nvLabel();
 option('watts',powerUnit?(profile.watts||powerUnit.match(/\d{3,4}/)?.[0]||'PSU'):'');
 if(changed(6))updateSupply(false);
 if(changed(2))ramUpdate();
 if(changed(4))selectGPU(!video?0:profile.fans||(/dual|two.fan|2.fan|5060/i.test(video)?2:3));
 if(changed(5))setCool(!fan?0:profile.cooler||(/360|420|triple/i.test(fan)?3:/aio|liquid|240|280/i.test(fan)?2:1));
 selected=!!mb;glow=profile.gpuRGB ?? /rgb/i.test(video);
 $('rgbGpu').setAttribute('aria-pressed',glow);
 $('frontfans').value='0';$('topfans').value='0';
 for(const key of ['support','rings','rearFan','hub'])$(key).checked=false;
 go(...savedView);refreshExtras();
 if(inlineView && previous && changed(0) && installed && !reduced){
   action={cpu:true,start:performance.now(),saved:savedView};
   goal=[.08,.07,2.3];
 }
 previous=rows;
 lastProfile=profile;
 $('info').textContent='Illustrative preview';
 $('summary').textContent=rows.filter(Boolean).join(' · ')||'No parts selected';
 $('note').textContent='Models, fit, fan counts and cables are illustrative. Optional effects do not change your order.'+(!mb?' Reference board only.':'')+(!boxName?' Reference case only.':'');
 $('inspect').disabled=!installed;$('ramInspect').disabled=!ram;$('nvlook').disabled=!ssd;$('power').disabled=!powerUnit;
 document.body.style.visibility='visible';
}
const allowedOrigin = event => event.origin === location.origin || (location.protocol === 'file:' && event.origin === 'null');
window.addEventListener('message',event=>{
 if(event.source!==parent || !allowedOrigin(event))return;
 if(inlineView && typeof event.data?.paused==='boolean'){
   setPaused(event.data.paused);
   return;
 }
 if(event.data?.model){profile=event.data.model;return;}
 if(inlineView && event.data?.settings){
   reduced=!event.data.settings.motion;
   xray=!!event.data.settings.xray;
   if(reduced)stopAction();
   return;
 }
 if(inlineView && event.data?.camera){
   const key=event.data.camera;
   if(['side','front','back','reset'].includes(key))$(key).onclick();
   if(key==='orbit')$('reset').onclick();
   if(key==='plus'||key==='minus')goal[2]=Math.max(.65,Math.min(7,goal[2]+(key==='plus'?.2:-.2)));
   return;
 }
 if(!Array.isArray(event.data)||event.data.length!==8||!event.data.every(p=>typeof p==='string'))return;
 displayParts(event.data);
},{once:false});
ren.domElement.addEventListener?.('webglcontextlost',()=>parent.postMessage('genzpc-scene-failed','*'));
parent.postMessage('genzpc-scene-ready','*');

