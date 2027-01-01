// Presentation layer: builds each module's forms and lists from this table.
const CHOICES = {kind:['lost','found'], place:['Library','Classroom','Cafe table'], slot:['09:00','11:00','13:00','15:00'],
  blood_group:['A+','A-','B+','B-','AB+','AB-','O+','O-'], weekday:['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday']};
const statusButtons = ['open','in progress','fixed'].map(v => [v, 'status', v]);
const MODULES = {
  'Campus Fix': [{t:'reports', title:'Report a problem', f:['category','location','description'], photo:true, search:true, show:['ref','category','location','description','status'], acts:(r,s) => s ? statusButtons : []}],
  'Lost and Found': [{t:'items', title:'Lost and found items', f:['kind','item','place','contact'], photo:true, search:true, show:['kind','item','place','contact','status'], acts:(r,s) => s && r.status === 'open' ? [['Mark returned','returned']] : []}],
  'Slot Booking': [{t:'slots', title:'Free slots (pick a date; today is shown first)', show:['place','day','slot','free']},
    {t:'bookings', title:'Book a slot', f:['place','day','slot'], show:['place','day','slot'], acts:(r,s,me) => r.owner === me ? [['Cancel','cancel']] : []}],
  'Blood Donation': [{t:'donations', title:'Donation events', staff:true, f:['title','day','venue'], show:['title','day','venue','status'], acts:(r,s) => s && r.status === 'pending' ? [['Approve','approve']] : []},
    {t:'donors', title:'Donors', f:['blood_group','phone'], search:true, show:['owner','blood_group','phone']}],
  'Timetable and Events': [{t:'classes', title:'My classes', f:['weekday','start_time','subject'], show:['weekday','start_time','subject'], acts:() => [['Remove','remove']]},
    {t:'events', title:'Upcoming events', staff:true, f:['title','day'], show:['title','day']}],
  'Tutor Finder': [{t:'offers', title:'Offer or find tutoring', f:['subject','availability'], search:true, show:['owner','subject','availability'], ask:true},
    {t:'requests', title:'Tutoring requests', show:['owner','tutor','subject','message','status'], acts:(r,s) => s && r.status === 'pending' ? [['Accept','decide','accepted'],['Decline','decide','declined']] : []}],
  'Notifications': [{t:'notifications', title:'Notifications', show:['message']}]
};
const $ = id => document.getElementById(id);
let me, current = 'Campus Fix';

async function api(route, body, query = '') {
  const options = body && {method:'POST', headers:{'X-Requested-With':'campus360'}, body};
  let res, data;
  try {
    res = await fetch(`api.php?r=${route}${query}`, options);
    data = await res.json();
  } catch {
    $('msg').textContent = location.protocol === 'file:'
      ? 'Do not double-click index.html. Start the PHP server and open http://localhost:8000'
      : `Server problem${res ? ` (status ${res.status})` : ''}: check that api.php is in the same folder as index.html, PHP is running and the database is set up.`;
    return null;
  }
  $('msg').textContent = data.error || '';
  if (res.ok && body && !['login','logout','register'].includes(route)) toast('Saved successfully ✓');
  return res.ok ? data : null;
}
function toast(text) { const t = el('div', document.body, text, {className:'toast'}); setTimeout(() => t.remove(), 2500); }
const INFO = {'Campus Fix':'Report damage or café problems and track them', 'Lost and Found':'Post and search lost items',
  'Slot Booking':'Reserve a study space', 'Blood Donation':'Join events and find donors', 'Timetable and Events':'Your classes and campus events',
  'Tutor Finder':'Offer or ask for tutoring', 'Notifications':'Updates made for you'};
function home() {
  current = 'Home'; $('page').replaceChildren(); $('msg').textContent = '';
  [...$('tabs').children].forEach(b => b.className = b.textContent === 'Home' ? 'on' : '');
  const banner = el('div', $('page'), '', {className:'banner'});
  el('p', banner, `Welcome, ${me.name}`, {className:'eyebrow'});
  el('h2', banner, 'What do you need today?');
  const grid = el('div', $('page'), '', {className:'grid'});
  Object.entries(INFO).forEach(([name, text], i) => {
    const tile = el('button', grid, '', {className:'tile'});
    el('span', tile, '0' + (i + 1), {className:'num'}); el('strong', tile, name); el('small', tile, text);
    tile.onclick = () => show(name);
  });
}
const form = values => { const f = new FormData(); Object.entries(values).forEach(([k, v]) => f.append(k, v)); return f; };
function el(tag, parent, text = '', props = {}) { const e = Object.assign(document.createElement(tag), {textContent:text}, props); parent.append(e); return e; }

