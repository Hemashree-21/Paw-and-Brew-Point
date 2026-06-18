// ── STATE ──────────────────────────────────────────────
function getUser(){try{const s=JSON.parse(localStorage.getItem('pbUser')||'null');return s&&s.loggedIn?s:null;}catch(e){return null;}}
function saveUser(d){localStorage.setItem('pbUser',JSON.stringify(Object.assign({},getUser()||{},d,{loggedIn:true})));}
function logout(){localStorage.removeItem('pbUser');window.location.href='index.html';}
function cap(s){return s?(s[0].toUpperCase()+s.slice(1)):'';}

// ── API HELPERS ─────────────────────────────────────────
function getApiBase(){
  // Auto-detect: works for /pawbrew/ or root
  const p=window.location.pathname;
  const base=p.substring(0,p.indexOf('/',1)+1)||'/';
  return base+'api/';
}
async function pbFetch(endpoint,body){
  const u=getUser();
  const payload=Object.assign({token:u?u.token:'',userId:u?(u.userId||u.id||0):0,userEmail:u?u.email:'',userName:u?u.userName:''},body);
  const resp=await fetch(getApiBase()+endpoint,{
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body:JSON.stringify(payload)
  });
  return resp.json();
}
async function pbGet(endpoint,params){
  const u=getUser();
  const qs=new URLSearchParams(Object.assign({},params,{token:u?u.token:''}));
  const resp=await fetch(getApiBase()+endpoint+'?'+qs.toString());
  return resp.json();
}

// ── TOAST ──────────────────────────────────────────────
function showToast(msg){
  let t=document.getElementById('globalToast');
  if(!t){t=document.createElement('div');t.id='globalToast';t.className='toast';document.body.appendChild(t);}
  t.textContent=msg;t.classList.add('show');
  setTimeout(()=>t.classList.remove('show'),3200);
}

// ── NAV ────────────────────────────────────────────────
function buildNav(active){
  const u=getUser();
  const pages=[
    {label:'Home',href:'index.html'},
    {label:'Menu',href:'menu.html'},
    {label:'🎲 Games',href:'boardgames.html'},
    {label:'Reservation',href:'reservation.html'},
    {label:'🐾 Dogs',href:'dogs.html'},
    {label:'🗓️ Events',href:'events.html'},
    {label:'Reviews',href:'reviews.html'},
    {label:'Donate',href:'donate.html'},
    {label:'💖 Wishlist',href:'wishlist.html'},
    {label:'My Profile',href:'yourprofile.html'},
    {label:'❓ Help',href:'help.html'},
  ];
  const links=pages.map(p=>`<a class="nl${p.href===active?' on':''}" href="${p.href}">${p.label}</a>`).join('');
  const auth=u?`<div class="nav-user">
    <div class="nav-av">${cap(u.userName||'U')[0]}</div>
    <span class="nav-nm">Hi, ${cap(u.userName||'User')}</span>
    <button class="btn-out" onclick="logout()">Sign Out</button>
  </div>`:`<div class="nav-auth">
    <a class="btn-si" href="login.html">Sign In</a>
    <a class="btn-ju" href="joinus.html">Join Us</a>
  </div>`;
  return `<nav class="nav" id="mainNav">
    <a class="logo-wrap" href="index.html">
      <svg class="logo-svg" viewBox="0 0 52 52" xmlns="http://www.w3.org/2000/svg">
        <circle cx="26" cy="26" r="25" fill="#2e1600"/><circle cx="26" cy="26" r="22" fill="#4e2e10"/>
        <ellipse cx="14.5" cy="19" rx="3.6" ry="4.8" fill="#fdf0dc" transform="rotate(-22,14.5,19)"/>
        <ellipse cx="21" cy="14.5" rx="3.4" ry="4.5" fill="#fdf0dc" transform="rotate(-7,21,14.5)"/>
        <ellipse cx="31" cy="14.5" rx="3.4" ry="4.5" fill="#fdf0dc" transform="rotate(7,31,14.5)"/>
        <ellipse cx="37.5" cy="19" rx="3.6" ry="4.8" fill="#fdf0dc" transform="rotate(22,37.5,19)"/>
        <ellipse cx="26" cy="32" rx="9.5" ry="8.5" fill="#fdf0dc"/>
        <rect x="21.5" y="28.5" width="9" height="7" rx="1.8" fill="#2e1600" opacity=".75"/>
      </svg>
      <div class="logo-txt">Paw &amp; Brew Point<span>Café · Rescue · Sanctuary</span></div>
    </a>
    <div class="nav-links">${links}</div>
    ${auth}
  </nav>`;
}

// ── FOOTER ─────────────────────────────────────────────
function buildFooter(){
  return `<footer class="footer">
    <div class="footer-inner">
      <div class="footer-grid">

        <!-- Col 1: Brand -->
        <div class="f-brand">
          <div class="f-logo">🐾 Paw &amp; Brew Point</div>
          <p class="f-desc">Your visit saves a life.<br>Dog-Friendly Café &amp; Rescue Sanctuary — Bengaluru, India.</p>
          <div class="f-contact">
            <div class="f-contact-row">📍 12 Rescue Lane, Koramangala, Bengaluru — 560034</div>
            <div class="f-contact-row">📞 +91 98765 43210</div>
            <div class="f-contact-row">🕐 Mon–Fri: 8am–9pm · Sat–Sun: 8am–10pm</div>
          </div>
          <div class="f-socials">
            <a class="soc-btn" href="#" title="Instagram"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg></a>
            <a class="soc-btn" href="#" title="Facebook"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg></a>
            <a class="soc-btn" href="#" title="WhatsApp"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg></a>
          </div>
        </div>

        <!-- Col 2: Navigate -->
        <div class="f-col">
          <h5>Navigate</h5>
          <a href="index.html">Home</a>
          <a href="menu.html">Menu</a>
          <a href="boardgames.html">Board Games</a>
          <a href="reservation.html">Reservation</a>
          <a href="dogs.html">🐾 Rescue Dogs</a>
          <a href="events.html">🗓️ Events</a>
          <a href="reviews.html">Reviews</a>
          <a href="donate.html">Donate</a>
          <a href="yourprofile.html">My Profile</a>
          <a href="wishlist.html">💖 Wishlist</a>
          <a href="help.html">❓ Help & Support</a>
        </div>

        <!-- Col 3: Our Cause -->
        <div class="f-col">
          <h5>Our Cause</h5>
          <a href="#">Free Adoption</a>
          <a href="#">Safe Surrender</a>
          <a href="#">Rescue Stories</a>
          <a href="#">Volunteer With Us</a>
          <a href="donate.html">Donate Now 🐾</a>
          <div class="f-badge">🌟 120+ Dogs Rescued</div>
        </div>

        <!-- Col 4: Map -->
        <div class="f-col f-map-col">
          <h5>Find Us</h5>
          <div class="f-map">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3888.5!2d77.624!3d12.935!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2sKoramangala!5e0!3m2!1sen!2sin!4v1" allowfullscreen loading="lazy"></iframe>
          </div>
          <div class="f-map-addr">📍 Koramangala, Bengaluru</div>
        </div>

      </div>
      <div class="f-bottom">
        <span>© 2025 Paw and Brew Point</span>
        <span class="f-bottom-dot">·</span>
        <span>Made with ☕ &amp; 🐾 in Bengaluru, India</span>
        <span class="f-bottom-dot">·</span>
        <span>All proceeds support rescue dogs</span>
      </div>
    </div>
  </footer>`;
}

