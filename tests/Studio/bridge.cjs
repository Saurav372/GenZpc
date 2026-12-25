const assert=require('assert');
let callback, frame, messages=[];
global.location=new URL('https://example.org');
const listeners = new Set();
global.window={
    addEventListener(k,f){listeners.add(f); callback ??= f;},
    removeEventListener(k,f){listeners.delete(f); if(callback===f)callback=null;}
};
global.document={currentScript:{src:'https://example.org/home/studio/index.js'},querySelectorAll:()=>[],createElement:()=>({style:{},contentWindow:{postMessage:data=>messages.push(data)},remove(){}})};
global.matchMedia=()=>({matches:false});
require('../../public/home/studio/index.js');
let observe, disconnected=false;
global.IntersectionObserver=class {
    constructor(fn){ observe=fn; }
    observe(){}
    disconnect(){ disconnected=true; }
};
let failed=false;
const update=window.GenZPCStudio.mount({replaceChildren(f){frame=f}},()=>failed=true);
const parts=Array(8).fill(null);
const ready=()=>callback({origin:location.origin,source:frame.contentWindow,data:'genzpc-scene-ready'});
update(parts);const old=frame;
parts[0]={name:'Ryzen',price:123};
update(parts);
assert.equal(frame,old);
ready();
assert.equal(messages[2][0],'Ryzen');
update(parts);
assert.equal(messages.length,3);
parts[0]={name:'Generic CPU',specs:{Socket:'LGA 1851'}};
update(parts);
assert.notEqual(old,frame);
assert.match(String(frame.src),/intel/);
ready();
assert.equal(messages[5][0],'Generic CPU');
parts[2]={name:'RGB',specs:{Modules:'4'}};
parts[3]={name:'990 PRO',specs:{Capacity:'2 TB'}};
parts[4]={name:'Triple',specs:{'Fan count':2}};
parts[5]={name:'AIO',specs:{'Radiator size':'360 mm'}};
parts[6]={name:'ATX 2024',specs:{Wattage:'850 W'}};
update(parts);
assert.deepStrictEqual(messages.at(-2).model,{modules:4,ramRGB:true,gpuRGB:false,capacity:'2 TB',fans:2,cooler:3,watts:'850'});
parts[4].specs['Fan count']=3;
update(parts);
assert.equal(messages.at(-2).model.fans,3);
// CatalogueDemoSeeder uses numeric values with units in the attribute key.
parts[2].specs.RGB = false;
parts[3] = {name:'990 PRO', option:'1 TB', specs:{'Capacity (GB)':2000}};
parts[4].specs.Lighting = 'ARGB';
parts[5] = {name:'AIO 360', specs:{Type:'Air','Fan size (mm)':120}};
parts[6] = {name:'Flux 650', specs:{'Output (W)':850}};
update(parts);
const spec = messages.at(-2).model;
assert.equal(spec.capacity, '2000 GB');
assert.equal(spec.watts, '850');
assert.equal(spec.cooler, 1);
assert.equal(spec.ramRGB, false);
assert.equal(spec.gpuRGB, true);
parts[5].specs = {Type:'Liquid','Radiator size (mm)':240};
update(parts);
assert.equal(messages.at(-2).model.cooler, 2);
parts[5].specs = {Type:'AIO','Fan count':3};
update(parts);
assert.equal(messages.at(-2).model.cooler, 3);
observe([{isIntersecting:false}]);
assert.equal(messages.at(-1).paused,true);
parts[0]={name:'Ryzen'};
update(parts);
ready();
assert.equal(messages.at(-4).paused,true);
assert.equal(messages.at(-1)[0],'Ryzen');
observe([{isIntersecting:true}]);
assert.equal(messages.at(-1).paused,false);
let modal;
document.body={append(el){modal=el;}};
document.createElement=()=>({style:{},append(){},showModal(){},remove(){}});
window.GenZPCStudio.open(parts);
assert.equal(messages.at(-1).paused,true);
observe([{isIntersecting:false}]);
modal.onclose();
assert.equal(messages.at(-1).paused,true);
observe([{isIntersecting:true}]);
assert.equal(messages.at(-1).paused,false);
assert(!failed);
update.destroy();
assert(!callback);
assert(disconnected);
assert.equal(listeners.size,0);

// Verify file:// opaque 'null' postMessage origin works for local offline previews.
global.location=new URL('file:///F:/GenZpc/foundation/GenZpc-preview.html');
document.createElement=()=>({style:{},contentWindow:{postMessage:data=>messages.push(data)},remove(){}});
const fileUpdate=window.GenZPCStudio.mount({replaceChildren(f){frame=f}},()=>{throw Error('file mode failed');});
fileUpdate(Array(8).fill(null));
callback({origin:'null',source:frame.contentWindow,data:'genzpc-scene-ready'});
assert.equal(messages.at(-1).every(v=>v===''),true);
fileUpdate.destroy();

console.log('Bridge PASS');

