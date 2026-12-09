<?php if(session_status()===PHP_SESSION_NONE) session_start();
if(empty($_SESSION['username'])) return;
if(empty($_SESSION['brk_token'])) $_SESSION['brk_token']=bin2hex(random_bytes(16)); ?>
<style>
#brk{display:inline-flex;gap:8px;align-items:center;margin:0 22px 0 0;font-size:14px;color:#fff;vertical-align:middle}
#brk select{padding:7px 10px;font-size:14px;border-radius:5px;border:1px solid #888;background:#fff;color:#000}
#brk button{padding:8px 18px;font-size:14px;font-weight:700;border-radius:5px;border:0;background:#16a34a;color:#fff;cursor:pointer;box-shadow:0 1px 3px rgba(0,0,0,.35)}
#brk a{color:#fff;text-decoration:underline;font-weight:700;margin-left:2px}
#brkov{position:fixed;inset:0;z-index:2147483000;display:none;flex-direction:column;align-items:center;justify-content:center;
 background:rgba(15,23,42,.55);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);color:#fff;font-family:Segoe UI,Arial,sans-serif;text-align:center}
#brkov.on{display:flex}
#brkov .lab{font-size:15px;letter-spacing:3px;text-transform:uppercase;opacity:.8}
#brkov .typ{font-size:44px;font-weight:700;margin:10px 0 6px}
#brkov .tm{font-size:84px;font-weight:700;font-variant-numeric:tabular-nums;line-height:1.1}
#brkov .since{margin-top:8px;font-size:14px;opacity:.75}
#brkov .end{position:absolute;bottom:48px;left:50%;transform:translateX(-50%);padding:14px 44px;font-size:17px;font-weight:700;border:0;border-radius:8px;background:#dc2626;color:#fff;cursor:pointer;box-shadow:0 4px 14px rgba(0,0,0,.4)}
#brkov .end:hover{background:#b91c1c}
@media(max-width:600px){#brkov .typ{font-size:30px}#brkov .tm{font-size:54px}}
</style>
<span id="brk" data-token="<?php echo htmlspecialchars($_SESSION['brk_token'],ENT_QUOTES); ?>">
<select><option>Tea</option><option>Meeting</option><option>Dinner</option></select>
<button type="button">Start Break</button><a href="breaks.php">Log</a></span>
<script>
(function(){var box=document.getElementById('brk');if(!box)return;
var tok=box.dataset.token,sel=box.querySelector('select'),btn=box.querySelector('button');
var ov=document.createElement('div');ov.id='brkov';
ov.innerHTML='<div class="lab">On Break</div><div class="typ"></div><div class="tm">00:00:00</div><div class="since"></div><button type="button" class="end">End Break</button>';
document.body.appendChild(ov);
var typ=ov.querySelector('.typ'),tm=ov.querySelector('.tm'),since=ov.querySelector('.since'),endb=ov.querySelector('.end');
var t=null,el=0,busy=false,wasOn=false;
function fmt(s){return [s/3600|0,(s%3600)/60|0,s%60].map(function(n){return String(n).padStart(2,'0')}).join(':')}
function tick(){tm.textContent=fmt(el++)}
function ui(st){clearInterval(t);
 if(st.active){
  typ.textContent=st.type;el=+st.elapsed;tick();t=setInterval(tick,1000);
  var d=new Date(Date.now()-(+st.elapsed)*1000);since.textContent='Started at '+d.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
  ov.classList.add('on');document.documentElement.style.overflow='hidden';wasOn=true;
 }else{
  ov.classList.remove('on');document.documentElement.style.overflow='';wasOn=false;
 }}
function call(a){var f=new FormData();f.append('action',a);f.append('token',tok);f.append('type',sel.value);
 return fetch('break_api.php',{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()})
 .then(function(j){if(j.error)alert(j.error);return j}).catch(function(){alert('Network error');return {active:wasOn,type:typ.textContent,elapsed:el}})}
btn.onclick=function(){if(busy)return;busy=true;call('start').then(ui).then(function(){busy=false})};
endb.onclick=function(){if(busy)return;busy=true;call('end').then(ui).then(function(){busy=false})};
call('status').then(ui);
setInterval(function(){if(busy||document.hidden)return;call('status').then(function(j){if(!!j.active!==wasOn)ui(j)})},10000);
})();
</script>
