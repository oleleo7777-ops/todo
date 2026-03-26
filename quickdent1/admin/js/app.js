// Global appointment management state (single, clean definition)
const AppState = {
  appointments: [],

  addAppointment(newAppointment) {
    const appointment = { id: Math.max(...this.appointments.map(a => a.id), 0) + 1, ...newAppointment, status: 'Pending' };
    this.appointments.unshift(appointment);
    this.notifyListeners();
    return appointment;
  },

  updateAppointmentStatus(id, status) {
    const apt = this.appointments.find(a => a.id === id);
    if (apt) { apt.status = status; this.notifyListeners(); }
  },

  updateAppointment(id, fields) {
    const apt = this.appointments.find(a => a.id === id);
    if (apt) { Object.assign(apt, fields); this.notifyListeners(); }
  },

  deleteAppointment(id) { this.appointments = this.appointments.filter(a => a.id !== id); this.notifyListeners(); },

  getAppointmentsByStatus(status) { return this.appointments.filter(a => a.status === status); },
  getPendingRequests() { return this.getAppointmentsByStatus('Pending'); },
  getTodaysAppointments() { 
    const today = new Date().toISOString().split('T')[0];
    return this.appointments.filter(a => {
      const aptDate = (a.appointment_date || '').split('T')[0];
      return aptDate === today && a.status === 'Approved';
    });
  },

  listeners: [],
  subscribe(callback) { this.listeners.push(callback); },
  notifyListeners() { this.listeners.forEach(cb => cb()); }
};

// Persistence to localStorage
function loadState() {
  try {
    const saved = localStorage.getItem('quickdent_appointments');
    if (saved) AppState.appointments = JSON.parse(saved);
  } catch (e) { /* ignore */ }
}

function saveState() {
  try {
    localStorage.setItem('quickdent_appointments', JSON.stringify(AppState.appointments));
  } catch (e) { /* ignore */ }
}

AppState.subscribe(saveState);
loadState();

// Load appointments from server
async function loadAppointmentsFromServer() {
  try {
    const apiBase = window.QD_ADMIN_API_BASE ? window.QD_ADMIN_API_BASE : (window.location.pathname.replace(/\/[^\/]*$/, '') + '/backend/');
    const res = await fetch(apiBase + 'appointments.php?action=list');
    if (res.ok) {
      const appointments = await res.json();
      if (Array.isArray(appointments)) {
        AppState.appointments = appointments;
        AppState.notifyListeners();
      }
    }
  } catch (e) {
    console.error('Failed to load appointments from server:', e);
  }
}

// Try to load from server on page load
loadAppointmentsFromServer();

// Non-blocking server helpers (optional). These will not break if no server is present.
async function serverCreate(payload) {
  try {
    const apiBase = window.QD_ADMIN_API_BASE ? window.QD_ADMIN_API_BASE : (window.location.pathname.replace(/\/[^\/]*$/, '') + '/backend/');
    const res = await fetch(apiBase + 'appointments.php?action=create', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    return res.ok ? await res.json() : null;
  } catch (e) {
    return null;
  }
}

async function serverUpdate(payload) {
  try {
    const apiBase = window.QD_ADMIN_API_BASE ? window.QD_ADMIN_API_BASE : (window.location.pathname.replace(/\/[^\/]*$/, '') + '/backend/');
    const res = await fetch(apiBase + 'appointments.php?action=update', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
      credentials: 'include'
    });
    return res.ok ? await res.json() : null;
  } catch (e) {
    return null;
  }
}

async function serverDelete(id) {
  try {
    const apiBase = window.QD_ADMIN_API_BASE ? window.QD_ADMIN_API_BASE : (window.location.pathname.replace(/\/[^\/]*$/, '') + '/backend/');
    const res = await fetch(apiBase + 'appointments.php?action=delete', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id }),
      credentials: 'include'
    });
    return res.ok ? await res.json() : null;
  } catch (e) {
    return null;
  }
}

// Hook AppState.addAppointment to optionally post to server
const _addAppointment = AppState.addAppointment.bind(AppState);
AppState.addAppointment = function(newAppointment) {
  const apt = _addAppointment(newAppointment);
  serverCreate(apt).catch(() => {});
  return apt;
};


// Hook update to call server (fire-and-forget)
const _updateAppointmentStatus = AppState.updateAppointmentStatus.bind(AppState);
AppState.updateAppointmentStatus = function(id, status) {
  _updateAppointmentStatus(id, status);
  serverUpdate({ id, status }).catch(() => {});
};

const _deleteAppointment = AppState.deleteAppointment.bind(AppState);
AppState.deleteAppointment = function(id) {
  _deleteAppointment(id);
  serverDelete(id).catch(() => {});
};

// Admin sidebar toggle (for small screens)
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('adminSidebarToggle');
  const overlay = document.getElementById('adminSidebarOverlay');
  const sidebar = document.querySelector('.sidebar');
  const appRoot = document.getElementById('app') || document.body;

  function openSidebar() {
    sidebar && sidebar.classList.add('open');
    if (overlay) { overlay.classList.add('active'); overlay.style.display = 'block'; }
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    sidebar && sidebar.classList.remove('open');
    if (overlay) { overlay.classList.remove('active'); overlay.style.display = 'none'; }
    document.body.style.overflow = '';
  }

  if (toggle) toggle.addEventListener('click', (e) => { e.stopPropagation(); sidebar && sidebar.classList.contains('open') ? closeSidebar() : openSidebar(); });
  if (overlay) overlay.addEventListener('click', closeSidebar);
  window.addEventListener('resize', () => { if (window.innerWidth > 900) closeSidebar(); });
});

