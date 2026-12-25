const assert=require('assert');
let callback, frame, messages=[];
global.location=new URL('https://example.org');
global.window={addEventListener(k,f){callback=f},removeEventListener(){callback=null}};
global.document={currentScript:{src:'https://example.org/home/studio/index.js'},querySelectorAll:()=>[],createElement:()=>({style:{},contentWindow:{postMessage:data=>messages.push(data)},remove(){}})};
global.matchMedia=()=>({matches:false});
require('../../public/home/studio/index.js');
let failed=false;
const update=window.GenZPCStudio.mount({replaceChildren(f){frame=f}},()=>failed=true);
const parts=Array(8).fill(null);
const ready=()=>callback({origin:location.origin,source:frame.contentWindow,data:'genzpc-scene-ready'});
update(parts);const old=frame;
parts[0]={name:'Ryzen',price:123};update(parts);assert.equal(frame,old);ready();assert.equal(messages[1][0],'Ryzen');update(parts);assert.equal(messages.length,2);
parts[0]={name:'Intel Core'};update(parts);assert.notEqual(old,frame);ready();assert.equal(messages[3][0],'Intel Core');assert(!failed);update.destroy();assert(!callback);console.log('Bridge PASS')
