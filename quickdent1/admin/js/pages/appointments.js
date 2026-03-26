const AppointmentsPage = {
  selectedId: null,
  currentFilter: 'All',
  activeTab: 'Bookings',
  detailPollTimer: null,
  

  apiBase() {
    if (typeof window.QD_ADMIN_API_BASE !== 'undefined' && window.QD_ADMIN_API_BASE) {
      return String(window.QD_ADMIN_API_BASE).replace(/\/?$/, '/');
    }
    // Fallback: compute site root from current pathname (keep first two path segments)
    try {
      const parts = window.location.pathname.split('/');
      // parts[0] is empty because pathname starts with '/'
      const root = parts.slice(0, 3).join('/'); // e.g. '/quickdent1/quickdent1'
      return (root ? (root.replace(/\/$/, '') + '/') : '/') ;
    } catch (e) {
      return '/';
    }
  },

  async loadFromServer() {
    try {
      const url = this.apiBase() + 'backend/appointments.php?action=list';
      const response = await fetch(url);
      if (!response.ok) return;
      const data = await response.json();
      if (Array.isArray(data)) AppState.appointments = data;
    } catch (e) {
      console.error('Appointments load error:', e);
    }
  },

  parseTo24h(timeStr) {
    if (!timeStr) return null;
    const t = timeStr.trim().toLowerCase();
    const m = t.match(/^(\d{1,2}):(\d{2})\s*(am|pm)?$/);
    if (!m) return null;
    let hh = parseInt(m[1], 10);
    const mm = m[2];
    const mer = m[3];
    if (mer === 'pm' && hh !== 12) hh += 12;
    if (mer === 'am' && hh === 12) hh = 0;
    return `${String(hh).padStart(2, '0')}:${mm}`;
  },

  buildRange(dateISO, timeAny, durMin = 30) {
    const t24 = (timeAny && /am|pm/i.test(timeAny)) ? this.parseTo24h(timeAny) : (timeAny || null);
    if (!dateISO || !t24) return { dateLabel: '—', rangeLabel: '—' };
    const [hh, mm] = t24.split(':').map(Number);
    const start = new Date(`${dateISO}T${String(hh).padStart(2,'0')}:${String(mm).padStart(2,'0')}:00`);
    const end = new Date(start.getTime() + (durMin || 30) * 60000);
    return {
      dateLabel: start.toLocaleDateString([], { month:'short', day:'numeric'}),
      rangeLabel: `${start.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})} - ${end.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}`
    };
  },

  async render() {
    await this.loadFromServer();
    await this.fetchTimeSlots();
    const filters = ['All', 'Pending', 'Approved', 'Cancelled'];
    const selectedApt = this.selectedId ? AppState.appointments.find(a => a.id === this.selectedId) : null;

    return `
    <div class="app-shell">
      <aside class="sidebar">
        <div class="sidebar-brand"><img src="../../public/images/qcklogo.png" class="brand-logo-img" alt="QuickDent"><span class="brand-text">QuickDent</span></div>
        <nav class="sidebar-nav">
          <button class="nav-item" data-page="dashboard"><span class="nav-icon">📊</span><span class="nav-label">Dashboard</span></button>
          <button class="nav-item nav-item--active" data-page="appointments"><span class="nav-icon">📅</span><span class="nav-label">Appointments</span></button>
          
        </nav>
      </aside>

      <div class="main-area">
        <header class="top-bar">
          <div class="top-left">
            <p class="top-subtitle">${new Date().toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })}</p>
            <h1 class="page-title">Appointments</h1>
          </div>
        </header>

        <div class="appointments-page-wrapper">
          <div class="appointments-top-nav" style="display:flex;gap:10px;margin: 1.25rem 2rem 1rem;">
            <button class="tab-btn ${this.activeTab === 'Bookings' ? 'active' : ''}" data-tab="Bookings">Bookings</button>
            <button class="tab-btn ${this.activeTab === 'Calendar' ? 'active' : ''}" data-tab="Calendar">Calendar</button>
            
          </div>

          ${this.activeTab === 'Bookings' ? `
            <div class="appointments-filter-bar" style="display:flex; gap:8px; margin: 0 2rem 1rem; align-items:center;">
              <div style="display:flex; gap:8px;">${filters.map(f => `<button class="pill ${this.currentFilter === f ? 'active' : ''}" data-status="${f}">${f}</button>`).join('')}</div>
            </div>

            <div class="appointments-content-area" style="display:grid; grid-template-columns: 1.2fr 0.9fr; gap: 18px; margin: 0 2rem 2rem;">
              <div class="appointments-table-wrapper">
                <table class="appointments-table">
                  <thead>
                    <tr>
                      <th>Sr. No</th>
                      <th>Date</th>
                      <th>Time</th>
                      <th>Name</th>
                      <th>Contact</th>
                      <th>Reason</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    ${AppState.appointments
                      .filter(a => this.currentFilter === 'All' || (this.currentFilter === 'Approved' ? (a.status === 'Approved' || a.status === 'Confirmed') : a.status === this.currentFilter))
                      .map((apt, idx) => `
                        <tr data-id="${apt.id}">
                          <td>${String(idx + 1).padStart(2, '0')}</td>
                          <td>${new Date(apt.appointment_date).toLocaleDateString([], { month: '2-digit', day: '2-digit', year: 'numeric' })}</td>
                          <td>${apt.appointment_time_24 ? apt.appointment_time_24.substring(0, 5) : (apt.time || '-')}</td>
                          <td>${apt.patient || '-'}</td>
                          <td>${apt.contact || '-'}</td>
                          <td>${apt.reason || '-'}</td>
                          <td class="action-cell">
                                <span class="status-badge status-${(apt.status === 'Confirmed' ? 'Approved' : apt.status).toLowerCase()}">${apt.status === 'Confirmed' ? 'Approved' : apt.status}</span>
                          </td>
                        </tr>`
                      ).join('')}
                  </tbody>
                </table>
              </div>

              <div class="detail-section">
                <div class="detail-card">
                  ${selectedApt ? (() => {
                    const { dateLabel, rangeLabel } = this.buildRange(selectedApt.appointment_date, selectedApt.appointment_time_24 || selectedApt.time, selectedApt.duration_min);
                    const displayRange = dateLabel === '—' ? 'Date/time TBD' : `${dateLabel} ${rangeLabel}`;
                    const isPending = selectedApt.status === 'Pending';

                    return `
                      <div class="detail-header">
                        <h3 class="patient-name">${((selectedApt.patient || '').toString().trim().split(' ')[0]) || selectedApt.patient || 'Guest'}</h3>
                        <p class="patient-time">${displayRange} · ${selectedApt.reason || ''}</p>
                        <div class="detail-buttons">
                          <button class="btn-secondary reschedule-btn">Reschedule</button>
                          ${isPending ? `<button class="btn-primary confirm-detail-btn">Approve</button>` : ''}
                          <button id="cancelDetailBtn" class="btn-secondary cancel-detail-btn">Cancel</button>
                          <button class="btn-secondary remove-detail-btn">Remove</button>
                        </div>
                      </div>
                      <div class="status-section">
                        <p class="status-label">Status</p>
                        <span class="status-badge">${selectedApt.status === 'Confirmed' ? 'Approved' : selectedApt.status}</span>
                      </div>

                        <div class="detail-section-content">
                          <h4>Reason for visit</h4>
                          <p>${selectedApt.reason || '—'}</p>
                        </div>

                        <div id="patientExtraInfo" class="detail-section-content" style="margin-top:12px;">
                          <h4>Patient Info</h4>
                          <p><strong>Last Name:</strong> <span data-field="last_name">—</span></p>
                          <p><strong>First Name:</strong> <span data-field="first_name">—</span></p>
                          <p><strong>Middle Name:</strong> <span data-field="middle_name">—</span></p>
                          <p><strong>Contact:</strong> <span data-field="contact">${selectedApt.contact || '—'}</span></p>
                          <p><strong>Email:</strong> <span data-field="email">—</span></p>
                          <p><strong>Gender:</strong> <span data-field="gender">—</span></p>
                          <p><strong>Age:</strong> <span data-field="age">—</span></p>
                          <p><strong>Address:</strong> <span data-field="address">—</span></p>
                          <h4 style="margin-top:8px;">Medical History</h4>
                          <div data-field="medical">Loading...</div>
                        </div>

                      <!-- Reschedule modal -->
                      <div class="modal-overlay" id="rescheduleModal" style="display:none;">
                        <div class="modal-card">
                          <div class="modal-header">
                            <h3>Reschedule appointment</h3>
                            <button class="modal-close">✕</button>
                          </div>
                          <div class="modal-body">
                            <div class="modal-field">
                              <label>Date</label>
                              <input type="date" id="rescheduleDate" value="${selectedApt.appointment_date || ''}">
                            </div>
                            <div class="modal-field">
                              <label>Time</label>
                              <select id="rescheduleTime">
                                ${['08:00','08:30','09:00','09:30','10:00','10:30','11:00','13:00','13:30','14:00','14:30','15:00'].map(t => {
                                  const selected = (selectedApt.appointment_time_24 || this.parseTo24h(selectedApt.time || '')) === t ? 'selected' : '';
                                  return `<option value="${t}" ${selected}>${t}</option>`;
                                }).join('')}
                              </select>
                            </div>
                          </div>
                          <div class="modal-footer">
                            <button class="btn-secondary modal-cancel">Cancel</button>
                            <button class="btn-primary modal-save">Save changes</button>
                          </div>
                        </div>
                      </div>
                    `;
                  })() : `<div class="panel-body--empty">Select an appointment to view details</div>`}
                </div>
              </div>
            </div>
          ` : `
            <div class="calendar-view" style="margin: 1.25rem 2rem;">
              <div class="appointments-filter-bar" style="display:flex; gap:8px; margin-bottom: 1rem;">
                ${filters.map(f => `<button class="pill ${this.currentFilter === f ? 'active' : ''}" data-status="${f}">${f}</button>`).join('')}
              </div>
              <div id="appointments-calendar-root" class="calendar-root"></div>
            </div>
          `}
        </div>
      </div>
    </div>`;
  },

  renderCalendarInside() {
    const root = document.getElementById('appointments-calendar-root');
    if (!root) return;
    const cur = new Date();
    const year = cur.getFullYear();
    const month = cur.getMonth();

    // Build grid Monday-first
    const days = [];
    const leadingEmpty = ((new Date(year, month, 1).getDay() + 6) % 7); // Monday=0
    for (let i = 0; i < leadingEmpty; i++) days.push(null);
    for (let d = 1; d <= new Date(year, month + 1, 0).getDate(); d++) days.push(new Date(year, month, d));
    while (days.length % 7 !== 0) days.push(null);

    root.innerHTML = '';
    const grid = document.createElement('div');
    grid.className = 'calendar-grid-container';
    grid.style.display = 'grid';
    grid.style.gridTemplateColumns = 'repeat(7, 1fr)';
    grid.style.gap = '12px';

    ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'].forEach(h => {
      const hd = document.createElement('div');
      hd.style.fontWeight = '700'; hd.style.padding = '12px'; hd.style.textAlign = 'center'; hd.style.color = '#fff';
      hd.style.background = 'linear-gradient(135deg, #0f6a6a 0%, #2a8080 100%)'; hd.style.borderRadius = '10px'; hd.textContent = h;
      grid.appendChild(hd);
    });

    days.forEach(day => {
      const cell = document.createElement('div');
      cell.style.minHeight = '140px'; cell.style.borderRadius = '12px'; cell.style.padding = '12px';
      cell.style.background = '#f8fbfc'; cell.style.overflowY = 'auto'; cell.style.maxHeight = '300px';
      cell.style.position = 'relative'; cell.style.border = '1px solid #e7edf2';

      if (!day) { grid.appendChild(cell); return; }

      const dayNum = document.createElement('div');
      dayNum.textContent = day.getDate();
      dayNum.style.fontSize = '1.1rem'; dayNum.style.marginBottom = '8px'; dayNum.style.fontWeight = '700'; dayNum.style.color = '#0b3a40';
      cell.appendChild(dayNum);

      const iso = day.toISOString().slice(0,10);
      const evs = AppState.appointments.filter(a => {
        if (this.currentFilter && this.currentFilter !== 'All' && a.status !== this.currentFilter) return false;
        return a.appointment_date === iso;
      });

      // Simple dot indicator under date (yellow if any booked/confirmed)
      const dots = document.createElement('div');
      dots.style.display = 'flex'; dots.style.gap = '4px'; dots.style.marginBottom = '8px';
      const anyApproved = evs.some(e => e.status === 'Confirmed' || e.status === 'Approved');
      const dot = document.createElement('span');
      dot.style.width = '8px'; dot.style.height = '8px'; dot.style.borderRadius = '999px';
      dot.style.background = anyApproved ? '#f59e0b' : (evs.length ? '#10b981' : '#9ca3af'); // yellow booked, green has events, gray none
      dots.appendChild(dot);
      cell.appendChild(dots);

      evs.forEach(ev => {
        const timeAny = ev.appointment_time_24 || ev.time || '09:00';
        const t24 = (timeAny && /am|pm/i.test(timeAny)) ? this.parseTo24h(timeAny) : timeAny;
        let label = '—';
        if (t24) {
          const [hh, mm] = t24.split(':').map(Number);
          const startDt = new Date(`${iso}T${String(hh).padStart(2,'0')}:${String(mm).padStart(2,'0')}:00`);
          const endDt = new Date(startDt.getTime() + (ev.duration_min || 30) * 60000);
          label = `${startDt.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})} - ${endDt.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}`;
        }

        const evEl = document.createElement('div');
        evEl.className = 'cal-event';
        const statusColor = ev.status === 'Pending' ? '#f59e0b' : (ev.status === 'Confirmed' || ev.status === 'Approved') ? '#4caf50' : ev.status === 'Cancelled' ? '#ef4444' : '#2a8080';
        evEl.style.borderLeft = '4px solid ' + statusColor;
        evEl.innerHTML = '<div class="cal-event-time">' + label + '</div><div class="cal-event-reason">' + (ev.reason || ev.patient || 'Appointment') + '</div>';
        evEl.setAttribute('data-id', ev.id);
        evEl.onclick = (e) => { e.stopPropagation(); this.activeTab = 'Bookings'; this.selectedId = ev.id; Router.navigate('appointments'); };
        cell.appendChild(evEl);
      });

      

      grid.appendChild(cell);
    });

    root.appendChild(grid);
  },

  // Fetch patient info and update the detail panel for a specific appointment id
  async fetchPatientInfo(id) {
    if (!id) return;
    const root = document.getElementById('patientExtraInfo');
    if (!root) return;
    try {
      // local appointment fallback for header (in case API fails)
      const localApt = AppState.appointments ? AppState.appointments.find(a => a.id == id) : null;
      // reset auto-link flag each time panel is refreshed
      try { delete root.dataset.autoLinkAttempted; } catch(e) {}
      // Build fallback candidate URLs to handle different dev server setups
      const candidates = [];
      try {
        const primary = this.apiBase().replace(/\/backend\/?$/, '') + '/backend/';
        candidates.push(primary + 'patient_info.php?id=' + encodeURIComponent(id));
      } catch (e) {}
      candidates.push('../backend/patient_info.php?id=' + encodeURIComponent(id));
      candidates.push('/backend/patient_info.php?id=' + encodeURIComponent(id));
      // derive root from first two path segments as a last resort
      try {
        const parts = window.location.pathname.split('/').filter(Boolean);
        if (parts.length >= 1) {
          const root = '/' + parts.slice(0, Math.min(2, parts.length)).join('/');
          candidates.push(root + '/backend/patient_info.php?id=' + encodeURIComponent(id));
        }
      } catch (e) {}

      let r = null; let body = null; let lastErr = null; let usedUrl = null;
      for (const candidate of candidates) {
        try {
          console.debug('attempting patient_info url=', candidate);
          r = await fetch(candidate, { credentials: 'include' });
          if (r && r.ok) { usedUrl = candidate; body = await r.text(); break; }
          // non-ok: keep last response for logging
          lastErr = r;
        } catch (err) {
          lastErr = err;
        }
      }

      if (!r || !r.ok) {
        console.warn('patient_info fetch failed', lastErr);
        try {
          const headerNameEl = document.querySelector('.patient-name');
          if (headerNameEl) {
            const fallback = localApt && localApt.patient ? String(localApt.patient).split(' ')[0] : null;
            headerNameEl.textContent = fallback || (localApt && (localApt.contact || localApt.patient)) || 'Guest';
          }
        } catch (e) { /* ignore */ }
        // if we got a non-OK response with text, read it for diagnostics
        if (!body && lastErr && lastErr.text) {
          try { body = await lastErr.text(); } catch (e) {}
        }
      }
      // body will be defined when r.ok above
      let j = null;
      try { j = JSON.parse(body); } catch(e) { /* ignore */ }
      if (!r.ok) {
        const el = root.querySelector('[data-field="medical"]');
        const msg = j && j.message ? j.message : (j && j.error ? j.error : 'Failed to load patient info');
        if (el) el.textContent = msg;
        return;
      }
      if (!j) return;
      if (!j.success) {
        const msg = j.message || 'Failed to load patient info';
        const el = root.querySelector('[data-field="medical"]');
        if (el) el.textContent = msg;
        return;
      }

      const p = j.profile || {};
      const mh = j.medical_history || null;
      // Update patient-name header to first name when available
      try {
        const headerNameEl = document.querySelector('.patient-name');
        if (headerNameEl) {
          let firstName = '';
          if (p && (p.first_name || p.firstName)) {
            firstName = p.first_name || p.firstName;
          } else if (j.user && j.user.username) {
            // use first token of username
            firstName = String(j.user.username).split(' ')[0];
          } else if (j.appointment && j.appointment.patient) {
            firstName = String(j.appointment.patient).split(' ')[0];
          }
          if (firstName) headerNameEl.textContent = firstName;
        }
      } catch (e) { /* ignore header update errors */ }
      const set = (k, v) => { const el = root.querySelector(`[data-field="${k}"]`); if (el) el.textContent = v || '—'; };
      set('last_name', p.last_name || p.lastName || '—');
      set('first_name', p.first_name || p.firstName || (j.user && j.user.username) || '—');
      set('middle_name', p.middle_name || p.middleName || '—');
      set('age', (p && (p.age || p.age === 0)) ? p.age : (p && p.age) || '—');
      set('contact', j.appointment.contact || (j.user && (j.user.phone || j.user.email)) || '—');
      set('email', (j.user && j.user.email) || p.email || '—');
      set('gender', p.gender || '—');
      set('address', p.address || '—');

      const mhEl = root.querySelector('[data-field="medical"]');
      if (mhEl) {
        if (!j.user) {
          mhEl.innerHTML = `<div style="color:#999; font-style:italic;">${j.no_user_message || 'No user account found for this appointment'}</div>`;
        } else if (mh) {
          const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"})[c]);
          const a = mh.answers || {};
          const html = `
                <div class="history">
                  <div class="history__patient">
                    <div class="panel-icon">📋</div>
                    <div class="history__text">
                      <h3 class="history__title">Medical history</h3>
                      <p class="history__subtitle">A short summary of relevant health information.</p>
                    </div>
                  </div>

                  <div class="history__grid">
                    <div>
                      <div class="history__info">
                        <p class="history__info-title">General health</p>
                        <p>${esc(a.q1 || mh.general || 'No information provided.')}</p>
                      </div>

                      <div class="history__info">
                        <p class="history__info-title">Current treatment</p>
                        <p>${esc(a.q2 || 'No current treatment recorded')}</p>
                      </div>

                      <div class="history__info">
                        <p class="history__info-title">Maintenance medications</p>
                        <p>${esc(a.q3 || mh.maintenance || 'No maintenance medications listed.')}</p>
                      </div>

                      <div class="history__info">
                        <p class="history__info-title">Hospitalized for a serious illness or surgery</p>
                        <p>${esc(a.q4 || 'No hospitalization or surgery reported')}</p>
                      </div>

                      <div class="history__info">
                        <p class="history__info-title">Other medical conditions</p>
                        <p>${esc(a.q8 || mh.other || '—')}</p>
                      </div>
                    </div>

                    <div>
                      <div class="history__info">
                        <p class="history__info-title">Known allergies</p>
                        <p>${esc(a.q5 || mh.allergies || '—')}</p>
                      </div>

                      <div class="history__info">
                        <p class="history__info-title">Pregnant</p>
                        <p>${esc(a.q6 || (mh.pregnant ? 'Yes' : 'No') || '—')}</p>
                      </div>

                      <div class="history__info">
                        <p class="history__info-title">Last medical check-up</p>
                        <p>${esc(mh.last_check || '—')}</p>
                      </div>

                      <div class="history__info">
                        <p class="history__info-title">Additional notes</p>
                        <p>${esc(mh.notes || '')}</p>
                      </div>
                    </div>
                  </div>
                </div>
              `;
          mhEl.innerHTML = html;
        } else {
          mhEl.textContent = j.user ? 'No medical history available' : '';
        }
      }
    } catch (err) {
      console.error('Failed to load patient info:', err);
      const root = document.getElementById('patientExtraInfo');
      if (root) {
        const el = root.querySelector('[data-field="medical"]');
        if (el) el.textContent = 'Error loading patient information';
      }
    }
  },
  stopDetailPolling() {
    if (this.detailPollTimer) {
      clearInterval(this.detailPollTimer);
      this.detailPollTimer = null;
    }
  },

  attachListeners() {
    // Tabs
    document.querySelectorAll('.tab-btn').forEach(btn => {
      btn.addEventListener('click', () => { this.activeTab = btn.getAttribute('data-tab'); Router.render(); });
    });
    // Filters
    document.querySelectorAll('.pill').forEach(p => {
      p.addEventListener('click', () => { this.currentFilter = p.getAttribute('data-status') || 'All'; Router.render(); });
    });
    // Rows
    document.querySelectorAll('.appointments-table tbody tr').forEach(row => {
      row.addEventListener('click', (e) => { e.preventDefault(); this.selectedId = parseInt(row.getAttribute('data-id')); Router.render(); });
    });
    // Actions
    document.querySelectorAll('.confirm-detail-btn').forEach(btn => {
      btn.addEventListener('click', (e) => { e.preventDefault(); if (this.selectedId) { AppState.updateAppointmentStatus(this.selectedId, 'Approved'); Router.render(); }});
    });
    // Row-level buttons removed — actions are handled from the detail card now
    // Detail-panel cancel: bind handler to the detail cancel button
    document.querySelectorAll('.cancel-detail-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        if (this.selectedId && confirm('Cancel this appointment?')) {
          AppState.updateAppointmentStatus(this.selectedId, 'Cancelled');
          this.currentFilter = 'Cancelled';
          Router.render();
        }
      });
    });
    document.querySelectorAll('.remove-detail-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        if (this.selectedId && confirm('Remove this appointment?')) {
          AppState.deleteAppointment(this.selectedId);
          this.selectedId = null;
          Router.render();
        }
      });
    });

    // Reschedule modal
    const openBtn = document.querySelector('.reschedule-btn');
    const modal = document.getElementById('rescheduleModal');
    if (openBtn && modal) {
      const close = () => modal.style.display = 'none';
      const show = () => modal.style.display = 'flex';
      openBtn.addEventListener('click', show);
      modal.querySelector('.modal-close').addEventListener('click', close);
      modal.querySelector('.modal-cancel').addEventListener('click', close);
      modal.querySelector('.modal-save').addEventListener('click', () => {
        const id = this.selectedId;
        if (!id) return;
        const date = modal.querySelector('#rescheduleDate').value;
        const time = modal.querySelector('#rescheduleTime').value;
        if (!date || !time) return;
        AppState.updateAppointment(id, { appointment_date: date, appointment_time_24: time, status: 'Approved' });
        close();
        Router.render();
      });
      modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    }

    if (this.activeTab === 'Calendar') this.renderCalendarInside();
    // If an appointment is selected, fetch extra patient info from admin API
    if (this.selectedId) {
      // start polling fetch for patient info so admin sees updates when user saves
      this.stopDetailPolling && this.stopDetailPolling();
      this.fetchPatientInfo(this.selectedId);
      this.detailPollTimer = setInterval(() => { this.fetchPatientInfo(this.selectedId); }, 8000);
    } else {
      // clear any existing polling when no appointment is selected
      if (this.detailPollTimer) { clearInterval(this.detailPollTimer); this.detailPollTimer = null; }
    }
    // Time slots modal controls
    const ensureModal = () => {
      if (document.getElementById('timeSlotsModal')) return;
      const wrapper = document.createElement('div');
      wrapper.innerHTML = `
        <div id="timeSlotsModal" class="modal-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.4); align-items:center; justify-content:center; z-index:9999;">
          <div class="modal-card" style="width:760px; max-width:95%; background:#fff; padding:18px; border-radius:12px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
              <h3 style="margin:0">Manage Time Slots</h3>
              <button id="closeTimeSlotsModal" class="btn-close">✕</button>
            </div>
            <div id="timeSlotsEditorRoot">
              <div style="display:flex; gap:8px; margin-bottom:12px; align-items:center;">
                <input id="newTimeInput" placeholder="HH:MM (24h)" style="padding:8px; width:120px;" />
                <select id="newTimeAvail"><option value="1">Available</option><option value="0">Unavailable</option></select>
                <button id="addTimeBtn" class="btn-primary">Add slot</button>
              </div>
              <div id="timeSlotsListEditor" style="display:flex; flex-direction:column; gap:8px; max-height:320px; overflow:auto; border-top:1px solid #eee; padding-top:10px;"></div>
            </div>
          </div>
        </div>
      `;
      document.body.appendChild(wrapper.firstElementChild);
    };

    const manageBtn = document.getElementById('manageTimeSlotsBtn');
    if (manageBtn) {
      manageBtn.addEventListener('click', async () => {
        ensureModal();
        await this.fetchTimeSlots();
        // If no slots exist yet, seed common 30-min slots 08:00-17:30
        if (!this.timeSlotsCache || this.timeSlotsCache.length === 0) {
          const defaults = [];
          for (let h = 8; h < 18; h++) {
            defaults.push(`${String(h).padStart(2,'0')}:00`);
            defaults.push(`${String(h).padStart(2,'0')}:30`);
          }
          // remove the 18:00 endpoint if present (we generated up to 17:30)
          // Add sequentially to avoid hammering DB too fast
          for (const t of defaults) {
            // best-effort: ignore errors (duplicates, etc.)
            try { await this.addTimeSlot(t, 1); } catch (e) { /* ignore */ }
          }
          await this.fetchTimeSlots();
        }
        this.openTimeSlotsModal();
      });
    }
    const closeBtn = () => document.getElementById('closeTimeSlotsModal');
    const addBtn = () => document.getElementById('addTimeBtn');
    // delegate: modal elements may be added dynamically
    document.body.addEventListener('click', async (e) => {
      if (e.target && e.target.id === 'closeTimeSlotsModal') { this.closeTimeSlotsModal(); }
      if (e.target && e.target.id === 'addTimeBtn') {
        const input = document.getElementById('newTimeInput');
        const sel = document.getElementById('newTimeAvail');
        if (!input) return;
        const t = (input.value || '').trim();
        if (!/^\d{1,2}:\d{2}$/.test(t)) { alert('Enter time as HH:MM (24h)'); return; }
        const a = sel ? Number(sel.value) : 1;
        await this.addTimeSlot(t, a);
        input.value = '';
        await this.fetchTimeSlots();
        this.renderTimeSlotsEditor();
      }
      if (e.target && e.target.classList && e.target.classList.contains('btn-update')) {
        const id = e.target.getAttribute('data-id');
        const sel = document.querySelector(`select[data-id="${id}"]`);
        const avail = sel ? sel.value : '1';
        await this.updateTimeSlot(id, { available: avail });
        await this.fetchTimeSlots();
        this.renderTimeSlotsEditor();
      }
      if (e.target && e.target.classList && e.target.classList.contains('btn-delete')) {
        const id = e.target.getAttribute('data-id');
        if (!confirm('Delete this time slot?')) return;
        await this.deleteTimeSlot(id);
        await this.fetchTimeSlots();
        this.renderTimeSlotsEditor();
      }
    });
  },

  // --- Time Slots admin methods ---
  timeSlotsCache: [],

  async fetchTimeSlots() {
    try {
      const url = this.apiBase() + 'backend/time_slots.php?action=list';
      const res = await fetch(url);
      if (!res.ok) return;
      this.timeSlotsCache = await res.json();
    } catch (e) {
      console.error('Failed to fetch time slots:', e);
    }
  },

  renderTimeSlotsEditor() {
    const root = document.getElementById('timeSlotsListEditor');
    if (!root) return;
    root.innerHTML = '';
    this.timeSlotsCache.forEach(slot => {
      const row = document.createElement('div');
      row.style.display = 'flex'; row.style.alignItems = 'center'; row.style.gap = '8px'; row.style.padding = '8px'; row.style.border = '1px solid #f0f0f0'; row.style.borderRadius = '8px';
      row.innerHTML = `
        <div style="flex:0 0 120px; font-weight:600">${slot.time_24}</div>
        <select data-id="${slot.id}" class="slot-availability">
          <option value="1" ${slot.available==1 ? 'selected' : ''}>Available</option>
          <option value="0" ${slot.available==0 ? 'selected' : ''}>Unavailable</option>
        </select>
        <button data-id="${slot.id}" class="btn btn-sm btn-update">Save</button>
        <button data-id="${slot.id}" class="btn btn-sm btn-danger btn-delete">Delete</button>
      `;
      root.appendChild(row);
    });
    // wire up
    root.querySelectorAll('.btn-update').forEach(b => b.addEventListener('click', async (e) => {
      const id = e.target.getAttribute('data-id');
      const sel = root.querySelector(`select[data-id="${id}"]`);
      const avail = sel ? sel.value : '1';
      await this.updateTimeSlot(id, { available: avail });
      await this.fetchTimeSlots();
      this.renderTimeSlotsEditor();
    }));
    root.querySelectorAll('.btn-delete').forEach(b => b.addEventListener('click', async (e) => {
      const id = e.target.getAttribute('data-id');
      if (!confirm('Delete this time slot?')) return;
      await this.deleteTimeSlot(id);
      await this.fetchTimeSlots();
      this.renderTimeSlotsEditor();
    }));
  },

  async addTimeSlot(time24, available = 1) {
    try {
      const url = this.apiBase() + 'backend/time_slots.php?action=create';
      const res = await fetch(url, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ time_24: time24, available: available }) });
      if (!res.ok) throw new Error('add failed');
      return await res.json();
    } catch (e) {
      console.error('addTimeSlot error', e);
      return null;
    }
  },

  async updateTimeSlot(id, data) {
    try {
      const url = this.apiBase() + 'backend/time_slots.php?action=update';
      const body = Object.assign({ id: id }, data);
      const res = await fetch(url, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
      return res.ok;
    } catch (e) { console.error(e); return false; }
  },

  async deleteTimeSlot(id) {
    try {
      const url = this.apiBase() + 'backend/time_slots.php?action=delete';
      const res = await fetch(url, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ id: id }) });
      return res.ok;
    } catch (e) { console.error(e); return false; }
  },

  openTimeSlotsModal() {
    const m = document.getElementById('timeSlotsModal'); if (!m) return;
    m.style.display = 'flex';
    this.renderTimeSlotsEditor();
  },

  closeTimeSlotsModal() {
    const m = document.getElementById('timeSlotsModal'); if (!m) return;
    m.style.display = 'none';
  },

  
};

window.AppointmentsPage = AppointmentsPage;