// ── CAFÉ HOURS CHECK (IST) ─────────────────────────────
// Opens: 8:00 AM · Closes: 10:00 PM IST (Mon–Sun)
function isCafeOpen(){
  // Get current IST time (UTC+5:30)
  const now = new Date();
  const istOffset = 5.5 * 60; // minutes
  const utcMin = now.getUTCHours() * 60 + now.getUTCMinutes();
  const istMin = (utcMin + istOffset) % (24 * 60);
  const istHour = Math.floor(istMin / 60);
  const istMins = istMin % 60;
  // Open 8:00 AM (480 min) to 10:00 PM (1320 min)
  const openMin  = 8  * 60; // 08:00
  const closeMin = 22 * 60; // 22:00
  return istMin >= openMin && istMin < closeMin;
}
function showCafeClosedPopup(){
  // Remove any existing popup
  const old = document.getElementById('cafeClosedPopup');
  if(old) old.remove();
  // Get current IST time string for display
  const now = new Date();
  const istOffset = 5.5 * 60;
  const utcMin = now.getUTCHours() * 60 + now.getUTCMinutes();
  const istMin = (utcMin + istOffset) % (24 * 60);
  const istHour = Math.floor(istMin / 60);
  const istMins = istMin % 60;
  const ampm = istHour >= 12 ? 'PM' : 'AM';
  const h12 = istHour % 12 || 12;
  const timeStr = h12 + ':' + String(istMins).padStart(2,'0') + ' ' + ampm + ' IST';
  const popup = document.createElement('div');
  popup.id = 'cafeClosedPopup';
  popup.style.cssText = `
    position:fixed;inset:0;z-index:99999;
    display:flex;align-items:center;justify-content:center;
    background:rgba(0,0,0,0.65);backdrop-filter:blur(6px);
    animation:fadeInOv .25s ease;
  `;
  popup.innerHTML = `
    <div style="
      background:#fff;border-radius:24px;padding:2.5rem 2rem;max-width:360px;width:90%;
      text-align:center;box-shadow:0 24px 60px rgba(46,22,0,.35);
      animation:slideUpModal .3s ease;position:relative;
    ">
      <div style="font-size:3.5rem;margin-bottom:.6rem">🌙</div>
      <div style="font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:900;color:#2e1600;margin-bottom:.4rem;line-height:1.2">
        Café Is Closed
      </div>
      <div style="font-size:1rem;color:#7a5230;font-weight:700;margin-bottom:.3rem">
        Current time: ${timeStr}
      </div>
      <p style="color:#888;font-size:.9rem;font-weight:500;margin:.6rem 0 1.5rem;line-height:1.6">
        We're open <strong style="color:#4e2e10">8:00 AM – 10:00 PM IST</strong> every day.<br>
        Come back tomorrow — we'd love to serve you! 🐾
      </p>
      <button onclick="document.getElementById('cafeClosedPopup').remove()" style="
        background:linear-gradient(135deg,#4e2e10,#2e1600);color:#fff;
        border:none;border-radius:14px;padding:.85rem 2rem;
        font-family:'Plus Jakarta Sans',sans-serif;font-size:1rem;font-weight:700;
        cursor:pointer;width:100%;letter-spacing:.3px;
      ">Got it! ☕</button>
    </div>
  `;
  // Close on backdrop click
  popup.addEventListener('click', e => { if(e.target === popup) popup.remove(); });
  document.body.appendChild(popup);
  // Inject keyframes if not already present
  if(!document.getElementById('cafeClosedStyles')){
    const style = document.createElement('style');
    style.id = 'cafeClosedStyles';
    style.textContent = `
      @keyframes fadeInOv{from{opacity:0}to{opacity:1}}
      @keyframes slideUpModal{from{opacity:0;transform:translateY(40px)}to{opacity:1;transform:translateY(0)}}
    `;
    document.head.appendChild(style);
  }
}

// ── CART ───────────────────────────────────────────────
function getCart(){try{return JSON.parse(localStorage.getItem('pbCart')||'[]');}catch(e){return[];}}
function setCart(c){localStorage.setItem('pbCart',JSON.stringify(c));}
function addToCart(name,price){
  if(!isCafeOpen()){showCafeClosedPopup();return;}
  const c=getCart();const ex=c.find(i=>i.name===name);
  if(ex)ex.qty++;else c.push({name,price:Number(price),qty:1});
  setCart(c);updateCartBar();showToast('✅ Added: '+name);
}

