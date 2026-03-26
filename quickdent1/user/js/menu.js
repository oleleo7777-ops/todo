document.addEventListener("DOMContentLoaded", () => {
  const menuItems = document.querySelectorAll(".menu-item:not(.logout)");
  const sections = {
    "Dashboard": document.getElementById("dashboardSection"),
    "Appointments": document.getElementById("appointmentsSection"),
    "Profile": document.getElementById("profileSection"),
    "Settings": document.getElementById("settingsSection")
  };

  menuItems.forEach(item => {
    item.addEventListener("click", e => {
      e.preventDefault();
      menuItems.forEach(m => m.classList.remove("active"));
      item.classList.add("active");

      Object.values(sections).forEach(sec => { if (sec) sec.classList.remove("active"); });
      const label = item.textContent.trim();
      if (sections[label]) { sections[label].classList.add("active"); }
    });
  });

  // Sidebar toggle + overlay for small screens
  const sidebarToggle = document.getElementById('sidebarToggle');
  const container = document.querySelector('.container');
  const overlay = document.getElementById('sidebarOverlay');
  const sidebar = document.querySelector('.sidebar');

  function openSidebar() {
    container.classList.add('sidebar-open');
    sidebar.classList.add('open');
    if (overlay) { overlay.classList.add('active'); overlay.style.display = 'block'; }
    document.body.style.overflow = 'hidden';
    // accessibility
    if (sidebar) sidebar.setAttribute('aria-hidden', 'false');
    if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', 'true');
    // add an easy visible close button inside the sidebar on mobile
    if (sidebar && !sidebar.querySelector('.close-sidebar')) {
      const btn = document.createElement('button');
      btn.className = 'close-sidebar';
      btn.type = 'button';
      btn.setAttribute('aria-label', 'Close menu');
      btn.innerHTML = '&times;';
      btn.addEventListener('click', closeSidebar);
      sidebar.insertBefore(btn, sidebar.firstChild);
    }
  }

  function closeSidebar() {
    container.classList.remove('sidebar-open');
    sidebar.classList.remove('open');
    if (overlay) { overlay.classList.remove('active'); overlay.style.display = 'none'; }
    document.body.style.overflow = '';
    if (sidebar) sidebar.setAttribute('aria-hidden', 'true');
    if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', 'false');
    const existing = sidebar && sidebar.querySelector('.close-sidebar');
    if (existing) existing.remove();
  }

  if (sidebarToggle) {
    sidebarToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      if (container.classList.contains('sidebar-open')) closeSidebar(); else openSidebar();
    });
  }

  if (overlay) {
    overlay.addEventListener('click', () => closeSidebar());
  }

  // Close sidebar on resize when switching to desktop layout
  window.addEventListener('resize', () => {
    if (window.innerWidth > 768) closeSidebar();
  });
});
