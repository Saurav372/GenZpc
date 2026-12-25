const pcb=new T.Group(),chip=new T.Group(),arm=new T.Group();caseBody.add(pcb);pcb.add(chip,arm);
const block=(x,y,w,h,col=black,z=-.68,d=.09,g=pcb)=>put(x,y,z,w,h,d,col,g)
block(-.61,.45,2.86,3.28,0x191d21,-.77,.06)
for(let j=0;j<32;j++)block(-1.96+j*.086,.4,.008,3.04,0x373c40,-.733,.006)
for(let x of [-1.95,.7,-.19])for(let y of [-1.08,.03,1.99])screw(x,y,-.68,.032,pcb,edge)
block(-1.78,1.32,.46,1.54,grey,-.49,.48)
for(let j=0;j<16;j++)block(-1.98+j*.027,1.29,.012,1.36,black,-.24)
block(-.86,1.91,1.19,.27,grey,-.55,.24)
for(let i=0;i<15;i++)block(-1.4+i*.074,1.91,.028,.26,metal,-.406)
for(let i=0;i<4;i++){let x=.015+i*.138;block(x,1.24,.106,1.5,grey,-.65,.16);block(x,1.24,.05,1.39,hole,-.56,.015);for(let y of [.515,1.96])block(x,y,.093,.065,edge,-.55)}
for(let y of [.23,-.43,-.91]){block(-1.03,y,1.69,.104,0x909597);block(-1.03,y,1.57,.043,hole,-.625,.025)}
for(let y of [-.11]){block(-1.06,y,1.47,.267,metal);block(-1.06,y,1.26,.024,rim,-.623)}
block(.32,-.52,.72,.73,grey,-.63,.18)
for(let i=0;i<11;i++)block(.05+i*.053,-.52,.017,.59,black,-.52)
block(.675,1.23,.14,.845,black,-.6,.25)
for(let i=0;i<12;i++)for(let x of [.644,.705])block(x,.86+i*.066,.038,.042,rim,-.47,.013)