function addForm(box, s) {
  const f = el('form', box);
  for (const name of s.f) {
    const choices = name === 'place' && s.t !== 'bookings' ? null : CHOICES[name];
    const input = el(choices ? 'select' : 'input', f, '', {name, required:true, ariaLabel:name});
    if (choices) choices.forEach(c => el('option', input, c));
    else { input.placeholder = name.replace('_', ' '); if (name === 'day') input.type = 'date'; if (name === 'start_time') input.type = 'time'; }
  }
  if (s.photo) el('input', f, '', {type:'file', name:'photo', accept:'image/png,image/jpeg', ariaLabel:'photo'});
  el('button', f, 'Add');
  f.onsubmit = async e => { e.preventDefault(); if (await api(s.t, new FormData(f))) show(current); };
}

async function list(box, s, word = '', day = '') {
  const rows = await api(s.t, null, '&q=' + encodeURIComponent(word) + (day && '&day=' + day)) || [];
  box.replaceChildren();
  if (!rows.length) el('p', box, 'No entries found');
  for (const r of rows) {
    const card = el('div', box, '', {className:'card'});
    for (const k of s.show) {
      const field = el('div', card); el('small', field, k.replace('ref', 'reference').replace('_', ' '));
      el('span', field, r[k], {className: k === 'status' ? 'badge' : ''});
    }
    if (r.photo) el('img', card, '', {src:'uploads/' + r.photo, alt:'Attached photo'});
    for (const [label, action, value = ''] of (s.acts ? s.acts(r, me.role === 'staff', me.name) : []))
      el('button', card, label).onclick = async () => { if (await api(`${s.t}/${action}`, form({id:r.id, value}))) show(current); };
    if (s.ask && r.owner !== me.name) el('button', card, 'Send request').onclick = async () => {
      const message = prompt('Your message to the tutor');
      if (message && await api('requests', form({offer_id:r.id, message}))) show(current);
    };
  }
}

function show(name) {
  current = name; $('page').replaceChildren();
  [...$('tabs').children].forEach(b => b.className = b.textContent === name ? 'on' : '');
  for (const s of MODULES[name]) {
    const box = el('section', $('page')); el('h2', box, s.title);
    if (s.f && (!s.staff || me.role === 'staff')) addForm(box, s);
    const results = el('div', box);
    if (s.t === 'slots') { const d = el('input', box, '', {type:'date', ariaLabel:'Show free slots for date'}); box.insertBefore(d, results); d.onchange = () => list(results, s, '', d.value); }
    if (s.search) { const i = el('input', box, '', {placeholder:'Search', ariaLabel:'Search'}); box.insertBefore(i, results); i.oninput = () => list(results, s, i.value); }
    list(results, s);
  }
}

function start(user) {
  me = user; $('landing').hidden = true; $('app').hidden = false; $('logout').hidden = false;
  $('who').textContent = `${me.name} (${me.role})`; $('tabs').replaceChildren();
  el('button', $('tabs'), 'Home').onclick = home;
  Object.keys(MODULES).forEach(n => el('button', $('tabs'), n).onclick = () => show(n));
  home();
}
$('login').onsubmit = async e => {
  e.preventDefault();
  const data = new FormData(e.target);
  if (e.submitter.value === 'register' && !await api('register', data)) return;
  const user = await api('login', data);
  if (user) start(user);
};
$('logout').onclick = async () => { await api('logout', form({})); location.reload(); };
// Restore an existing session. "Not logged in" is normal here, so only server faults are shown.
fetch('api.php?r=me').then(async r => {
  if (r.ok) start(await r.json());
  else if (r.status === 404) $('msg').textContent = 'api.php was not found. Put it in the same folder as index.html.';
}).catch(() => api('me'));
