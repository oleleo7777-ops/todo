const CalendarPage = {
  refreshInterval: null,
  activeModal: null,
  currentAppointments: [],

  apiBase() {
    const base = typeof window.QD_ADMIN_API_BASE !== 'undefined' ? window.QD_ADMIN_API_BASE : '';
    return base ? base.replace(/\/?$/, '/') : '';
  },

  async approveAppointment(appointmentId) {
    try {
      const response = await fetch(this.apiBase() + 'appointments.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: appointmentId, status: 'Confirmed' })
      });
      if (!response.ok) throw new Error('Failed to approve appointment');
      await this.updateDashboardData();
      this.closeModal();
      alert('Appointment approved successfully');
    } catch (error) {
      console.error('Approve error:', error);
      alert('Failed to approve appointment');
    }
  },

  async cancelAppointment(appointmentId) {
    try {
      const response = await fetch(this.apiBase() + 'appointments.php?action=update', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: appointmentId, status: 'Cancelled' })
      });
      if (!response.ok) throw new Error('Failed to cancel appointment');
      await this.updateDashboardData();
      this.closeModal();
      alert('Appointment cancelled successfully');
    } catch (error) {
      console.error('Cancel error:', error);
      alert('Failed to cancel appointment');
    }
  },

  async removeAppointment(appointmentId) {
    if (!confirm('Are you sure you want to delete this appointment?')) return;
    try {
      const response = await fetch(this.apiBase() + 'appointments.php?action=delete', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: appointmentId })
      });
      if (!response.ok) throw new Error('Failed to delete appointment');
      await this.updateDashboardData();
      this.closeModal();
      alert('Appointment deleted successfully');
    } catch (error) {
      console.error('Delete error:', error);
      alert('Failed to delete appointment');
    }
  },

  showActionModal(appointment) {
    const modal = document.createElement('div');
    modal.className = 'action-modal-overlay';
    modal.id = 'appointmentActionModal';
    modal.dataset.appointmentId = appointment.id;
    
    const isApproved = appointment.status === 'Confirmed' || appointment.status === 'Approved';
    
    modal.innerHTML = `
      <div class="action-modal">
        <div class="modal-header">
          <h3>Appointment Actions</h3>
          <button class="modal-close" data-action="close">&times;</button>
        </div>
        <div class="modal-content">
          <p><strong>Patient:</strong> ${appointment.patient}</p>
          <p><strong>Date:</strong> ${this.formatDate(appointment.appointment_date)}</p>
          <p><strong>Time:</strong> ${this.formatTime(appointment.appointment_time_24)}</p>
          <p><strong>Service:</strong> ${appointment.reason || 'N/A'}</p>
          <p><strong>Status:</strong> <span class="status-badge status-${(appointment.status === 'Confirmed' ? 'approved' : appointment.status || 'pending').toLowerCase()}">${appointment.status === 'Confirmed' ? 'Approved' : (appointment.status || 'Pending')}</span></p>
        </div>
        <div class="modal-actions">
          ${!isApproved ? `<button class="btn btn-approve" data-action="approve">Approve</button>` : ''}
          <button class="btn btn-reschedule" data-action="reschedule">Reschedule</button>
          ${isApproved ? `<button class="btn btn-cancel" data-action="cancel">Cancel</button>` : ''}
          <button class="btn btn-remove" data-action="remove">Remove</button>
        </div>
      </div>
    `;
    
    document.body.appendChild(modal);
    this.activeModal = modal;
    
    // Event delegation for modal actions
    const appointmentId = appointment.id;
    const self = this;
    modal.addEventListener('click', function(e) {
      const action = e.target.dataset.action;
      if (action === 'close') {
        self.closeModal();
      } else if (action === 'approve') {
        self.approveAppointment(appointmentId);
      } else if (action === 'cancel') {
        self.cancelAppointment(appointmentId);
      } else if (action === 'remove') {
        self.removeAppointment(appointmentId);
      } else if (action === 'reschedule') {
        self.rescheduleAppointment(appointmentId);
      } else if (e.target === this) {
        self.closeModal();
      }
    });
  },

  rescheduleAppointment(appointmentId) {
    // Navigate to appointments page for editing
    this.closeModal();
    if (window.Router) {
      Router.navigate('appointments');
    }
  },

  closeModal() {
    if (this.activeModal) {
      this.activeModal.remove();
      this.activeModal = null;
    }
  },

  async loadStats() {
    try {
      const totalPatients = window.dashboardData?.totalPatients || 0;
      const url = this.apiBase() + 'appointments.php?action=stats';
      const response = await fetch(url);
      if (!response.ok) throw new Error('Failed to fetch stats');
      return await response.json();
    } catch (error) {
      console.error('Stats fetch error:', error);
      return { pending_appointments: 0, todays_appointments: 0, total_appointments: 0, total_patients: 0 };
    }
  },

  async loadRecentAppointments() {
    try {
      const url = this.apiBase() + 'appointments.php?action=recent&limit=6';
      const response = await fetch(url);
      if (!response.ok) throw new Error('Failed to fetch recent appointments');
      const data = await response.json();
      return Array.isArray(data) ? data : [];
    } catch (error) {
      console.error('Recent appointments fetch error:', error);
      return [];
    }
  },

  formatTime(time24) {
    if (!time24) return '';
    const [hours, minutes] = time24.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'pm' : 'am';
    const displayHour = hour % 12 || 12;
    return `${displayHour}:${minutes} ${ampm}`;
  },

  formatDate(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: '2-digit', day: '2-digit' });
  },

  async updateDashboardData() {
    try {
      const stats = await this.loadStats();
      const recentAppointments = await this.loadRecentAppointments();
      this.currentAppointments = recentAppointments;

      // Update stat cards
      document.querySelectorAll('.stat-value').forEach((el, idx) => {
        const values = [stats.pending_appointments, stats.todays_appointments, stats.total_appointments, stats.total_patients];
        if (values[idx] !== undefined) {
          el.textContent = values[idx];
        }
      });

      // Update recent appointments table
      const wrapper = document.querySelector('.appointments-table-wrapper');
      if (wrapper) {
        if (recentAppointments.length === 0) {
          wrapper.innerHTML = '<p class="empty-state">No appointments yet.</p>';
        } else {
          wrapper.innerHTML = `<table class="appointments-table">
            <colgroup>
              <col class="col-sr"><col class="col-date"><col class="col-time"><col class="col-name"><col class="col-contact"><col class="col-service"><col class="col-action">
            </colgroup>
            <thead>
              <tr>
                <th class="col-sr">Sr. No</th>
                <th class="col-date">Date</th>
                <th class="col-time">Time</th>
                <th class="col-name">Name</th>
                <th class="col-contact">Contact</th>
                <th class="col-service">Service</th>
                <th class="col-action">Action</th>
              </tr>
            </thead>
            <tbody>
              ${recentAppointments.map((apt, idx) => `
                <tr data-apt-id="${apt.id}">
                  <td class="col-sr">${String(idx + 1).padStart(2, '0')}</td>
                  <td class="col-date">${this.formatDate(apt.appointment_date)}</td>
                  <td class="col-time">${this.formatTime(apt.appointment_time_24)}</td>
                  <td class="col-name">${apt.patient}</td>
                  <td class="col-contact">${apt.contact || '-'}</td>
                  <td class="col-service" title="${(apt.reason || '').replace(/"/g, '&quot;')}">${apt.reason || '-'}</td>
                  <td class="col-action action-cell">
                    <div class="action-cell-inner">
                      <span class="status-badge status-${(apt.status === 'Confirmed' ? 'Approved' : apt.status || 'Pending').toLowerCase()}">${apt.status === 'Confirmed' ? 'Approved' : (apt.status || 'Pending')}</span>
                      <button class="btn-edit apt-action-btn" data-apt-id="${apt.id}" title="Manage appointment">⚙️</button>
                    </div>
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>`;
          
          // Attach event listeners
          this.attachActionButtonListeners();
        }
      }
    } catch (error) {
      console.error('Failed to update dashboard:', error);
    }
  },

  attachActionButtonListeners() {
    const buttons = document.querySelectorAll('.apt-action-btn');
    const self = this;
    buttons.forEach(btn => {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const aptId = parseInt(this.dataset.aptId);
        const apt = self.currentAppointments.find(a => a.id === aptId);
        if (apt) {
          self.showActionModal(apt);
        }
      });
    });
  },

  startAutoRefresh() {
    if (this.refreshInterval) clearInterval(this.refreshInterval);
    this.refreshInterval = setInterval(() => {
      this.updateDashboardData();
    }, 5000);
  },

  stopAutoRefresh() {
    if (this.refreshInterval) {
      clearInterval(this.refreshInterval);
      this.refreshInterval = null;
    }
  },

  async render() {
    const stats = await this.loadStats();
    const recentAppointments = await this.loadRecentAppointments();

    const displayAppointments = recentAppointments;
    this.currentAppointments = displayAppointments;

    const displayStats = (stats.pending_appointments === 0 && stats.total_patients === 0 && stats.total_appointments === 0) ? {
      pending_appointments: 0,
      todays_appointments: 0,
      total_appointments: 0,
      total_patients: 0
    } : stats;

    this.startAutoRefresh();

    const html = `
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
                <div class="stat-card">
                  <div class="stat-icon">⏳</div>
                  <div class="stat-content">
                    <span class="stat-value">${displayStats.pending_appointments}</span>
                    <span class="stat-label">Pending Appointments</span>
                  </div>
                </div>
                <div class="stat-card">
                  <div class="stat-icon">📅</div>
                  <div class="stat-content">
                    <span class="stat-value">${displayStats.todays_appointments}</span>
                    <span class="stat-label">Today's Appointments</span>
                  </div>
                </div>
                <div class="stat-card">
                  <div class="stat-icon">✓</div>
                  <div class="stat-content">
                    <span class="stat-value">${displayStats.total_appointments}</span>
                    <span class="stat-label">Total Appointments</span>
                  </div>
                </div>
                <div class="stat-card">
                  <div class="stat-icon">👥</div>
                  <div class="stat-content">
                    <span class="stat-value">${displayStats.total_patients}</span>
                    <span class="stat-label">Total Patients</span>
                  </div>
                </div>
              </div>

              <section class="recent-appointments-section">
                <header class="section-header">
                  <h2 class="section-title">Recent Appointments</h2>
                </header>
                <div class="appointments-table-wrapper">
                  ${displayAppointments.length === 0
                    ? '<p class="empty-state">No appointments yet.</p>'
                    : `<table class="appointments-table">
                        <colgroup>
                          <col class="col-sr"><col class="col-date"><col class="col-time"><col class="col-name"><col class="col-contact"><col class="col-service"><col class="col-action">
                        </colgroup>
                        <thead>
                          <tr>
                            <th class="col-sr">Sr. No</th>
                            <th class="col-date">Date</th>
                            <th class="col-time">Time</th>
                            <th class="col-name">Name</th>
                            <th class="col-contact">Contact</th>
                            <th class="col-service">Service</th>
                            <th class="col-action">Action</th>
                          </tr>
                        </thead>
                        <tbody>
                          ${displayAppointments.map((apt, idx) => `
                            <tr data-apt-id="${apt.id}">
                              <td class="col-sr">${String(idx + 1).padStart(2, '0')}</td>
                              <td class="col-date">${this.formatDate(apt.appointment_date)}</td>
                              <td class="col-time">${this.formatTime(apt.appointment_time_24)}</td>
                              <td class="col-name">${apt.patient}</td>
                              <td class="col-contact">${apt.contact || '-'}</td>
                              <td class="col-service" title="${(apt.reason || '').replace(/"/g, '&quot;')}">${apt.reason || '-'}</td>
                              <td class="col-action action-cell">
                                <div class="action-cell-inner">
                                  <span class="status-badge status-${(apt.status === 'Confirmed' ? 'Approved' : apt.status || 'Pending').toLowerCase()}">${apt.status === 'Confirmed' ? 'Approved' : (apt.status || 'Pending')}</span>
                                  <button class="btn-edit apt-action-btn" data-apt-id="${apt.id}" title="Manage appointment">⚙️</button>
                                </div>
                              </td>
                            </tr>
                          `).join('')}
                        </tbody>
                      </table>`
                  }
                </div>
              </section>
            </div>
          </div>
        </div>
      </div>
    `;
    
    return html;
  }
};

// Lifecycle hook called by router after render to attach event listeners
CalendarPage.attachListeners = function() {
  this.attachActionButtonListeners();
};

window.CalendarPage = CalendarPage;
