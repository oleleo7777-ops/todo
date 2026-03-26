const DashboardPage = {
  render() {
    const pendingRequests = AppState.getPendingRequests();
    const todaysAppointments = AppState.getTodaysAppointments();

    // initial stats: prefer server-provided `dashboardData`, fallback to AppState-derived values
    const totalPatients = (window.dashboardData && (window.dashboardData.total_patients ?? window.dashboardData.totalPatients)) || new Set(AppState.appointments.map(a => a.patient)).size || 0;
    const todaysCount = todaysAppointments.length;
    const pendingCount = pendingRequests.length;

    // weekly patients: prefer server value, otherwise compute from AppState (last 7 days)
    let weeklyPatients = 0;
    if (window.dashboardData && typeof window.dashboardData.weekly_patients !== 'undefined') {
      weeklyPatients = window.dashboardData.weekly_patients;
    } else {
      try {
        const today = new Date();
        const weekAgo = new Date();
        weekAgo.setDate(today.getDate() - 6);
        weeklyPatients = new Set(AppState.appointments.filter(a => {
          if (!a.appointment_date) return false;
          const d = new Date(a.appointment_date);
          return d >= weekAgo && d <= today;
        }).map(a => a.patient)).size;
      } catch (err) {
        weeklyPatients = 0;
      }
    }

    return `
      <div class="app-shell">
        <aside class="sidebar">
          <div class="sidebar-brand"><img src="../../public/images/qcklogo.png" class="brand-logo-img" alt="QuickDent"><span class="brand-text">QuickDent</span></div>
          <nav class="sidebar-nav">
            <button class="nav-item nav-item--active" data-page="dashboard"><span class="nav-icon">📊</span><span class="nav-label">Dashboard</span></button>
            <button class="nav-item" data-page="appointments"><span class="nav-icon">📅</span><span class="nav-label">Appointments</span></button>
           
          </nav>
        </aside>

        <div class="main-area">
          <header class="top-bar">
            <div class="top-left">
              <p class="top-subtitle">${new Date().toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })}</p>
              <h1 class="page-title">Dashboard</h1>
            </div>
          </header>

          <div class="dashboard-container">
            <div class="dashboard-content">
              <h2 class="section__title">Overview</h2>
              <div class="overview-grid">
                <div class="stat-card"><div class="stat-icon">👥</div><div class="stat-content"><span id="stat-total-patients" class="stat-value">${totalPatients}</span><span class="stat-label">Total Patients</span></div></div>
                <div class="stat-card"><div class="stat-icon">✓</div><div class="stat-content"><span id="stat-total-appointments" class="stat-value">${todaysCount}</span><span class="stat-label">Today's appointment</span></div></div>
                <div class="stat-card"><div class="stat-icon">⏳</div><div class="stat-content"><span id="stat-pending-appointments" class="stat-value">${pendingCount}</span><span class="stat-label">Pending Appointments</span></div></div>
                <div class="stat-card">
                  <div class="stat-icon">👥</div><div class="stat-content"><span id="stat-weekly-patients" class="stat-value">${weeklyPatients}</span><span class="stat-label">Weekly total patients</span></div>
                </div>
              </div>

              <section class="section">
                <h2 class="section__title">Recent Appointments</h2>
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
                    ${AppState.appointments.length === 0
                      ? '<tr><td colspan="7" style="text-align:center;padding:20px;">No appointments yet.</td></tr>'
                      : AppState.appointments.slice(0, 10).map((apt, idx) => `
                        <tr>
                          <td>${idx + 1}</td>
                          <td>${apt.appointment_date ? new Date(apt.appointment_date).toLocaleDateString() : '—'}</td>
                          <td>${apt.appointment_time_24 || apt.time || '—'}</td>
                          <td>${apt.patient || '—'}</td>
                          <td>${apt.contact || '—'}</td>
                          <td>${apt.reason || '—'}</td>
                          <td style="display: flex; align-items: center; gap: 8px;">
                            <span class="status-badge" style="background-color:${apt.status === 'Pending' ? '#fef3c7' : apt.status === 'Approved' || apt.status === 'Confirmed' ? '#d1fae5' : '#fee2e2'};color:${apt.status === 'Pending' ? '#92400e' : apt.status === 'Approved' || apt.status === 'Confirmed' ? '#065f46' : '#7f1d1d'};padding:4px 8px;border-radius:4px;font-size:12px;font-weight:600;white-space:nowrap;">${apt.status || 'Pending'}</span>
                            <button class="dashboard-edit-btn" data-apt-id="${apt.id}" style="background:none;border:none;cursor:pointer;color:#f59e0b;font-size:18px;padding:0;flex-shrink:0;">✎</button>
                          </td>
                        </tr>`).join('')}
                  </tbody>
                </table>
              </section>
            </div>
          </div>
        </div>
      </div>
    `;
  },

  // Called after render by the router to attach dynamic behaviour and load data
  attachListeners() {
  const apiBase = window.QD_ADMIN_API_BASE ? window.QD_ADMIN_API_BASE : (window.location.pathname.replace(/\/[^\/]*$/, '') + '/backend/');
  const api = apiBase + 'appointments.php?action=stats';

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  }

  async function loadAndUpdate() {
    try {
      const res = await fetch(api);
      if (!res.ok) {
        const text = await res.text().catch(() => '');
        console.error('Stats fetch failed', res.status, text);
        throw new Error('Server error');
      }
      const stats = await res.json();

      setText('stat-total-patients', stats.total_patients ?? new Set(AppState.appointments.map(a => a.patient)).size);
      setText('stat-total-appointments', (typeof stats.todays_appointments !== 'undefined') ? stats.todays_appointments : AppState.getTodaysAppointments().length);
      setText('stat-pending-appointments', stats.pending_appointments ?? AppState.getPendingRequests().length);
      // prefer server weekly, otherwise compute from AppState
      if (typeof stats.weekly_patients !== 'undefined') {
        setText('stat-weekly-patients', stats.weekly_patients);
      } else {
        const today = new Date();
        const weekAgo = new Date();
        weekAgo.setDate(today.getDate() - 6);
        const weeklySet = new Set(AppState.appointments.filter(a => {
          if (!a.appointment_date) return false;
          const d = new Date(a.appointment_date);
          return d >= weekAgo && d <= today;
        }).map(a => a.patient));
        setText('stat-weekly-patients', weeklySet.size);
      }
      // or create a weekly query in PHP if you want distinct patients in last 7 days
    } catch (e) {
      console.error("Failed to load stats", e);
      // fallback to AppState if server not available
      if (window.AppState) {
        setText('stat-total-patients', new Set(AppState.appointments.map(a => a.patient)).size);
        setText('stat-total-appointments', AppState.getTodaysAppointments().length);
        setText('stat-pending-appointments', AppState.getPendingRequests().length);
        // compute weekly distinct patients from AppState (last 7 days)
        try {
          const today = new Date();
          const weekAgo = new Date();
          weekAgo.setDate(today.getDate() - 6);
          const weeklySet = new Set(AppState.appointments.filter(a => {
            if (!a.appointment_date) return false;
            const d = new Date(a.appointment_date);
            return d >= weekAgo && d <= today;
          }).map(a => a.patient));
          setText('stat-weekly-patients', weeklySet.size);
        } catch (_err) {
          setText('stat-weekly-patients', 0);
        }
      }
    }
  }

  // initial load
  loadAndUpdate();

  // subscribe to AppState changes
  if (window.AppState && typeof AppState.subscribe === 'function') {
    AppState.subscribe(loadAndUpdate);
  }

  // Handle edit button clicks
  document.querySelectorAll('.dashboard-edit-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const aptId = parseInt(btn.getAttribute('data-apt-id'), 10);
      const apt = AppState.appointments.find(a => a.id === aptId);
      if (apt) {
        // Select the appointment in the appointments page and navigate to it
        if (window.AppointmentsPage) {
          window.AppointmentsPage.selectedId = aptId;
          // Navigate to appointments page
          if (window.Router) {
            window.Router.navigate('appointments');
          }
        }
      }
    });
  });
}
};
// expose to window for router and legacy inline handlers
window.DashboardPage = DashboardPage;