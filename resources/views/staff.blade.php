@extends('access')
@section('title','Staff access')
@section('content')
<form id="signin">
<label>Password<input type="password" name="password" autocomplete="current-password" required maxlength="72"></label>
<p>For first-time setup, leave the code blank.</p>
<pre id="enrollment"></pre>
<label>Authenticator or recovery code<input name="code" autocomplete="one-time-code"></label>
<button>Sign in</button>
</form>
<section hidden id="session">
<p>Staff identity and second factor verified.</p>
<p><a href="/admin">Manage catalogue and inventory</a></p>
<p id="warning" role="alert" hidden>Your session expires in less than two minutes.</p>
<button id="continue">Stay signed in</button>
@if(\App\ExecutionProfile::shared())
<button id="health" class="secondary">Check scheduler health</button>
<pre id="report" aria-live="polite"></pre>
@endif
<button id="logout" class="secondary">Sign out</button>
</section>
@endsection
@section('script')
let warning, expiry;
function showSession(status){
 field('signin').reset();
 field('enrollment').textContent='';
 field('signin').hidden=true;
 field('session').hidden=false;
 clearTimeout(warning);
 clearTimeout(expiry);
 field('warning').hidden=true;
 warning=setTimeout(()=>field('warning').hidden=false,Math.max(0,Date.parse(status.warn_at)-Date.now()));
 expiry=setTimeout(()=>location.reload(),Math.max(1000,Date.parse(status.expires_at)-Date.now()+1000));
}
field('signin').onsubmit=event=>{
 event.preventDefault();
 run(async()=>{
 const result=await request('login',Object.fromEntries(new FormData(field('signin'))));
 if(result.enroll){
 field('enrollment').textContent=['Enter this key in your authenticator',result.enroll,'','Save these recovery codes privately',...result.recovery_codes].join('\n');
 field('signin').elements.code.required=true;
 return;
 }
 showSession(await request('session'));
 });
};
if(field('health')) field('health').onclick=()=>{
 field('report').textContent='';
 run(async()=>{
 const data=await request('health');
 field('report').textContent=Object.entries(data).map(([key,value])=>key.replaceAll('_',' ')+': '+(value??'—')).join('\n');
 });
};
field('continue').onclick=()=>run(async()=>showSession(await request('activity',{})));
request('session').then(showSession).catch(()=>{});
@endsection