// add close button for admin sidebar when open
function ensureAdminClose() {
  const sidebar = document.querySelector('.sidebar');
  if (!sidebar) return;
  if (!sidebar.querySelector('.close-sidebar')) {
    const btn = document.createElement('button');
    btn.className = 'close-sidebar';
    btn.type = 'button';
    btn.setAttribute('aria-label', 'Close menu');
    btn.innerHTML = '&times;';
    btn.addEventListener('click', () => sidebar.classList.remove('open'));
    sidebar.insertBefore(btn, sidebar.firstChild);
  }
}
document.addEventListener('DOMContentLoaded', () => { ensureAdminClose(); });

// --- Medical notifications UI ---
async function fetchMedicalNotifications() {
  try {
    const apiBase = window.QD_ADMIN_API_BASE ? window.QD_ADMIN_API_BASE : (window.location.pathname.replace(/\/[^\/]*$/, '') + '/backend/');
    const res = await fetch(apiBase + 'medical_notifications.php?action=list', { credentials: 'include' });
    if (!res.ok) return [];
    const data = await res.json();
    return Array.isArray(data) ? data : [];
  } catch (e) { return []; }
}

function renderNotificationUI(items) {
  let container = document.getElementById('adminNotificationsRoot');
  if (!container) {
    container = document.createElement('div');
    container.id = 'adminNotificationsRoot';
    container.style.position = 'fixed';
    container.style.top = '12px';
    container.style.right = '16px';
    container.style.zIndex = '9999';
    container.style.fontFamily = 'Poppins, sans-serif';
    document.body.appendChild(container);
  }
  const unread = items.filter(i => Number(i.is_read) === 0);
  container.innerHTML = `
    <div style="position:relative">
      <button id="notifBell" class="notif-bell" style="background:#fff;border:1px solid #e6e6e6;padding:8px 12px;border-radius:999px;cursor:pointer;display:flex;align-items:center;gap:8px;box-shadow:0 2px 6px rgba(0,0,0,0.06);">
        <span style="font-weight:600">Notifications</span>
        <span style="background:#ef4444;color:#fff;padding:4px 8px;border-radius:999px;font-size:0.9em">${unread.length}</span>
      </button>
      <div id="notifDropdown" style="display:none;position:absolute;right:0;top:44px;width:360px;background:#fff;border:1px solid #eee;border-radius:10px;box-shadow:0 8px 30px rgba(0,0,0,0.08);overflow:hidden;">
        <div style="padding:8px 12px;border-bottom:1px solid #f5f5f5;font-weight:700">Recent notifications</div>
        <div id="notifList" style="max-height:320px;overflow:auto;padding:8px"></div>
        <div style="padding:8px;border-top:1px solid #f5f5f5;text-align:right"><button id="markAllReadBtn" class="btn">Mark all read</button></div>
      </div>
    </div>`;

  const listRoot = container.querySelector('#notifList');
  listRoot.innerHTML = items.slice(0, 10).map(it => {
    const time = new Date(it.created_at).toLocaleString();
    const bold = Number(it.is_read) === 0 ? 'font-weight:700' : 'color:#666';
    const patient = it.patient_name || (it.username || 'User');
    const contact = it.contact || '-';
    const meta = it.meta ? (typeof it.meta === 'object' ? JSON.stringify(it.meta) : it.meta) : '';
    return `<div style="padding:8px;border-bottom:1px solid #fafafa;display:flex;justify-content:space-between;gap:8px;align-items:center"><div style="flex:1"><div style="${bold}">${escapeHtml(it.message)} — ${escapeHtml(patient)}</div><div style="font-size:0.85em;color:#666;margin-top:4px">Contact: ${escapeHtml(contact)} • ${escapeHtml(time)}</div></div><div style="flex:0 0 auto;margin-left:8px"><button class="markReadBtn" data-id="${it.id}" style="padding:6px 10px;border-radius:6px;border:0;background:#0f6a6a;color:#fff">Open</button></div></div>`;
  }).join('');

  // Wire dropdown toggle
  const bell = container.querySelector('#notifBell');
  const dropdown = container.querySelector('#notifDropdown');
  bell.onclick = () => { dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none'; };

  // Wire open buttons
  container.querySelectorAll('.markReadBtn').forEach(btn => btn.addEventListener('click', async (e) => {
    const id = e.currentTarget.getAttribute('data-id');
    const apiBase = window.QD_ADMIN_API_BASE ? window.QD_ADMIN_API_BASE : (window.location.pathname.replace(/\/[^\/]*$/, '') + '/backend/');
    // mark read via API
    try { await fetch(apiBase + 'medical_notifications.php?action=mark_read', { method: 'POST', credentials: 'include', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id: Number(id) }) }); } catch (err) {}
    // refresh
    initNotifications();
    // navigate to appointments to inspect (admin UI)
    if (window.Router) { window.Router.navigate('appointments'); }
  }));

  const markAll = container.querySelector('#markAllReadBtn');
  if (markAll) markAll.onclick = async () => {
    const apiBase = window.QD_ADMIN_API_BASE ? window.QD_ADMIN_API_BASE : (window.location.pathname.replace(/\/[^\/]*$/, '') + '/backend/');
    for (const it of items) {
      if (Number(it.is_read) === 0) {
        try { await fetch(apiBase + 'medical_notifications.php?action=mark_read', { method: 'POST', credentials: 'include', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id: Number(it.id) }) }); } catch (e) {}
      }
    }
    initNotifications();
  };
}

function escapeHtml(s) { return String(s||'').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]); }

async function initNotifications() {
  const items = await fetchMedicalNotifications();
  renderNotificationUI(items);
}

// Start polling notifications every 30s
document.addEventListener('DOMContentLoaded', () => { initNotifications(); setInterval(initNotifications, 30000); });