// ── PUP CUP ────────────────────────────────────────────
// 24-hour cooldown per logged-in account
const PUP_CUP_COOLDOWN_MS = 24 * 60 * 60 * 1000;
function getPupCupKey(){
  const u=getUser();
  return u ? 'pbPupCup_'+u.email : null;
}
function claimPupCup(){
  const u=getUser();
  if(!u){showToast('🔐 Sign in to claim your Free Pup Cup!');window.location.href='login.html';return;}
  if(!isCafeOpen()){showCafeClosedPopup();return;}
  const key=getPupCupKey();
  const lastClaim=parseInt(localStorage.getItem(key)||'0',10);
  const now=Date.now();
  const elapsed=now-lastClaim;
  if(lastClaim && elapsed < PUP_CUP_COOLDOWN_MS){
    const hoursLeft=Math.ceil((PUP_CUP_COOLDOWN_MS-elapsed)/(1000*60*60));
    showPupCupAlreadyClaimedPopup(hoursLeft);
    return;
  }
  localStorage.setItem(key, String(now));
  addToCart('Free Pup Cup 🐾', 0);
  showToast('🐾 Free Pup Cup added to your order!');
}
function showPupCupAlreadyClaimedPopup(hoursLeft){
  const old=document.getElementById('pupCupClaimedPopup');if(old)old.remove();
  const popup=document.createElement('div');
  popup.id='pupCupClaimedPopup';
  popup.style.cssText='position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.65);backdrop-filter:blur(6px);animation:fadeInOv .25s ease;';
  popup.innerHTML=`
    <div style="background:#fff;border-radius:24px;padding:2.5rem 2rem;max-width:360px;width:90%;text-align:center;box-shadow:0 24px 60px rgba(46,22,0,.35);animation:slideUpModal .3s ease;position:relative;">
      <div style="font-size:3.5rem;margin-bottom:.6rem">🐾</div>
      <div style="font-family:'Playfair Display',serif;font-size:1.6rem;font-weight:900;color:#2e1600;margin-bottom:.4rem;line-height:1.2">Pup Cup Already Claimed!</div>
      <p style="color:#7a5230;font-size:.95rem;font-weight:600;margin:.5rem 0 .3rem">Your free Pup Cup has already been claimed today.</p>
      <p style="color:#888;font-size:.85rem;font-weight:500;margin-bottom:1.4rem;line-height:1.6">Next free Pup Cup available in <strong style="color:#4e2e10">${hoursLeft} hour${hoursLeft!==1?'s':''}</strong>.<br>Need an extra one right now?<br><strong style="color:#c0392b">₹20 per additional Pup Cup.</strong></p>
      <div style="display:flex;gap:.8rem;flex-direction:column">
        <button onclick="addExtraPupCup()" style="background:linear-gradient(135deg,#4e2e10,#2e1600);color:#fff;border:none;border-radius:14px;padding:.85rem 2rem;font-family:'Plus Jakarta Sans',sans-serif;font-size:1rem;font-weight:700;cursor:pointer;letter-spacing:.3px;">Add Extra Pup Cup — ₹20 🐾</button>
        <button onclick="document.getElementById('pupCupClaimedPopup').remove()" style="background:none;border:2px solid #ddd;border-radius:14px;padding:.75rem 2rem;font-family:'Plus Jakarta Sans',sans-serif;font-size:.95rem;font-weight:600;cursor:pointer;color:#888;">Maybe Later</button>
      </div>
    </div>`;
  popup.addEventListener('click',e=>{if(e.target===popup)popup.remove();});
  document.body.appendChild(popup);
  if(!document.getElementById('cafeClosedStyles')){
    const style=document.createElement('style');style.id='cafeClosedStyles';
    style.textContent='@keyframes fadeInOv{from{opacity:0}to{opacity:1}}@keyframes slideUpModal{from{opacity:0;transform:translateY(40px)}to{opacity:1;transform:translateY(0)}}';
    document.head.appendChild(style);
  }
}
function addExtraPupCup(){
  const popup=document.getElementById('pupCupClaimedPopup');if(popup)popup.remove();
  addToCart('Extra Pup Cup 🐾',20);
  showToast('🐾 Extra Pup Cup added — ₹20');
}
function updateCartBar(){
  const bar=document.getElementById('cartBar');if(!bar)return;
  const c=getCart();
  if(!c.length){bar.style.display='none';return;}
  bar.style.display='flex';
  const tot=c.reduce((s,i)=>s+i.price*i.qty,0);
  const cnt=c.reduce((s,i)=>s+i.qty,0);
  document.getElementById('cartCount').textContent=cnt+' item'+(cnt>1?'s':'');
  document.getElementById('cartPrice').textContent='₹'+tot;
}
// Cart bar HTML — inject wherever needed
function buildCartBar(){
  return `<div class="cart-bar" id="cartBar" style="display:none" onclick="openCheckout()">
    <span>🛒</span>
    <span class="cart-bar-count" id="cartCount">0 items</span>
    <span class="cart-bar-price" id="cartPrice">₹0</span>
    <button class="cart-bar-btn" onclick="event.stopPropagation();openCheckout()">Checkout</button>
  </div>`;
}

