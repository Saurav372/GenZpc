const pcb=new T.Group(),chip=new T.Group(),arm=new T.Group();caseBody.add(pcb);pcb.add(chip,arm);
const block=(x,y,w,h,col=black,z=-.68,d=.09,g=pcb)=>put(x,y,z,w,h,d,col,g);
const cap=(x,y,r=.032,c=0xc9cfd8,z=-.68,d=.072)=>{let m=put(x,y,z,r,d,r,c,pcb,cyl);m.rotation.x=Math.PI/2;return m};
// Motherboard PCB & subtle copper/slate trace bus lines
block(-.61,.45,2.86,3.28,0x21262e,-.77,.06)
for(let j=0;j<32;j++)block(-1.96+j*.086,.4,.008,3.04,0x3f4752,-.733,.006)
for(let x of [-1.95,.7,-.19])for(let y of [-1.08,.03,1.99])screw(x,y,-.68,.032,pcb,edge)
// Left & top VRM heatsinks + brushed trim + 8-pin/4-pin EPS headers
block(-1.78,1.32,.46,1.54,0x4a505a,-.49,.48)
for(let j=0;j<16;j++)block(-1.98+j*.027,1.29,.012,1.36,black,-.24)
block(-1.62,1.32,.03,1.38,edge,-.24,.02)
block(-.86,1.95,1.19,.24,0x4a505a,-.55,.24)
for(let i=0;i<15;i++)block(-1.4+i*.074,1.95,.028,.22,metal,-.406)
block(-.86,1.86,1.12,.024,edge,-.42,.02)
for(const [ex,ew] of [[-1.76,.22],[-1.52,.13]]){block(ex,2.01,ew,.11,black,-.63,.16);block(ex,2.01,ew-.04,.07,rim,-.55,.01)}
// VRM power stages: ferrite chokes + solid-state capacitors (clear of AM5 & LGA1700 sockets)
for(let j=0;j<7;j++){block(-1.47,1.62-j*.135,.085,.085,rim,-.69,.08);cap(-1.37,1.62-j*.135)}
for(let i=0;i<6;i++){block(-1.26+i*.165,1.78,.085,.075,rim,-.69,.08)}
// 4 DDR5 DIMM slots
for(let i=0;i<4;i++){let x=.015+i*.138;block(x,1.24,.106,1.5,grey,-.65,.16);block(x,1.24,.05,1.39,hole,-.56,.015);for(let y of [.515,1.96])block(x,y,.093,.065,edge,-.55)}
// PCIe expansion slots + primary M.2 NVMe shield + secondary M.2 slot
for(let y of [.23,-.43,-.91]){block(-1.03,y,1.69,.104,0x9aa2ab);block(-1.03,y,1.57,.043,hole,-.625,.025)}
block(-1.06,-.11,1.47,.267,0x484e58,-.68,.09);block(-1.06,-.11,1.32,.024,0x7c8490,-.623,.02);screw(-1.73,-.11,-.625,.026,pcb,edge);screw(-.39,-.11,-.625,.026,pcb,edge)
block(-1.06,-.68,1.36,.2,0x2d333c,-.72,.04);screw(-1.648,-.68,-.705,.024,pcb,edge)
// Chipset heatsink + CR2032 CMOS battery
block(.32,-.52,.72,.73,0x4a505a,-.63,.18)
for(let i=0;i<11;i++)block(.05+i*.053,-.52,.017,.59,black,-.52)
block(.32,-.31,.58,.035,gold,-.53,.02)
cap(-.24,-.66,.125,black,-.69,.072);cap(-.24,-.66,.098,0xd4d9df,-.675,.072)
// 24-pin ATX, USB 3.0/Type-C front headers, SATA bank & bottom-left audio caps
block(.675,1.23,.14,.845,black,-.6,.25)
for(let i=0;i<12;i++)for(let x of [.644,.705])block(x,.86+i*.066,.038,.042,rim,-.47,.013)
block(.69,.46,.1,.26,0x2b4b6b,-.64,.16);block(.69,.14,.09,.17,rim,-.65,.14)
for(let i=0;i<4;i++)block(.68,-.44-i*.15,.14,.1,black,-.62,.18)
for(let j=0;j<5;j++)cap(-1.86+j*.095,-1.04,.028,gold)
