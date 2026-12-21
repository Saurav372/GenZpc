<!doctype html>
<html lang="en-IN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>@yield('title') · GenZpc</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#eef1f4;color:#14232f;font:16px/1.5 system-ui,sans-serif}
main{width:min(100% - 32px,450px);margin:7vh auto;padding:clamp(20px,5vw,36px);background:white;border-radius:16px;box-shadow:0 12px 34px #132b4410}
strong{letter-spacing:-.04em;font-size:23px}strong span{color:#046f60}h1{font-size:26px;letter-spacing:-.03em;margin:.8em 0}
input,button,select{display:block;font:inherit;padding:11px 13px;width:100%;border:1px solid #8d9ca3;border-radius:7px;background:white;color:inherit;margin:.35em 0 1em}
button{cursor:pointer;background:#006b5b;color:white;font-weight:600;border-color:transparent}button:disabled{opacity:.6}
button.secondary{background:#e4f3ef;color:#074b43}label{font-size:14px;font-weight:600}output,pre{display:block;white-space:pre-wrap;overflow-wrap:anywhere}
pre{background:#edf5f4;padding:14px;border-radius:6px}output:empty,pre:empty,[hidden]{display:none}output{color:#873615}
</style>
</head>
<body>
<main>
<strong>GenZ<span>pc</span></strong>
<h1>@yield('title')</h1>
<output id="message" role="status"></output>
@yield('content')
</main>
<script>
let csrf = @json(csrf_token());
const field = id => document.getElementById(id);
const tell = text => field('message').textContent = text;
async function request(path, data) {
 const response = await fetch(location.pathname.replace(/\/$/,'')+'/'+path, {
 method: data ? 'POST' : 'GET', credentials:'same-origin', cache:'no-store',
 headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
 body:data ? JSON.stringify(data) : undefined
 });
 if(!response.ok) throw Error(({401:'Sign in again or check your credentials.',403:'Access denied. Check your identity.',419:'Session expired. Reload this page.',422:'Check your details and verification code.',429:'Too many attempts. Please wait before retrying.'})[response.status] || 'Service unavailable. Please try again later.');
 const result = await response.json();
 if(result.csrf) csrf = result.csrf;
 return result;
}
async function run(action){
 tell('');
 try{await action()}catch(error){tell(error.message)}
}
field('logout').onclick=()=>run(async()=>{await request('logout',{});location.reload()});
@yield('script')
</script>
</body>
</html>