// ── CHECKOUT ───────────────────────────────────────────
function buildCheckout(){
  return `<div class="checkout-overlay" id="checkoutOverlay">
  <div class="checkout-card">
    <h3>🛒 Your Order</h3>
    <div id="cartSummary"></div>
    <div id="orderTotals"></div>
    <div style="margin:.5rem 0 .5rem"><p style="font-size:.8rem;font-weight:700;color:var(--b6);margin-bottom:.4rem">ORDER TYPE</p>
    <div class="pickup-toggle">
      <button class="pu-btn on" onclick="togglePickup(this)">🏠 Dine In</button>
      <button class="pu-btn" onclick="togglePickup(this)">🥡 Takeaway</button>
    </div></div>
    <p style="font-size:.8rem;font-weight:700;color:var(--b6);margin-bottom:.4rem">PAYMENT</p>
    <div class="pay-method">
      <button class="pm-btn on" onclick="selPM(this)">💵 Cash</button>
      <button class="pm-btn" onclick="selPM(this)">📱 UPI</button>
      <button class="pm-btn" onclick="selPM(this)">💳 Card</button>
    </div>
    <div class="pts-notice">🌟 You earn <strong>1 Brew Point per ₹1</strong> spent! redeem for free treats & rewards!</div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-bottom:.8rem">
      <div class="fg"><label>First Name</label><input id="coFN" placeholder="Priya" type="text"></div>
      <div class="fg"><label>Last Name</label><input id="coLN" placeholder="Sharma" type="text"></div>
    </div>
    <div class="fg"><label>Phone</label><input id="coPH" placeholder="+91 98765 43210" type="tel"></div>
    <div class="fg"><label>Email</label><input id="coEM" placeholder="you@gmail.com" type="email"></div>
    <button class="btn-full" onclick="confirmOrder()">Confirm Order 🐾</button>
    <button style="width:100%;padding:.7rem;margin-top:.5rem;background:none;border:2px solid var(--b3);border-radius:12px;cursor:pointer;font-family:'Plus Jakarta Sans',sans-serif;font-size:.9rem;color:var(--muted);font-weight:600" onclick="closeCheckout()">☕ Order More</button>
  </div>
</div>`;
}
function getTierDiscount(pts){
  if(pts>=2000)return{pct:15,label:'💎 Platinum Paw — 15% off'};
  if(pts>=1000)return{pct:10,label:'🥇 Gold Paw — 10% off'};
  if(pts>=500)return{pct:5,label:'🥈 Silver Paw — 5% off'};
  return null;
}
function openCheckout(){
  if(!isCafeOpen()){showCafeClosedPopup();return;}
  const c=getCart();
  if(!c.length){showToast('Your cart is empty!');return;}
  const sub=c.reduce((s,i)=>s+i.price*i.qty,0);
  const gst=Math.round(sub*.05);
  const u=getUser();
  const tierDisc=u?getTierDiscount(u.totalPts||0):null;
  const discAmt=tierDisc?Math.round(sub*tierDisc.pct/100):0;
  const discountedSub=sub-discAmt;
  const total=discountedSub+gst;
  document.getElementById('cartSummary').innerHTML=c.map(i=>`<div class="order-line"><span>${i.name} ×${i.qty}</span><span>₹${i.price*i.qty}</span></div>`).join('');
  let totalsHTML=`<div class="order-line"><span>Subtotal</span><span>₹${sub}</span></div>`;
  if(tierDisc){
    totalsHTML+=`<div class="order-line" style="color:#27ae60;font-weight:700"><span>${tierDisc.label}</span><span>−₹${discAmt}</span></div>`;
  }
  totalsHTML+=`<div class="order-line"><span>GST (5%)</span><span>₹${gst}</span></div><div class="order-total"><span>Total</span><span>₹${total}</span></div>`;
  document.getElementById('orderTotals').innerHTML=totalsHTML;
  // Store discount info for confirmOrder
  document.getElementById('checkoutOverlay').dataset.discAmt=discAmt;
  document.getElementById('checkoutOverlay').dataset.discountedSub=discountedSub;
  document.getElementById('checkoutOverlay').classList.add('open');
  document.body.style.overflow='hidden';
  const bar=document.getElementById('cartBar');if(bar)bar.style.display='none';
}
function closeCheckout(){document.getElementById('checkoutOverlay').classList.remove('open');document.body.style.overflow='';updateCartBar();}
function togglePickup(btn){document.querySelectorAll('.pu-btn').forEach(b=>b.classList.remove('on'));btn.classList.add('on');}
function selPM(btn){document.querySelectorAll('.pm-btn').forEach(b=>b.classList.remove('on'));btn.classList.add('on');}
async function confirmOrder(){
  if(!isCafeOpen()){closeCheckout();showCafeClosedPopup();return;}
  const fn=document.getElementById('coFN'),ln=document.getElementById('coLN'),ph=document.getElementById('coPH'),em=document.getElementById('coEM');
  [fn,ln,ph,em].forEach(el=>{el.classList.remove('err');const e=el.parentNode.querySelector('.field-err');if(e)e.remove();});
  let ok=true;
  const setE=(el,msg)=>{el.classList.add('err');const e=document.createElement('span');e.className='field-err';e.textContent=msg;el.parentNode.appendChild(e);ok=false;};
  if(!fn.value.trim())setE(fn,'Required');
  if(!ln.value.trim())setE(ln,'Required');
  if(!ph.value.trim())setE(ph,'Required');
  if(!/\S+@\S+\.\S+/.test(em.value.trim()))setE(em,'Valid email required');
  if(!ok)return;
  const c=getCart();
  const sub=c.reduce((s,i)=>s+i.price*i.qty,0);
  const overlay=document.getElementById('checkoutOverlay');
  const discAmt=parseInt(overlay.dataset.discAmt||'0',10);
  const discountedSub=parseInt(overlay.dataset.discountedSub||sub,10);
  const gst=Math.round(discountedSub*.05);
  const total=discountedSub+gst;
  const orderType=document.querySelector('.pu-btn.on')?.textContent.includes('Dine')?'dine_in':'takeaway';
  const payMethod=document.querySelector('.pm-btn.on')?.textContent.replace(/[^a-zA-Z]/g,'').toLowerCase()||'cash';
  const u=getUser();

  // Save order — pbFetch auto-sends token + userId + userEmail + userName
  let data={};
  try{
    data = await pbFetch('orders.php', {
      action:'place',
      first_name:fn.value.trim(), last_name:ln.value.trim(),
      phone:ph.value.trim(),      email:em.value.trim(),
      items:c, subtotal:sub, discount:discAmt, gst, total,
      order_type:orderType, payment_method:payMethod
    });
    if(!data.success) console.warn('Order API:', data.message);
  } catch(err){ console.error('Order fetch failed:',err); data={}; }
  const id = data.order_id||data.orderId||('PB-'+Math.floor(1000+Math.random()*9000));
  const newPts = (data.new_points!==undefined) ? data.new_points : (data.newTotalPts!==undefined ? data.newTotalPts : null);
  const couponUnlocked = data.couponUnlocked||false;
  if(u){
    u.totalPts    = newPts!==null ? newPts : (u.totalPts||0)+sub;
    u.totalOrders = data.newTotalOrders || (u.totalOrders||0)+1;
    saveUser(u);
  }
  setCart([]); closeCheckout();
  localStorage.setItem('pbLastOrder', JSON.stringify({id,sub,total,discAmt,couponUnlocked}));
  window.location.href='orderconfirm.html';
}

