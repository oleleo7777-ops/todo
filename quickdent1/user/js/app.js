/**
 * User Dashboard Script
 * Handles page navigation, form submissions, and user interactions
 */

document.addEventListener('DOMContentLoaded', async () => {
  // ==================== AUTHENTICATION CHECK ====================
  console.log('✓ Dashboard page loaded, checking authentication...');
  
  try {
    console.log('Fetching /quickdent1/backend/check_user_auth.php');
    const response = await fetch('/quickdent1/backend/check_user_auth.php', { 
      credentials: 'include',
      headers: {
        'Cache-Control': 'no-cache'
      }
    });
    
    console.log('Response status:', response.status);
    const data = await response.json();
    console.log('Auth response:', data);

    // Check the authenticated field - this is what matters
    if (data.authenticated === true) {
      console.log('✓ User IS authenticated! Username:', data.username);
      // Set user name
      if (data.username) {
        const userNameEl = document.getElementById('userName');
        if (userNameEl) {
          userNameEl.textContent = `Welcome, ${data.username}`;
        }
      }
      console.log('✓ Authentication successful, initializing dashboard...');
      // Continue to initialize the dashboard below
    } else {
      console.warn('✗ User is NOT authenticated - redirecting to login');
      // Not authenticated, redirect to login
      window.location.href = '/quickdent1/';
      return;
    }
  } catch (error) {
    console.error('✗ Auth check error:', error);
    console.error('Error stack:', error.stack);
    // On error, redirect to login to be safe
    window.location.href = '/quickdent1/';
    return;
  }

  // ==================== INITIALIZE DASHBOARD ====================
  console.log('Initializing dashboard UI...');
  const sidebarToggle = document.getElementById('userSidebarToggle');
  const sidebar = document.querySelector('.user-sidebar');
  const sidebarOverlay = document.getElementById('sidebarOverlay');
  const sidebarLinks = document.querySelectorAll('.user-sidebar__link');
  const pages = {
    dashboard: document.getElementById('dashboardPage'),
    appointments: document.getElementById('appointmentsPage'),
    settings: document.getElementById('settingsPage'),
  };
  
  console.log('Page elements found:', {
    dashboard: !!pages.dashboard,
    appointments: !!pages.appointments,
    settings: !!pages.settings,
    sidebar: !!sidebar,
    sidebarToggle: !!sidebarToggle
  });
  
  const pageTitle = document.getElementById('pageTitle');
  const currentDate = document.getElementById('currentDate');

  // ==================== UTILITY FUNCTIONS ====================

  /**
   * Format date to readable format
   */
  function formatDate() {
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const today = new Date();
    return today.toLocaleDateString('en-US', options);
  }

  /**
   * Switch pages
   */
  function switchPage(pageName) {
    console.log('Switching to page:', pageName);
    // Hide all pages
    Object.values(pages).forEach(page => {
      if (page) {
        page.classList.remove('user-page--active');
        page.style.display = 'none';
      }
    });

    // Show selected page
    if (pages[pageName]) {
      pages[pageName].classList.add('user-page--active');
      pages[pageName].style.display = 'block';
      console.log('Page activated:', pageName, pages[pageName]);
    } else {
      console.warn('Page not found:', pageName);
    }

    // Update title
    const titles = {
      dashboard: 'Dashboard',
      appointments: 'Book Appointment',
      settings: 'Account Settings',
    };
    if (pageTitle) pageTitle.textContent = titles[pageName] || 'Dashboard';

    // Update active link
    sidebarLinks.forEach(link => {
      link.classList.remove('user-sidebar__link--active');
      if (link.dataset.page === pageName) {
        link.classList.add('user-sidebar__link--active');
      }
    });

    // Close sidebar on mobile
    if (window.innerWidth <= 1024) {
      if (sidebar) sidebar.classList.remove('open');
      if (sidebarOverlay) sidebarOverlay.classList.remove('active');
    }
  }

  // Update current date
  currentDate.textContent = formatDate();

  // Initialize dashboard to display by default
  switchPage('dashboard');

  // ==================== SIDEBAR TOGGLE ====================

  sidebarToggle?.addEventListener('click', () => {
    sidebar.classList.toggle('open');
    sidebarOverlay.classList.toggle('active');
  });

  sidebarOverlay?.addEventListener('click', () => {
    sidebar.classList.remove('open');
    sidebarOverlay.classList.remove('active');
  });

  // Close sidebar on window resize
  window.addEventListener('resize', () => {
    if (window.innerWidth > 1024) {
      sidebar.classList.remove('open');
      sidebarOverlay.classList.remove('active');
    }
  });

  // ==================== NAVIGATION ====================

  sidebarLinks.forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      const page = link.dataset.page;
      switchPage(page);
    });
  });

  document.querySelectorAll('[data-page]').forEach(el => {
    if (el.tagName !== 'A' || !el.classList.contains('user-sidebar__link')) {
      el.addEventListener('click', (e) => {
        e.preventDefault();
        const page = el.dataset.page;
        switchPage(page);
      });
    }
  });

  // ==================== APPOINTMENT FORM ====================

  const appointmentForm = document.getElementById('appointmentForm');
  appointmentForm?.addEventListener('submit', async (e) => {
    e.preventDefault();

    const date = document.getElementById('aptDate').value;
    const time = document.getElementById('aptTime').value;
    const reason = document.getElementById('aptReason').value;

    if (!date || !time || !reason) {
      alert('Please fill in all fields');
      return;
    }

    try {
      const response = await fetch('/quickdent1/backend/save_appointment.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({
          appointment_date: date,
          appointment_time_24: time,
          reason: reason,
        }),
      });

      const data = await response.json();

      if (data.success) {
        alert('Appointment booked successfully!');
        appointmentForm.reset();
        loadAppointments();
      } else {
        alert('Failed to book appointment: ' + data.message);
      }
    } catch (error) {
      console.error('Error booking appointment:', error);
      alert('An error occurred. Please try again.');
    }
  });

  // ==================== SETTINGS FORM ====================

  const settingsForm = document.getElementById('settingsForm');
  settingsForm?.addEventListener('submit', async (e) => {
    e.preventDefault();

    const phone = document.getElementById('settingsPhone').value;
    const email = document.getElementById('settingsEmail').value;
    const password = document.getElementById('settingsPassword').value;

    try {
      const response = await fetch('/quickdent1/backend/update_user.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({
          phone,
          email,
          password: password || undefined,
        }),
      });

      const data = await response.json();

      if (data.success) {
        alert('Settings updated successfully!');
      } else {
        alert('Failed to update settings: ' + data.message);
      }
    } catch (error) {
      console.error('Error updating settings:', error);
      alert('An error occurred. Please try again.');
    }
  });

  // ==================== LOAD APPOINTMENTS ====================

  async function loadAppointments() {
    try {
      const response = await fetch('/quickdent1/backend/get_appointments.php', { credentials: 'include' });
      const data = await response.json();

      const appointmentsList = document.getElementById('appointmentsList');
      const appointmentsPreview = document.getElementById('appointmentsPreview');

      if (data.success && data.appointments.length > 0) {
        let html = '';
        data.appointments.forEach(apt => {
          html += `
            <div class="appointment-card">
              <p class="appointment-card__time"><strong>${apt.appointment_date}</strong> at ${apt.appointment_time_24}</p>
              <p class="appointment-card__reason">${apt.reason}</p>
            </div>
          `;
        });

        appointmentsList.innerHTML = html;
        appointmentsPreview.innerHTML = html.slice(0, Math.min(html.length, 500)) || '<p class="empty-message">No appointments</p>';
      } else {
        appointmentsList.innerHTML = '<p class="empty-message">No appointments booked yet</p>';
        appointmentsPreview.innerHTML = '<p class="empty-message">No upcoming appointments</p>';
      }
    } catch (error) {
      console.error('Error loading appointments:', error);
    }
  }

  // ==================== LOAD USER SETTINGS ====================

  async function loadUserSettings() {
    try {
      const response = await fetch('/quickdent1/backend/get_user_info.php', { credentials: 'include' });
      const data = await response.json();

      if (data.success) {
        document.getElementById('settingsUsername').value = data.user.username || '';
        document.getElementById('settingsPhone').value = data.user.phone || '';
        document.getElementById('settingsEmail').value = data.user.email || '';
      }
    } catch (error) {
      console.error('Error loading user settings:', error);
    }
  }

  // Load settings when Settings page is visited
  const settingsLink = document.querySelector('[data-page="settings"]');
  settingsLink?.addEventListener('click', () => {
    loadUserSettings();
  });

  // Load appointments on initial page load
  await loadAppointments();

  console.log('✓ User dashboard initialized');
});
