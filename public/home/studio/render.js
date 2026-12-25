// Suspend inline updates while offscreen or covered by the detailed viewer.
let paused = false;
function setPaused(value) {
    if (paused === value) return;
    paused = value;
    if (!paused) {
        last = performance.now();
        pendingFrame=requestAnimationFrame(frame);
    } else {
        cancelAnimationFrame(pendingFrame);
    }
}
let pendingFrame;
function frame(now){
 if(paused)return;
 if(document.hidden){pendingFrame=requestAnimationFrame(frame);return;}let dt=Math.min(.05,(now-last)/1000),k=1-Math.exp(-dt*8);last=now;motion(now,k);coolFrame(now,dt);ramFrame(now,k);gpuFrame(now,dt);nvFrame(now,k);supplyFrame(now,k);extraFrame(dt,k,now);if(!inlineView)clearance(now);if(spin){goal[0]+=dt*.39;goal[1]=.27+.13*Math.sin(2*(goal[0]-.57))}
a+=(goal[0]-a)*k;b+=(goal[1]-b)*k;z+=(goal[2]-z)*k;glass.position.z+=((opening?1.68:0)-glass.position.z)*k;
let d=Math.max(16.9,11.8/cam.aspect)/z;cam.position.set(d*Math.sin(a)*Math.cos(b),d*Math.sin(b),d*Math.cos(a)*Math.cos(b));cam.position.x-=.844*focus;cam.position.y+=1.2*focus;cam.position.x+=.222*ramFocus;cam.position.y+=1.24*ramFocus;cam.position.x-=1.06*nvFocus;cam.position.y-=.68*nvFocus;cam.position.x-=1.29*powerFocus;cam.position.y-=1.85*powerFocus;cam.lookAt(-.844*focus+.222*ramFocus-1.06*nvFocus-1.29*powerFocus,1.2*focus+1.24*ramFocus-.68*nvFocus-1.85*powerFocus,-.41*focus-.28*ramFocus-.64*nvFocus+.6*powerFocus);updateCovers();ren.render(scene,cam);requestAnimationFrame(frame)}frame(0)