// ── CUSTOMIZE ──────────────────────────────────────────
const customConfigs={
  espresso:{name:'Signature Espresso',base:180,img:'images/signature-espresso.jpeg',desc:'Rich crema, dark chocolate notes, double shot.',sections:[
    {key:'shots',label:'Shots',multi:false,opts:[{label:'Single',price:0},{label:'Double',price:0,default:true},{label:'Triple',price:30}]},
    {key:'milk',label:'Milk',multi:false,opts:[{label:'No Milk',price:0,default:true},{label:'Regular',price:0},{label:'Oat Milk',price:25},{label:'Almond',price:30},{label:'Soy',price:20}]},
    {key:'flavor',label:'Syrup',multi:false,opts:[{label:'None',price:0,default:true},{label:'Vanilla',price:20},{label:'Caramel',price:20},{label:'Hazelnut',price:25}]},
    {key:'temp',label:'Temperature',multi:false,opts:[{label:'Hot',price:0,default:true},{label:'Iced',price:0},{label:'Blended',price:20}]},
    {key:'top',label:'Toppings',multi:true,opts:[{label:'Whipped Cream',price:25},{label:'Choco Chips',price:20},{label:'Cinnamon',price:10}]}
  ]},
  latte:{name:'Oat Milk Latte',base:220,img:'images/oat-milk-latte.jpeg',desc:'Smooth espresso with barista-grade oat milk.',sections:[
    {key:'milk',label:'Milk',multi:false,opts:[{label:'Oat Milk',price:0,default:true},{label:'Regular',price:-25},{label:'Almond',price:5},{label:'Soy',price:-5}]},
    {key:'shots',label:'Shots',multi:false,opts:[{label:'Single',price:-20},{label:'Double',price:0,default:true},{label:'Triple',price:30}]},
    {key:'flavor',label:'Syrup',multi:false,opts:[{label:'None',price:0,default:true},{label:'Vanilla',price:20},{label:'Caramel',price:20},{label:'Lavender',price:25}]},
    {key:'temp',label:'Temperature',multi:false,opts:[{label:'Hot',price:0,default:true},{label:'Iced',price:0},{label:'Blended',price:20}]},
    {key:'top',label:'Toppings',multi:true,opts:[{label:'Whipped Cream',price:25},{label:'Caramel Drizzle',price:20}]}
  ]},
  matcha:{name:'Matcha Haze',base:250,img:'images/matcha-haze.jpeg',desc:'Premium ceremonial matcha with almond milk.',sections:[
    {key:'milk',label:'Milk',multi:false,opts:[{label:'Almond Milk',price:0,default:true},{label:'Oat Milk',price:-5},{label:'Regular',price:-30}]},
    {key:'sweet',label:'Sweetener',multi:false,opts:[{label:'Honey',price:0,default:true},{label:'Brown Sugar',price:0},{label:'None',price:0}]},
    {key:'temp',label:'Temperature',multi:false,opts:[{label:'Hot',price:0,default:true},{label:'Iced',price:0},{label:'Blended',price:20}]},
    {key:'top',label:'Toppings',multi:true,opts:[{label:'Whipped Cream',price:25},{label:'Cinnamon',price:10}]}
  ]},
  coldbrew:{name:'Cold Brew',base:260,img:'images/cold-brew.jpeg',desc:'18-hour steeped cold brew with brown sugar.',sections:[
    {key:'style',label:'Style',multi:false,opts:[{label:'Classic Black',price:0,default:true},{label:'With Cream',price:20},{label:'Nitro',price:40}]},
    {key:'sweet',label:'Sweetness',multi:false,opts:[{label:'None',price:0},{label:'Brown Sugar',price:0,default:true},{label:'Vanilla',price:20}]},
    {key:'top',label:'Toppings',multi:true,opts:[{label:'Whipped Cream',price:25},{label:'Sea Salt',price:15}]}
  ]},
  croissant:{name:'Butter Croissant',base:120,img:'images/butter-croissant.jpeg',desc:'Flaky, golden, baked fresh every morning.',sections:[
    {key:'fill',label:'Filling',multi:false,opts:[{label:'Plain',price:0,default:true},{label:'Jam',price:20},{label:'Nutella',price:30},{label:'Almond Cream',price:40}]},
    {key:'side',label:'Side',multi:false,opts:[{label:'None',price:0,default:true},{label:'Butter',price:15},{label:'Honey',price:15}]}
  ]},
  avotoast:{name:'Avocado Toast',base:280,img:'images/avocado-toast.jpeg',desc:'Thick sourdough with avo, poached egg.',sections:[
    {key:'bread',label:'Bread',multi:false,opts:[{label:'Sourdough',price:0,default:true},{label:'Multigrain',price:0},{label:'GF',price:40}]},
    {key:'egg',label:'Egg',multi:false,opts:[{label:'Poached',price:0,default:true},{label:'Scrambled',price:0},{label:'No Egg',price:-30}]},
    {key:'extra',label:'Extras',multi:true,opts:[{label:'Cherry Tomatoes',price:20},{label:'Feta',price:35},{label:'Microgreens',price:25}]}
  ]},
  pb_biscuit:{name:'PB Biscuit',base:80,img:'images/peanut-biscuits.jpeg',desc:'Dog-safe peanut butter biscuits. Vet approved.',sections:[
    {key:'qty',label:'Quantity',multi:false,opts:[{label:'3 pieces',price:0,default:true},{label:'5 pieces',price:30},{label:'10 pieces',price:70}]},
    {key:'size',label:'Size',multi:false,opts:[{label:'Regular',price:0,default:true},{label:'Mini',price:0},{label:'Large',price:20}]}
  ]},
  pupcake:{name:'Berry Pupcake',base:130,img:'images/berry-pupcake.jpeg',desc:'Dog-friendly blueberry & carrot cupcake.',sections:[
    {key:'flavor',label:'Flavor',multi:false,opts:[{label:'Blueberry & Carrot',price:0,default:true},{label:'Peanut Butter',price:0},{label:'Pumpkin',price:0}]},
    {key:'frosting',label:'Frosting',multi:false,opts:[{label:'Yogurt',price:0,default:true},{label:'PB Frosting',price:15},{label:'None',price:-15}]}
  ]},
  hotchoco:{name:'Hot Chocolate',base:240,img:'images/hot-chocolate.jpeg',desc:'Rich Valrhona dark chocolate with steamed milk, marshmallows.',sections:[
    {key:'choc',label:'Chocolate Type',multi:false,opts:[{label:'Dark (70%)',price:0,default:true},{label:'Milk Chocolate',price:0},{label:'White Chocolate',price:0}]},
    {key:'milk',label:'Milk',multi:false,opts:[{label:'Regular',price:0,default:true},{label:'Oat Milk',price:25},{label:'Almond Milk',price:30}]},
    {key:'sweet',label:'Sweetness',multi:false,opts:[{label:'Regular',price:0,default:true},{label:'Less Sweet',price:0},{label:'Extra Sweet',price:0}]},
    {key:'top',label:'Toppings',multi:true,opts:[{label:'Marshmallows',price:15},{label:'Whipped Cream',price:25},{label:'Choco Chips',price:20},{label:'Cinnamon',price:10}]}
  ]},
  mangolassi:{name:'Mango Lassi',base:220,img:'images/mango-lassi.jpeg',desc:'Thick Alphonso mango blended with chilled yogurt and cardamom.',sections:[
    {key:'mango',label:'Mango Type',multi:false,opts:[{label:'Alphonso',price:0,default:true},{label:'Kesar',price:10},{label:'Totapuri',price:0}]},
    {key:'base',label:'Yogurt Base',multi:false,opts:[{label:'Regular Curd',price:0,default:true},{label:'Greek Yogurt',price:20},{label:'Coconut Yogurt',price:30}]},
    {key:'sweet',label:'Sweetness',multi:false,opts:[{label:'Regular',price:0,default:true},{label:'Less Sweet',price:0},{label:'No Sugar',price:0}]},
    {key:'top',label:'Add-ons',multi:true,opts:[{label:'Cardamom',price:0},{label:'Saffron',price:20},{label:'Pistachios',price:25}]}
  ]},
  smoothie:{name:'Berry Smoothie',base:270,img:'images/berry-smoothie.jpeg',desc:'Blended strawberry, blueberry, raspberry with banana and coconut.',sections:[
    {key:'base',label:'Liquid Base',multi:false,opts:[{label:'Coconut Water',price:0,default:true},{label:'Almond Milk',price:20},{label:'Oat Milk',price:20}]},
    {key:'protein',label:'Add Protein',multi:false,opts:[{label:'None',price:0,default:true},{label:'Whey Protein',price:50},{label:'Plant Protein',price:60}]},
    {key:'sweet',label:'Sweetener',multi:false,opts:[{label:'Honey',price:0,default:true},{label:'Dates',price:0},{label:'None',price:0}]},
    {key:'top',label:'Toppings',multi:true,opts:[{label:'Granola',price:20},{label:'Chia Seeds',price:15},{label:'Coconut Flakes',price:15}]}
  ]},
  oats:{name:'Overnight Oats',base:200,img:'images/overnight-oats.jpeg',desc:'Chia, coconut milk, berries and a drizzle of local honey.',sections:[
    {key:'milk',label:'Milk Base',multi:false,opts:[{label:'Coconut Milk',price:0,default:true},{label:'Almond Milk',price:10},{label:'Regular Milk',price:-10}]},
    {key:'flavor',label:'Flavor',multi:false,opts:[{label:'Classic Honey Berry',price:0,default:true},{label:'Chocolate PB',price:20},{label:'Mango Coconut',price:15}]},
    {key:'top',label:'Extra Toppings',multi:true,opts:[{label:'Banana Slices',price:15},{label:'Walnuts',price:25},{label:'Pumpkin Seeds',price:20},{label:'Cacao Nibs',price:20}]}
  ]},
  acai:{name:'Acai Bowl',base:320,img:'images/acai-bowl.jpeg',desc:'Frozen acai with granola, coconut flakes, mango and chia.',sections:[
    {key:'base',label:'Bowl Base',multi:false,opts:[{label:'Classic Acai',price:0,default:true},{label:'Acai + Pitaya',price:30}]},
    {key:'granola',label:'Granola',multi:false,opts:[{label:'Classic Granola',price:0,default:true},{label:'Chocolate Granola',price:10},{label:'No Granola',price:0}]},
    {key:'milk',label:'Liquid',multi:false,opts:[{label:'Coconut Water',price:0,default:true},{label:'Almond Milk',price:15},{label:'Oat Milk',price:15}]},
    {key:'top',label:'Extra Toppings',multi:true,opts:[{label:'Bee Pollen',price:30},{label:'Hemp Seeds',price:25},{label:'Cacao Nibs',price:20},{label:'Extra Banana',price:15}]}
  ]},
  grilledchicken:{name:'Grilled Chicken Sandwich',base:350,img:'images/grilled-chicken-sandwich.jpeg',desc:'Juicy grilled chicken with chipotle mayo on ciabatta.',sections:[
    {key:'chicken',label:'Chicken Style',multi:false,opts:[{label:'Grilled',price:0,default:true},{label:'Crispy Fried',price:20},{label:'Smoked',price:30}]},
    {key:'bread',label:'Bread',multi:false,opts:[{label:'Ciabatta',price:0,default:true},{label:'Brioche Bun',price:0},{label:'Multigrain',price:0},{label:'GF Bun',price:40}]},
    {key:'sauce',label:'Sauce',multi:false,opts:[{label:'Chipotle Mayo',price:0,default:true},{label:'Sriracha',price:0},{label:'Honey Mustard',price:0},{label:'Garlic Aioli',price:10}]},
    {key:'extra',label:'Add-ons',multi:true,opts:[{label:'Extra Cheese',price:30},{label:'Avocado',price:40},{label:'Bacon',price:50},{label:'Jalapeños',price:15}]},
    {key:'side',label:'Side',multi:false,opts:[{label:'None',price:0,default:true},{label:'Side Fries',price:80},{label:'Side Salad',price:60}]}
  ]},
  pancakes:{name:'Banana Walnut Pancakes',base:290,img:'images/banana-walnut-pancakes.jpeg',desc:'Fluffy buttermilk pancakes with banana and candied walnuts.',sections:[
    {key:'style',label:'Style',multi:false,opts:[{label:'Classic',price:0,default:true},{label:'Blueberry',price:20},{label:'Choco Chip',price:20}]},
    {key:'syrup',label:'Syrup',multi:false,opts:[{label:'Maple',price:0,default:true},{label:'Honey',price:0},{label:'Berry Compote',price:20},{label:'No Syrup',price:0}]},
    {key:'top',label:'Extra Toppings',multi:true,opts:[{label:'Whipped Cream',price:25},{label:'Fresh Berries',price:30},{label:'Nutella',price:30},{label:'Extra Banana',price:15}]}
  ]},
  falafel:{name:'Falafel Wrap',base:280,img:'images/falafel-wrap.jpeg',desc:'Crispy baked falafel, creamy hummus and roasted peppers.',sections:[
    {key:'wrap',label:'Wrap Type',multi:false,opts:[{label:'Whole Wheat',price:0,default:true},{label:'Spinach Wrap',price:0},{label:'GF Wrap',price:30}]},
    {key:'sauce',label:'Sauce',multi:false,opts:[{label:'Hummus',price:0,default:true},{label:'Tahini',price:0},{label:'Spicy Harissa',price:10},{label:'Both',price:10}]},
    {key:'extra',label:'Add-ons',multi:true,opts:[{label:'Extra Falafel',price:40},{label:'Feta Cheese',price:35},{label:'Pickled Onions',price:15},{label:'Avocado',price:40}]}
  ]},
  smashburger:{name:'Paw Smash Burger',base:420,img:'images/paw-smash-burger.jpeg',desc:'Double smash beef patty, aged cheddar, caramelised onions.',sections:[
    {key:'patty',label:'Patty',multi:false,opts:[{label:'Double Smash',price:0,default:true},{label:'Single',price:-80},{label:'Triple',price:80}]},
    {key:'bun',label:'Bun',multi:false,opts:[{label:'Brioche',price:0,default:true},{label:'Sesame',price:0},{label:'GF Bun',price:40}]},
    {key:'cheese',label:'Cheese',multi:false,opts:[{label:'Aged Cheddar',price:0,default:true},{label:'American',price:0},{label:'No Cheese',price:-20}]},
    {key:'extra',label:'Add-ons',multi:true,opts:[{label:'Bacon',price:50},{label:'Fried Egg',price:30},{label:'Jalapeños',price:15},{label:'Extra Patty',price:80}]},
    {key:'side',label:'Side',multi:false,opts:[{label:'None',price:0,default:true},{label:'Fries',price:80},{label:'Onion Rings',price:90},{label:'Side Salad',price:60}]}
  ]},
  sunrise:{name:'Sunrise Bundle',base:380,img:'images/sunrise-bundle.jpeg',desc:'Latte + Croissant + Pup Biscuit for your furry friend.',sections:[
    {key:'coffee',label:'Coffee Choice',multi:false,opts:[{label:'Oat Milk Latte',price:0,default:true},{label:'Signature Espresso',price:0},{label:'Matcha Haze',price:30},{label:'Cold Brew',price:30}]},
    {key:'food',label:'Food Choice',multi:false,opts:[{label:'Butter Croissant',price:0,default:true},{label:'Avocado Toast',price:70},{label:'Overnight Oats',price:0}]},
    {key:'milk',label:'Milk (for coffee)',multi:false,opts:[{label:'Oat Milk',price:0,default:true},{label:'Regular',price:-25},{label:'Almond',price:0}]},
    {key:'top',label:'Add-ons',multi:true,opts:[{label:'Extra Pup Biscuits',price:40},{label:'Extra Croissant',price:80}]}
  ]},
  salmon:{name:'Salmon Crunchies',base:100,img:'images/salmon-crunchies.jpeg',desc:'Baked salmon treats rich in omega-3 fatty acids.',sections:[
    {key:'qty',label:'Quantity',multi:false,opts:[{label:'Small (5 pcs)',price:0,default:true},{label:'Medium (10 pcs)',price:60},{label:'Large (20 pcs)',price:120}]},
    {key:'flavor',label:'Flavor',multi:false,opts:[{label:'Plain Salmon',price:0,default:true},{label:'Salmon & Dill',price:0},{label:'Salmon & Sweet Potato',price:10}]}
  ]},
  sweetpotato:{name:'Sweet Potato Chews',base:90,img:'images/sweet-potato-chews.jpeg',desc:'Dehydrated sweet potato — chewy, fibrous and naturally sweet.',sections:[
    {key:'qty',label:'Quantity',multi:false,opts:[{label:'Small Pack',price:0,default:true},{label:'Medium Pack',price:50},{label:'Large Pack',price:100}]},
    {key:'style',label:'Style',multi:false,opts:[{label:'Classic Chews',price:0,default:true},{label:'Thin Crisps',price:0},{label:'Mixed',price:0}]}
  ]},
  chickenjerky:{name:'Chicken Banana Jerky',base:120,img:'images/chicken-banana-jerky.jpeg',desc:'Slow-dehydrated chicken + banana strips. No preservatives.',sections:[
    {key:'qty',label:'Quantity',multi:false,opts:[{label:'Small (6 pcs)',price:0,default:true},{label:'Medium (12 pcs)',price:70},{label:'Large (24 pcs)',price:130}]},
    {key:'flavor',label:'Flavor',multi:false,opts:[{label:'Chicken & Banana',price:0,default:true},{label:'Chicken Only',price:0},{label:'Chicken & Apple',price:10}]}
  ]},
  puppypatty:{name:'Pup Patty Meal',base:180,img:'images/pup-patty.jpeg',desc:'Boiled chicken with sweet potato mash. No seasoning, pure protein.',sections:[
    {key:'protein',label:'Protein',multi:false,opts:[{label:'Boiled Chicken',price:0,default:true},{label:'Boiled Egg',price:0},{label:'Paneer',price:20}]},
    {key:'side',label:'Side',multi:false,opts:[{label:'Sweet Potato Mash',price:0,default:true},{label:'Brown Rice',price:0},{label:'Steamed Veggies',price:0}]},
    {key:'size',label:'Portion Size',multi:false,opts:[{label:'Regular',price:0,default:true},{label:'Large',price:50}]}
  ]},
  beefbowl:{name:'Minced Beef Bowl',base:220,img:'images/minced-beef-bowl.jpeg',desc:'Lean minced beef with sweet potato and pumpkin.',sections:[
    {key:'protein',label:'Protein Amount',multi:false,opts:[{label:'Regular',price:0,default:true},{label:'Extra Protein',price:40}]},
    {key:'veg',label:'Vegetables',multi:false,opts:[{label:'Sweet Potato & Pumpkin',price:0,default:true},{label:'Carrots & Peas',price:0},{label:'Mixed Veggies',price:0}]},
    {key:'size',label:'Portion',multi:false,opts:[{label:'Small',price:-40},{label:'Regular',price:0,default:true},{label:'Large',price:50}]}
  ]},
  veggiebowl:{name:'Veggie Pup Bowl',base:150,img:'images/veggie-pup-bowl.jpeg',desc:'Steamed carrots, peas and brown rice. Plant-based goodness.',sections:[
    {key:'veg',label:'Vegetables',multi:false,opts:[{label:'Carrots & Peas',price:0,default:true},{label:'Broccoli & Spinach',price:0},{label:'Mixed Garden',price:10}]},
    {key:'base',label:'Base',multi:false,opts:[{label:'Brown Rice',price:0,default:true},{label:'Quinoa',price:20},{label:'Oats',price:0}]},
    {key:'extra',label:'Health Add-ons',multi:true,opts:[{label:'Flaxseed',price:15},{label:'Pumpkin Puree',price:15},{label:'Turmeric',price:10}]}
  ]},
  muttonbowl:{name:'Mutton & Rice Bowl',base:250,img:'images/mutton-rice-bowl.jpeg',desc:'Slow-cooked mutton with brown rice and bone broth.',sections:[
    {key:'protein',label:'Mutton',multi:false,opts:[{label:'Regular',price:0,default:true},{label:'Extra Mutton',price:60}]},
    {key:'rice',label:'Base',multi:false,opts:[{label:'Brown Rice',price:0,default:true},{label:'White Rice',price:0},{label:'Millet',price:10}]},
    {key:'size',label:'Portion',multi:false,opts:[{label:'Small',price:-50},{label:'Regular',price:0,default:true},{label:'Large',price:60}]}
  ]},
  paneerbowl:{name:'Paneer Pumpkin Bowl',base:160,img:'images/paneer-pumpkin-bowl.jpeg',desc:'Unsalted paneer cubes with steamed pumpkin and spinach.',sections:[
    {key:'paneer',label:'Paneer Portion',multi:false,opts:[{label:'Regular',price:0,default:true},{label:'Extra Paneer',price:40}]},
    {key:'veg',label:'Veggies',multi:false,opts:[{label:'Pumpkin & Spinach',price:0,default:true},{label:'Pumpkin & Peas',price:0},{label:'Mixed Veg',price:10}]},
    {key:'extra',label:'Add-ons',multi:true,opts:[{label:'Flaxseed',price:15},{label:'Chia Seeds',price:15}]}
  ]},
  herbwater:{name:'Herb Infused Water Bowl',base:50,img:'images/herb-infused-water.jpeg',desc:'Fresh water with dog-safe chamomile and mint.',sections:[
    {key:'herb',label:'Herb Blend',multi:false,opts:[{label:'Chamomile & Mint',price:0,default:true},{label:'Lavender',price:0},{label:'Rosehip',price:10}]},
    {key:'size',label:'Bowl Size',multi:false,opts:[{label:'Small',price:0,default:true},{label:'Large',price:20}]}
  ]},
  coconutbroth:{name:'Coconut Turmeric Broth',base:70,img:'images/coconut-turmeric-broth.jpeg',desc:'Dog-safe coconut milk with turmeric and ginger.',sections:[
    {key:'temp',label:'Temperature',multi:false,opts:[{label:'Warm',price:0,default:true},{label:'Room Temp',price:0},{label:'Chilled',price:0}]},
    {key:'size',label:'Size',multi:false,opts:[{label:'Regular',price:0,default:true},{label:'Large',price:30}]},
    {key:'extra',label:'Add-ons',multi:true,opts:[{label:'Extra Ginger',price:0},{label:'Cinnamon',price:0},{label:'Bone Broth Mix',price:30}]}
  ]},
  tunabites:{name:'Tuna Banana Bites',base:110,img:'images/tuna-banana-bites.jpeg',desc:'Baked tuna and mashed banana bites. Omega-3 rich.',sections:[
    {key:'qty',label:'Quantity',multi:false,opts:[{label:'6 pieces',price:0,default:true},{label:'12 pieces',price:60},{label:'24 pieces',price:120}]},
    {key:'flavor',label:'Flavor',multi:false,opts:[{label:'Tuna & Banana',price:0,default:true},{label:'Tuna & Sweet Potato',price:10},{label:'Plain Tuna',price:0}]}
  ]},
};

