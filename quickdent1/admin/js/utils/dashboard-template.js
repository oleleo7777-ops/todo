/**
 * Dashboard HTML Template
 * Professional separation of presentation from business logic
 * @param {Object} data - Dashboard data object
 * @returns {string} HTML template string
 */
function getDashboardTemplate(data) {
  const {
    totalPatients = 0,
    todaysCount = 0,
    pendingCount = 0,
    weeklyPatients = 0,
    appointments = []
  } = data;

  return `
    <div class="app-shell">
      <aside class="sidebar">
        <div class="sidebar__brand"><img src="../../public/images/qcklogo.png" class="brand-logo-img" alt="QuickDent"><span class="brand-text">QuickDent</span></div>
        <nav class="sidebar__nav">
          <button class="sidebar__nav-item sidebar__nav-item--active" data-page="dashboard"><span class="sidebar__nav-icon"><i class="fas fa-chart-pie"></i></span><span class="nav-label">Dashboard</span></button>
          <button class="sidebar__nav-item" data-page="appointments"><span class="sidebar__nav-icon"><i class="fas fa-calendar-check"></i></span><span class="nav-label">Appointments</span></button>
        </nav>
      </aside>

      <div class="main-area">
        <header class="main-header">
          <div class="main-header__left">
            <p class="main-header__subtitle">${new Date().toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })}</p>
            <h1 class="main-header__title">Dashboard</h1>
          </div>
        </header>

        <div class="dashboard">
          <h2 class="section__title">Overview</h2>
          <div class="stats-grid">
            <div class="stat-card"><div class="stat-card__icon"><i class="fas fa-users"></i></div><div class="stat-card__content"><span id="stat-total-patients" class="stat-card__value">${totalPatients}</span><span class="stat-card__label">Total Patients</span></div></div>
            <div class="stat-card"><div class="stat-card__icon"><i class="fas fa-check-circle"></i></div><div class="stat-card__content"><span id="stat-total-appointments" class="stat-card__value">${todaysCount}</span><span class="stat-card__label">Today's appointment</span></div></div>
            <div class="stat-card"><div class="stat-card__icon"><i class="fas fa-hourglass-half"></i></div><div class="stat-card__content"><span id="stat-pending-appointments" class="stat-card__value">${pendingCount}</span><span class="stat-card__label">Pending Appointments</span></div></div>
            <div class="stat-card">
              <div class="stat-card__icon"><i class="fas fa-users"></i></div><div class="stat-card__content"><span id="stat-weekly-patients" class="stat-card__value">${weeklyPatients}</span><span class="stat-card__label">Weekly total patients</span></div>
            </div>
          </div>

          <section class="section">
            <h2 class="section__title">Recent Appointments</h2>
            <div class="appointments-wrapper">
              <table class="appointments-table">
                <thead>
                  <tr>
                    <th class="appointments-table__col-src">Sr. No</th>
                    <th class="appointments-table__col-date">Date</th>
                    <th class="appointments-table__col-time">Time</th>
                    <th class="appointments-table__col-name">Name</th>
                    <th class="appointments-table__col-contact">Contact</th>
                    <th class="appointments-table__col-service">Reason</th>
                    <th class="appointments-table__col-action">Action</th>
                  </tr>
                </thead>
                <tbody>
                  ${appointments.length === 0
                    ? '<tr><td colspan="7" style="text-align:center;padding:20px;">No appointments yet.</td></tr>'
                    : appointments.slice(0, 10).map((apt, idx) => `
                      <tr>
                        <td>${idx + 1}</td>
                        <td>${apt.appointment_date ? new Date(apt.appointment_date).toLocaleDateString() : '—'}</td>
                        <td>${apt.appointment_time_24 || apt.time || '—'}</td>
                        <td>${apt.patient || '—'}</td>
                        <td>${apt.contact || '—'}</td>
                        <td>${apt.reason || '—'}</td>
                        <td class="appointments-table__col-action" style="display: flex; align-items: center; gap: 8px;">
                          <span class="status-badge status-badge--${(apt.status || 'pending').toLowerCase()}" style="background-color:${apt.status === 'Pending' ? '#fef3c7' : apt.status === 'Approved' || apt.status === 'Confirmed' ? '#d1fae5' : '#fee2e2'};color:${apt.status === 'Pending' ? '#92400e' : apt.status === 'Approved' || apt.status === 'Confirmed' ? '#065f46' : '#7f1d1d'};padding:6px 14px;border-radius:8px;font-size:0.85rem;font-weight:600;white-space:nowrap;">${apt.status || 'Pending'}</span>
                          <button class="btn--edit dashboard-edit-btn" data-apt-id="${apt.id}" title="Edit appointment"><i class="fas fa-edit"></i></button>
                        </td>
                      </tr>`).join('')}
                </tbody>
              </table>
            </div>
          </section>
        </div>
      </div>
    </div>
  `;
}
