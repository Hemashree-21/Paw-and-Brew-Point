/**
 * ╔═══════════════════════════════════════════════════════════╗
 * ║  PawHelp — Floating AI Chat Widget for PawBrew           ║
 * ║  Drop ONE line on any page:                              ║
 * ║  <script src="pawhelp.js"></script>                      ║
 * ╚═══════════════════════════════════════════════════════════╝
 */
(function () {
  'use strict';

  // Auto-detect path depth so help.php works from any page location
  const API_URL = (function(){
    var parts = window.location.pathname.split('/').filter(Boolean);
    var depth = parts.length > 1 ? parts.length - 1 : 0;
    var prefix = depth > 1 ? '../'.repeat(depth - 1) : '';
    return prefix + 'api/help.php';
  })();
  const PAGE_NAME = document.title || window.location.pathname;

  const QUICK_CHIPS = [
    { label: '🐾 Sponsor a dog',  msg: 'How do I sponsor a dog?' },
    { label: '📅 Book a table',   msg: 'How do I make a reservation?' },
    { label: '🍺 See the menu',   msg: "What's on the menu?" },
    { label: '🎲 Board games',    msg: 'Tell me about the board games.' },
    { label: '🐶 Adopt a dog',    msg: 'How can I adopt one of the rescue dogs?' },
    { label: '🎉 Events',         msg: 'What events are coming up?' },
    { label: '💰 Donate',         msg: 'How do donations work?' },
    { label: '🤝 Volunteer',      msg: 'How can I volunteer at PawBrew?' },
  ];

  const css = `
    @import url('https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Fraunces:wght@700&display=swap');
    :root{--ph-brown:#3d1f00;--ph-amber:#c97c2e;--ph-cream:#fdf6ec;--ph-warm:#f5e6cc;--ph-muted:#a07850;--ph-shadow:rgba(61,31,0,0.18);}
    #ph-bubble{position:fixed;bottom:100px;right:28px;z-index:99999;font-family:'Nunito',sans-serif;}
    #ph-fab{width:62px;height:62px;border-radius:50%;background:linear-gradient(135deg,#c97c2e 0%,#3d1f00 100%);border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:28px;position:relative;outline:none;box-shadow:0 6px 24px var(--ph-shadow),0 2px 8px rgba(0,0,0,.15);transition:transform .25s cubic-bezier(.34,1.56,.64,1),box-shadow .2s;}
    #ph-fab:hover{transform:scale(1.1) rotate(-5deg);box-shadow:0 10px 32px var(--ph-shadow);}
    #ph-fab.pressed{transform:scale(0.9) rotate(10deg);}
    #ph-fab::before{content:'';position:absolute;inset:-6px;border-radius:50%;border:2px solid var(--ph-amber);opacity:0;animation:ph-pulse 2.5s ease-out infinite;}
    @keyframes ph-pulse{0%{opacity:.6;transform:scale(1);}100%{opacity:0;transform:scale(1.5);}}
    #ph-dot{position:absolute;top:2px;right:2px;width:14px;height:14px;background:#e53935;border-radius:50%;border:2px solid white;display:none;}
    #ph-panel{position:absolute;bottom:76px;right:0;width:360px;max-height:520px;background:var(--ph-cream);border-radius:20px 20px 4px 20px;box-shadow:0 20px 60px rgba(0,0,0,.22),0 4px 16px rgba(0,0,0,.1);display:flex;flex-direction:column;overflow:hidden;transform-origin:bottom right;transform:scale(.85) translateY(12px);opacity:0;pointer-events:none;transition:transform .3s cubic-bezier(.34,1.4,.64,1),opacity .25s ease;}
    #ph-panel.open{transform:scale(1) translateY(0);opacity:1;pointer-events:all;}
    #ph-header{background:linear-gradient(135deg,#3d1f00 0%,#6b3a10 100%);padding:16px 18px 14px;display:flex;align-items:center;gap:12px;flex-shrink:0;}
    #ph-avatar{width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,#c97c2e,#f5c842);display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;box-shadow:0 2px 8px rgba(0,0,0,.3);animation:ph-wag 3s ease-in-out infinite;}
    @keyframes ph-wag{0%,100%{transform:rotate(0);}25%{transform:rotate(-8deg);}75%{transform:rotate(8deg);}}
    #ph-htxt h4{margin:0;color:#fff;font-family:'Fraunces',serif;font-size:17px;font-weight:700;}
    #ph-htxt p{margin:2px 0 0;color:rgba(255,255,255,.65);font-size:11.5px;font-weight:600;}
    #ph-sdot{width:7px;height:7px;background:#4caf50;border-radius:50%;display:inline-block;margin-right:4px;box-shadow:0 0 6px #4caf50;}
    #ph-close{margin-left:auto;background:rgba(255,255,255,.12);border:none;color:rgba(255,255,255,.8);width:32px;height:32px;border-radius:50%;cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center;transition:background .2s;flex-shrink:0;}
    #ph-close:hover{background:rgba(255,255,255,.22);color:#fff;}
    #ph-msgs{flex:1;overflow-y:auto;padding:14px 14px 6px;display:flex;flex-direction:column;gap:10px;scrollbar-width:thin;scrollbar-color:var(--ph-warm) transparent;}
    #ph-msgs::-webkit-scrollbar{width:4px;}
    #ph-msgs::-webkit-scrollbar-thumb{background:var(--ph-warm);border-radius:4px;}
    .ph-msg{display:flex;gap:8px;animation:ph-in .25s ease;}
    @keyframes ph-in{from{opacity:0;transform:translateY(8px);}to{opacity:1;transform:translateY(0);}}
    .ph-msg.user{flex-direction:row-reverse;}
    .ph-icon{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;margin-top:2px;}
    .ph-msg.bot .ph-icon{background:linear-gradient(135deg,#c97c2e,#f5c842);}
    .ph-msg.user .ph-icon{background:linear-gradient(135deg,#3d1f00,#6b3a10);color:#fff;}
    .ph-bbl{max-width:82%;padding:10px 14px;font-size:13.5px;line-height:1.5;font-weight:600;}
    .ph-msg.bot .ph-bbl{background:#fff;color:var(--ph-brown);border-radius:4px 16px 16px 16px;box-shadow:0 1px 6px rgba(0,0,0,.07);}
    .ph-msg.user .ph-bbl{background:linear-gradient(135deg,#3d1f00,#6b3a10);color:#fff;border-radius:16px 4px 16px 16px;}
    .ph-typing{display:flex;gap:4px;align-items:center;padding:12px 14px;}
    .ph-typing span{width:7px;height:7px;background:var(--ph-amber);border-radius:50%;animation:ph-bounce 1.2s ease-in-out infinite;}
    .ph-typing span:nth-child(2){animation-delay:.2s;}
    .ph-typing span:nth-child(3){animation-delay:.4s;}
    @keyframes ph-bounce{0%,80%,100%{transform:translateY(0);opacity:.5;}40%{transform:translateY(-7px);opacity:1;}}
    #ph-chips{padding:6px 14px 10px;display:flex;flex-wrap:wrap;gap:6px;flex-shrink:0;}
    .ph-chip{background:var(--ph-warm);border:1.5px solid rgba(201,124,46,.25);color:var(--ph-brown);font-family:'Nunito',sans-serif;font-size:11.5px;font-weight:700;padding:5px 10px;border-radius:20px;cursor:pointer;white-space:nowrap;transition:background .2s,transform .15s;}
    .ph-chip:hover{background:var(--ph-amber);color:#fff;transform:translateY(-1px);border-color:var(--ph-amber);}
    #ph-foot{padding:10px 12px 12px;border-top:1.5px solid var(--ph-warm);display:flex;gap:8px;align-items:flex-end;flex-shrink:0;background:var(--ph-cream);}
    #ph-input{flex:1;border:1.5px solid rgba(201,124,46,.3);border-radius:14px;padding:9px 13px;font-family:'Nunito',sans-serif;font-size:13.5px;font-weight:600;background:#fff;color:var(--ph-brown);resize:none;min-height:40px;max-height:100px;overflow-y:auto;outline:none;transition:border-color .2s;line-height:1.4;}
    #ph-input:focus{border-color:var(--ph-amber);}
    #ph-input::placeholder{color:var(--ph-muted);}
    #ph-send{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#c97c2e,#3d1f00);border:none;color:#fff;font-size:17px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:transform .2s,opacity .2s;flex-shrink:0;}
    #ph-send:hover{transform:scale(1.1);}
    #ph-send:active{transform:scale(.92);}
    #ph-send:disabled{opacity:.45;cursor:not-allowed;transform:none;}
    #ph-welcome{background:linear-gradient(135deg,#fff8f0,#fff3e0);border:1.5px solid rgba(201,124,46,.2);border-radius:14px;padding:14px 16px;font-size:13px;color:var(--ph-brown);line-height:1.6;font-weight:600;margin-bottom:2px;}
    #ph-welcome strong{font-family:'Fraunces',serif;font-size:15px;display:block;margin-bottom:4px;}
    @media(max-width:420px){#ph-panel{width:calc(100vw - 32px);right:0;}#ph-bubble{right:16px;bottom:16px;}}
  `;

  const styleEl = document.createElement('style');
  styleEl.textContent = css;
  document.head.appendChild(styleEl);

  const wrap = document.createElement('div');
  wrap.id = 'ph-bubble';
  wrap.innerHTML = `
    <div id="ph-panel">
      <div id="ph-header">
        <div id="ph-avatar">🐾</div>
        <div id="ph-htxt">
          <h4>Paw — PawBrew Helper</h4>
          <p><span id="ph-sdot"></span>Online · Ask me anything!</p>
        </div>
        <button id="ph-close" title="Close">✕</button>
      </div>
      <div id="ph-msgs">
        <div id="ph-welcome">
          <strong>Hey there, dog lover! 🐶</strong>
          Welcome to PawBrew! I'm Paw, your AI helper. Ask me about our rescue dogs, menu, reservations, events — anything!
        </div>
      </div>
      <div id="ph-chips">
        ${QUICK_CHIPS.map(c => `<button class="ph-chip" data-msg="${c.msg}">${c.label}</button>`).join('')}
      </div>
      <div id="ph-foot">
        <textarea id="ph-input" placeholder="Ask Paw anything…" rows="1"></textarea>
        <button id="ph-send" title="Send">➤</button>
      </div>
    </div>
    <button id="ph-fab" title="Chat with Paw">🐾<span id="ph-dot"></span></button>
  `;
  document.body.appendChild(wrap);

  const panel   = document.getElementById('ph-panel');
  const fab     = document.getElementById('ph-fab');
  const dot     = document.getElementById('ph-dot');
  const msgs    = document.getElementById('ph-msgs');
  const input   = document.getElementById('ph-input');
  const sendBtn = document.getElementById('ph-send');
  const chipsEl = document.getElementById('ph-chips');
  let isOpen = false, isBusy = false, history = [];

  function openPanel()  { isOpen=true;  panel.classList.add('open');    dot.style.display='none'; setTimeout(()=>input.focus(),300); }
  function closePanel() { isOpen=false; panel.classList.remove('open'); }

  fab.addEventListener('click', () => {
    fab.classList.add('pressed');
    setTimeout(()=>fab.classList.remove('pressed'),200);
    isOpen ? closePanel() : openPanel();
  });
  document.getElementById('ph-close').addEventListener('click', closePanel);

  function esc(s){ return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>'); }

  function addMsg(role, text){
    const d = document.createElement('div');
    d.className = `ph-msg ${role}`;
    const icon = role==='bot'?'🐾':'👤';
    d.innerHTML = `<div class="ph-icon">${icon}</div><div class="ph-bbl">${esc(text)}</div>`;
    msgs.appendChild(d);
    msgs.scrollTop = msgs.scrollHeight;
  }

  function showTyping(){
    const d=document.createElement('div'); d.className='ph-msg bot'; d.id='ph-typing';
    d.innerHTML=`<div class="ph-icon">🐾</div><div class="ph-bbl ph-typing"><span></span><span></span><span></span></div>`;
    msgs.appendChild(d); msgs.scrollTop=msgs.scrollHeight;
  }
  function hideTyping(){ const t=document.getElementById('ph-typing'); if(t)t.remove(); }

  async function send(text){
    text=text.trim(); if(!text||isBusy) return;
    addMsg('user',text);
    history.push({role:'user',content:text});
    input.value=''; input.style.height='auto';
    chipsEl.style.display='none';
    isBusy=true; sendBtn.disabled=true; showTyping();
    try{
      const res  = await fetch(API_URL,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({messages:history,page:PAGE_NAME})});
      const data = await res.json();
      hideTyping();
      const reply = data.success ? data.reply : (data.message||'Paw is having a moment — try again!');
      addMsg('bot',reply);
      if(data.success) history.push({role:'assistant',content:reply});
      if(!isOpen) dot.style.display='block';
    }catch{
      hideTyping();
      addMsg('bot','Woof! Connection lost. Check your internet and try again 🐾');
    }
    isBusy=false; sendBtn.disabled=false; input.focus();
  }

  sendBtn.addEventListener('click', ()=>send(input.value));
  input.addEventListener('keydown', e=>{ if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();send(input.value);} });
  input.addEventListener('input', ()=>{ input.style.height='auto'; input.style.height=Math.min(input.scrollHeight,100)+'px'; });
  document.querySelectorAll('.ph-chip').forEach(b=>b.addEventListener('click',()=>send(b.dataset.msg)));

  if(!sessionStorage.getItem('ph_seen')){
    setTimeout(()=>{ if(!isOpen){dot.style.display='block'; sessionStorage.setItem('ph_seen','1');} },8000);
  }
})();