let csKey='',csBase=0,csSel={},csAddon={};
function openCustomize(key){
  const cfg=customConfigs[key];if(!cfg){showToast('Coming soon!');return;}
  csKey=key;csBase=cfg.base;csSel={};csAddon={};
  cfg.sections.forEach(s=>{if(!s.multi){const d=s.opts.find(o=>o.default);if(d)csSel[s.key]=d;}});
  document.getElementById('csImg').src=cfg.img;
  document.getElementById('csTitle').textContent=cfg.name;
  document.getElementById('csBasePrice').textContent='Base: ₹'+cfg.base;
  document.getElementById('csItemDesc').textContent=cfg.desc;
  const body=document.getElementById('csBody');body.innerHTML='';
  cfg.sections.forEach((sec,si)=>{
    const d=document.createElement('div');d.className='cs-section';
    d.innerHTML=`<div class="cs-section-lbl">${si+1}. ${sec.label.toUpperCase()} <span class="cs-section-note">${sec.multi?'Pick any':'Choose one'}</span></div><div class="cs-opts" id="co_${sec.key}"></div>${si<cfg.sections.length-1?'<div class="cs-divider"></div>':''}`;
    body.appendChild(d);
    sec.opts.forEach(opt=>{
      const b=document.createElement('button');b.className='cs-opt';
      const ps=opt.price>0?'+':''
      b.innerHTML=opt.label+(opt.price!==0?` <span class="cs-price-badge">${ps}₹${opt.price}</span>`:'');
      if(!sec.multi&&csSel[sec.key]===opt)b.classList.add('sel');
      b.onclick=()=>{
        if(!sec.multi){document.getElementById('co_'+sec.key).querySelectorAll('.cs-opt').forEach(x=>x.classList.remove('sel'));b.classList.add('sel');csSel[sec.key]=opt;}
        else{if(b.classList.contains('sel-multi')){b.classList.remove('sel-multi');delete csAddon[sec.key+'_'+opt.label];}else{b.classList.add('sel-multi');csAddon[sec.key+'_'+opt.label]=opt.price;}}
        updateCSTotal();
      };
      document.getElementById('co_'+sec.key).appendChild(b);
    });
  });
  updateCSTotal();
  document.getElementById('customOverlay').classList.add('open');
  document.body.style.overflow='hidden';
  const bar=document.getElementById('cartBar');if(bar)bar.style.display='none';
}
function updateCSTotal(){
  let t=csBase;const parts=[];
  Object.values(csSel).forEach(o=>{if(o&&o.price!==0){t+=o.price;parts.push((o.price>0?'+':'')+'₹'+o.price);}});
  Object.values(csAddon).forEach(p=>{t+=p;if(p!==0)parts.push((p>0?'+':'')+'₹'+p);});
  document.getElementById('csTotalVal').textContent='₹'+Math.max(0,t);
  document.getElementById('csBreakdown').textContent=parts.length?'Base ₹'+csBase+' '+parts.join(' '):'';
}
function addCustomizedToCart(){
  const cfg=customConfigs[csKey];if(!cfg)return;
  let t=csBase;
  Object.values(csSel).forEach(o=>{if(o)t+=o.price;});
  Object.values(csAddon).forEach(p=>{t+=p;});
  t=Math.max(0,t);
  const extras=Object.values(csSel).filter(o=>o&&!o.default).map(o=>o.label);
  const name=cfg.name+(extras.length?' ('+extras.join(', ')+')':'');
  addToCart(name,t);closeCustomize();
}
function closeCustomize(e){
  if(e&&e.target!==document.getElementById('customOverlay'))return;
  document.getElementById('customOverlay').classList.remove('open');
  document.body.style.overflow='';
  updateCartBar();
}
function buildCustomizeOverlay(){
  return `<div class="custom-overlay" id="customOverlay" onclick="closeCustomize(event)">
  <div class="custom-sheet">
    <div class="cs-handle"></div>
    <div class="cs-head">
      <div class="cs-thumb"><img id="csImg" src="" alt=""></div>
      <div><div class="cs-title" id="csTitle"></div><div class="cs-base-price" id="csBasePrice"></div><div class="cs-desc" id="csItemDesc"></div></div>
    </div>
    <div class="cs-body" id="csBody"></div>
    <div class="cs-footer">
      <div><div class="cs-total-lbl">Total</div><div class="cs-total-val" id="csTotalVal">₹0</div><div class="cs-breakdown" id="csBreakdown"></div></div>
      <button class="cs-add-btn" onclick="addCustomizedToCart()">Add to Order 🛒</button>
    </div>
  </div>
</div>`;
}

