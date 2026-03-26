const Router = {
  currentPage: 'dashboard',
  lastRenderedPage: '',

  init() {
    this.handleNavigation();
    AppState.subscribe(() => this.render());
  },

  navigate(page) {
    // Stop auto-refresh when leaving dashboard
    if (this.currentPage === 'dashboard' && DashboardPage.stopAutoRefresh) {
      DashboardPage.stopAutoRefresh();
    }
    const previous = this.currentPage;
    this.currentPage = page;
    this.render();
    // Only reset scroll when navigating between different pages
    if (previous !== page) {
      const mainArea = document.querySelector('.main-area');
      if (mainArea) mainArea.scrollTop = 0;
    }
  },

  handleNavigation() {
    document.addEventListener('click', (e) => {
      const el = e.target.closest('[data-page]');
      if (el) {
        const page = el.getAttribute('data-page');
        if (page) this.navigate(page);
      }
    });
  },

  render() {
    const app = document.getElementById('app');
    let result = '';
    switch (this.currentPage) {
      case 'dashboard': result = DashboardPage.render(); break;
      case 'appointments': result = AppointmentsPage.render(); break;
      case 'calendar': result = CalendarPage.render(); break;
      case 'patients': result = PatientsPage.render(); break;
      default: result = DashboardPage.render();
    }

    // Handle both sync and async render methods
    const preserveScroll = (this.lastRenderedPage === this.currentPage);
    // capture scroll positions if we're re-rendering the same page
    const prevMainScroll = preserveScroll && document.querySelector('.main-area') ? document.querySelector('.main-area').scrollTop : 0;
    const prevTableScroll = preserveScroll && document.querySelector('.appointments-table-wrapper') ? document.querySelector('.appointments-table-wrapper').scrollTop : 0;

    Promise.resolve(result).then(html => {
      app.innerHTML = html;
      this.attachEventListeners();
      // restore preserved scroll positions
      if (preserveScroll) {
        const mainArea = document.querySelector('.main-area');
        if (mainArea) mainArea.scrollTop = prevMainScroll;
        const tableWrap = document.querySelector('.appointments-table-wrapper');
        if (tableWrap) tableWrap.scrollTop = prevTableScroll;
      }
      this.lastRenderedPage = this.currentPage;
    });
  },

  goToAppointments() {
    this.navigate('appointments');
  },

  attachEventListeners() {
    if (this.currentPage === 'dashboard' && window.DashboardPage) {
      DashboardPage.attachListeners();
    }
    if (this.currentPage === 'appointments' && window.AppointmentsPage) {
      AppointmentsPage.attachListeners();
    }
    if (this.currentPage === 'calendar' && window.CalendarPage) {
      CalendarPage.attachListeners();
    }
    if (this.currentPage === 'patients' && window.PatientsPage) {
      PatientsPage.attachListeners();
    }
  }
};

document.addEventListener('DOMContentLoaded', () => { Router.init(); Router.render(); });