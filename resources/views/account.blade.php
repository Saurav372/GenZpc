@extends('access')
@section('title','Your account')
@section('content')
<p><a href="/#bag">Cart, wishlist and saved builds</a></p>
<form id="signin">
<label>Account access<select id="mode">
<option value="login">Sign in with email</option>
<option value="register">Create an account</option>
<option value="reset">Reset password</option>
@if(app()->bound('foundation.whatsapp'))
<option value="mobile">Sign in with linked WhatsApp</option>
@endif
</select></label>
<label hidden>Name<input disabled name="name" autocomplete="name" required></label>
<label>Email<input type="email" name="email" autocomplete="email" required></label>
<label hidden>WhatsApp number<input disabled name="mobile" type="tel" placeholder="+91…" required></label>
<label><span id="password-label">Password</span><input type="password" name="password" autocomplete="current-password" required maxlength="72"></label>
<button type="button" class="secondary" hidden id="send">Send verification code</button>
<label hidden>Verification code<input disabled name="code" inputmode="numeric" autocomplete="one-time-code" required></label>
<button>Continue</button>
</form>
<details id="recovery">
<summary>Recover an account with staff review</summary>
<p>Get a case reference from support. Enter proof here only. Never share a code or private claim with staff.</p>
<label>Case reference<input id="reference"></label>
<label>Verified backup email (optional)<input type="email" id="backup"></label>
<button id="backup-send" class="secondary">Send backup email code</button>
<label>Unused recovery code or backup email code<input id="proof" type="password"></label>
<button id="prove">Submit proof</button>
<p>Save the private claim until staff approve your case. Then verify your new email.</p>
<label>Private claim<input id="claim" autocomplete="off"></label>
<label>New email<input type="email" id="replacement"></label>
<button id="replace-send" class="secondary">Send verification code</button>
<label>Email code<input id="replacement-code" autocomplete="one-time-code"></label>
<label>New password<input type="password" id="replacement-password" autocomplete="new-password"></label>
<p>Completing recovery signs out all devices and removes previous sign-in methods.</p>
<button id="complete">Complete recovery</button>
</details>
<section id="profile" hidden>
<p id="greeting"></p>
<p id="verified"></p>
<p id="account-id"></p>
<details>
<summary>Sign-in methods and recovery codes</summary>
<label>Current password<input id="current" type="password" autocomplete="current-password"></label>
<label>Link a verified contact<select id="link-kind">@if(app()->bound('foundation.whatsapp'))<option value="mobile">WhatsApp number (+91)</option>@endif<option value="backup">Backup email</option></select></label>
<label>Number or email<input id="destination"></label>
<button id="link-send" class="secondary">Send verification code</button>
<label>Verification code<input id="link-code" autocomplete="one-time-code"></label>
<button id="link">Verify and link</button>
<p>Generating recovery codes invalidates all previous codes. Save the new set privately.</p>
<button id="codes" class="secondary">Generate recovery codes</button>
<pre id="code-list"></pre>
</details>
<button id="logout" class="secondary">Sign out</button>
</section>
@endsection
@section('script')
const form=field('signin'), mode=field('mode');
let challenge;
mode.onchange=()=>{
 challenge=null;
 tell('');
 const mobile=mode.value==='mobile', verify=mode.value!=='login';
 for(const [name,visible] of Object.entries({email:!mobile,password:!mobile,mobile,name:mode.value==='register',code:verify})){
 const input=form.elements[name];
 input.disabled=input.parentNode.hidden=!visible;
 }
 field('send').hidden=!verify;
 field('password-label').textContent=verify?'New password (at least 12 characters)':'Password';
 form.elements.password.autocomplete=verify?'new-password':'current-password';
};
field('send').onclick=()=>run(async()=>{
 const destination=form.elements[mode.value==='mobile'?'mobile':'email'].value;
 challenge=(await request('challenge',{purpose:mode.value,destination})).challenge;
 tell('If eligible, a code will arrive shortly. It expires in five minutes.');
});
function profile(data){
 form.reset();form.hidden=true;
 field('recovery').hidden=true;
 field('account-id').textContent='Account reference '+data.id;
 field('profile').hidden=false;
 field('greeting').textContent='Signed in as '+data.name;
 field('verified').textContent=data.contacts_verified?'Email and mobile verified.':@json(app()->bound('foundation.whatsapp') ? 'Verify your mobile before booking.' : 'Email verified.');
}
form.onsubmit=event=>{
 event.preventDefault();
 run(async()=>{
 const data=Object.fromEntries(new FormData(form));
 if(mode.value!=='login'&&!challenge) return tell('Request a verification code first.');
 await request(mode.value,{...data,challenge});
 if(mode.value==='reset'){form.reset();mode.onchange();return tell('Password changed. Sign in again.');}
 profile(await request('profile'));
 });
};
const value=id=>field(id).value.trim();
let backupProof, replaceProof, linkProof;
field('backup-send').onclick=()=>run(async()=>{
 backupProof=(await request('challenge',{purpose:'backup_proof',reference:value('reference'),destination:value('backup')})).challenge;
 tell('If eligible, check your backup email.');
});
field('prove').onclick=()=>run(async()=>{
 const proof={reference:value('reference'),code:value('proof')};
 if(value('backup')) Object.assign(proof,{challenge:backupProof,backup:value('backup')});
 const result=await request('recovery/prove',proof);
 field('claim').value=result.claim;
 field('proof').value='';
 tell('Proof received. Save your private claim and await staff review.');
});
field('replace-send').onclick=()=>run(async()=>{
 replaceProof=(await request('challenge',{purpose:'replacement',reference:value('reference'),claim:value('claim'),destination:value('replacement')})).challenge;
 tell('If approved, check your new email.');
});
field('complete').onclick=()=>run(async()=>{
 await request('recovery/complete',{reference:value('reference'),claim:value('claim'),challenge:replaceProof,email:value('replacement'),code:value('replacement-code'),password:field('replacement-password').value});
 location.reload();
});
field('link-send').onclick=()=>run(async()=>{
 linkProof=(await request('challenge',{purpose:value('link-kind')==='mobile'?'link_mobile':'backup',destination:value('destination')})).challenge;
 tell('Check the new contact for a code.');
});
field('link').onclick=()=>run(async()=>{
 await request('link',{kind:value('link-kind'),destination:value('destination'),challenge:linkProof,code:value('link-code'),password:field('current').value});
 field('current').value='';
 field('link-code').value='';
 profile(await request('profile'));
 tell('Contact verified.');
});
field('codes').onclick=()=>run(async()=>{
 const result=await request('codes',{password:field('current').value});
 field('current').value='';
 field('code-list').textContent=result.codes.join('\n');
});
request('profile').then(profile).catch(()=>{});
@endsection