// ── WISHLIST ────────────────────────────────────────────
function getWishlistKey(){const u=getUser();return u?'pbWish_'+u.email:'pbWish_guest';}
function getWishlist(){try{return JSON.parse(localStorage.getItem(getWishlistKey())||'[]');}catch(e){return[];}}
function saveWishlist(w){localStorage.setItem(getWishlistKey(),JSON.stringify(w));}
function isWishlisted(key){return getWishlist().some(i=>i.key===key);}
function addToWishlist(item){
  const w=getWishlist();
  if(w.some(i=>i.key===item.key)){showToast('💖 Already in wishlist!');return false;}
  w.push(item);saveWishlist(w);showToast('💖 Saved to wishlist!');return true;
}
function removeFromWishlist(key){
  saveWishlist(getWishlist().filter(i=>i.key!==key));
  showToast('💔 Removed from wishlist');
}
function toggleWishlistItem(item){
  if(isWishlisted(item.key)){removeFromWishlist(item.key);return false;}
  return addToWishlist(item);
}

// ── SCROLL & REVEAL ────────────────────────────────────
window.addEventListener('scroll',()=>{
  const n=document.getElementById('mainNav');
  if(n)n.classList.toggle('scrolled',scrollY>40);
});
document.addEventListener('DOMContentLoaded',()=>{
  const ro=new IntersectionObserver(es=>es.forEach((e,i)=>{if(e.isIntersecting)setTimeout(()=>e.target.classList.add('vis'),i*80);}),{threshold:.1});
  document.querySelectorAll('.reveal').forEach(el=>ro.observe(el));
  updateCartBar();
});