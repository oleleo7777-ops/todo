const PatientsPage = {
  selectedPatientId: null,
  patientsList: [],

  apiBase() {
    const base = typeof window.QD_ADMIN_API_BASE !== 'undefined' ? window.QD_ADMIN_API_BASE : '';
    return base ? base.replace(/\/?$/, '/') : '';
  },

  async loadPatients() {
    try {
      const url = this.apiBase() + 'appointments.php?action=list';
      const response = await fetch(url);
      if (!response.ok) return;
      const data = await response.json();
      if (Array.isArray(data)) {
        // Get unique patients from appointments
        const patients = {};
        data.forEach(apt => {
          if (apt.patient && !patients[apt.patient]) {
            patients[apt.patient] = {
              id: apt.id,
              patient: apt.patient,
              contact: apt.contact,
              reason: apt.reason,
              appointment_date: apt.appointment_date,
              status: apt.status
            };
          }
        });
        this.patientsList = Object.values(patients);
      }
    } catch (e) {
      console.error('Patients load error:', e);
    }
  },

  async render() {
    await this.loadPatients();

    return `
    <div class="app-shell">
      <aside class="sidebar">
        <div class="sidebar-brand"><img src="../../public/images/qcklogo.png" class="brand-logo-img" alt="QuickDent"><span class="brand-text">QuickDent</span></div>
        <nav class="sidebar-nav">
          <button class="nav-item" data-page="dashboard"><span class="nav-icon">📊</span><span class="nav-label">Dashboard</span></button>
          <button class="nav-item" data-page="appointments"><span class="nav-icon">📅</span><span class="nav-label">Appointments</span></button>
          <button class="nav-item nav-item--active" data-page="patients"><span class="nav-icon">👥</span><span class="nav-label">Patients</span></button>
        </nav>
      </aside>

      <div class="main-area">
        <header class="top-bar">
          <div class="top-left">
            <p class="top-subtitle">${new Date().toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })}</p>
            <h1 class="page-title">Patients</h1>
          </div>
        </header>

        <div class="patients-page-wrapper">
          <div style="margin: 1.25rem 2rem 2rem;">
            <h2 style="margin-top: 0;">All Patients</h2>
            <div style="background: #fff; border-radius: 8px; border: 1px solid #e7edf2; overflow: hidden;">
              ${this.patientsList.length === 0 ? '<div style="padding: 20px; text-align: center; color: #999;">No patients yet</div>' : `
                <table class="appointments-table" style="width: 100%;">
                  <thead>
                    <tr>
                      <th>Sr. No</th>
                      <th>Name</th>
                      <th>Contact</th>
                      <th>Reason for Visit</th>
                      <th>Last Appointment</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    ${this.patientsList.map((patient, idx) => `
                      <tr>
                        <td>${String(idx + 1).padStart(2, '0')}</td>
                        <td>${patient.patient}</td>
                        <td>${patient.contact || 'N/A'}</td>
                        <td>${patient.reason || '—'}</td>
                        <td>${patient.appointment_date ? new Date(patient.appointment_date).toLocaleDateString([], { month: '2-digit', day: '2-digit', year: 'numeric' }) : '—'}</td>
                        <td><span class="status-badge" style="background: ${patient.status === 'Pending' ? '#fef3c7' : patient.status === 'Approved' || patient.status === 'Confirmed' ? '#d1fae5' : '#fee2e2'}; color: ${patient.status === 'Pending' ? '#92400e' : patient.status === 'Approved' || patient.status === 'Confirmed' ? '#065f46' : '#7f1d1d'}; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">${patient.status || 'Pending'}</span></td>
                      </tr>
                    `).join('')}
                  </tbody>
                </table>
              `}
            </div>
          </div>
        </div>
      </div>
    </div>
    `;
  },

  attachListeners() {
    // Patients page doesn't need event listeners - it's a simple read-only list
    // Patient info and medical history are managed from the Appointments page
  }
};

window.PatientsPage = PatientsPage;
