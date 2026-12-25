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
