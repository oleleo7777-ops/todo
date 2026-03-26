(function(){
  'use strict';

  const popupOverlay = document.getElementById('popupOverlay');
  const loginPopup = document.getElementById('loginPopup');
  const modalOverlay = document.getElementById('modalOverlay');
  const loginContainer = document.getElementById('loginContainer');
  const adminOverlay = document.getElementById('adminOverlay');

  function addActive(el){ if(!el) return; el.classList.add('active'); el.style.pointerEvents = 'auto'; }
  function removeActive(el){ if(!el) return; el.classList.remove('active'); el.style.pointerEvents = ''; }

  function openLoginPopup(){ addActive(popupOverlay); if(loginPopup) loginPopup.classList.add('active'); }
  function closeLoginPopup(){ removeActive(popupOverlay); if(loginPopup) loginPopup.classList.remove('active'); }

  function openAuthModal(){ removeActive(popupOverlay); if(loginPopup) loginPopup.classList.remove('active'); addActive(modalOverlay); if(loginContainer) loginContainer.classList.add('active','show'); }
  function closeAuthModal(){ removeActive(modalOverlay); if(loginContainer) loginContainer.classList.remove('active','show'); }

  // Expose usersLoginHandler used in inline onclick
  window.usersLoginHandler = function(ev){ ev = ev || window.event; if(ev && ev.preventDefault) ev.preventDefault(); openAuthModal(); };

  // Toggle between login/register views inside auth modal
  function showLoginView(){
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const loginSide = document.getElementById('loginSide');
    const registerSide = document.getElementById('registerSide');
    if(loginForm) { loginForm.style.display = 'block'; }
    if(registerForm) { registerForm.style.display = 'none'; }
    if(loginSide) loginSide.style.display = 'block';
    if(registerSide) registerSide.style.display = 'none';
  }

  function showRegisterView(){
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const loginSide = document.getElementById('loginSide');
    const registerSide = document.getElementById('registerSide');
    if(loginForm) { loginForm.style.display = 'none'; }
    if(registerForm) { registerForm.style.display = 'block'; }
    if(loginSide) loginSide.style.display = 'none';
    if(registerSide) registerSide.style.display = 'block';
  }

  // Wire up toggle buttons
  document.querySelectorAll('.toggle-btn').forEach(btn => {
    btn.addEventListener('click', function(e){
      const id = e.currentTarget.id || '';
      if(id === 'toRegister' || id === 'sideToRegister') showRegisterView();
      if(id === 'toLogin' || id === 'sideToLogin') showLoginView();
    });
  });

  // Helper to show inline error inside a form container
  function showFormError(formEl, message){
    if(!formEl) return;
    let err = formEl.querySelector('.error-message.client');
    if(!err){
      err = document.createElement('div');
      err.className = 'error-message client';
      formEl.insertBefore(err, formEl.firstChild);
    }
    err.textContent = message || '';
    err.style.display = message ? 'block' : 'none';
  }

  // Submit handlers for login and registration that call backend API
  async function submitAuthForm(formEl, action){
    if(!formEl) return;
    showFormError(formEl, '');
    const data = { action };
    const fd = new FormData(formEl);
    for(const [k,v] of fd.entries()) data[k] = v;

    try{
      const url = action === 'admin' ? 'backend/admin_login_api.php' : 'backend/login_api.php';
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
        credentials: 'same-origin'
      });
      const json = await res.json();
      if(!res.ok){
        showFormError(formEl, json.message || 'An error occurred');
        return;
      }
      // success: backend places redirect at top-level or inside data
      const redirect = json.redirect || (json.data && json.data.redirect);
      if(redirect){
        window.location.href = redirect;
        return;
      }
      // For register success, switch to login view and show message
      if(action === 'register'){
        showLoginView();
        const loginForm = document.getElementById('loginForm');
        showFormError(loginForm, json.message || 'Registration successful. Please login.');
      }
      // For admin login, server will redirect via redirect field
    }catch(err){
      showFormError(formEl, 'Network error. Try again.');
      console.error('Auth submit error', err);
    }
  }

  // Attach submit listeners
  const loginFormEl = document.querySelector('#loginForm form');
  if(loginFormEl){
    loginFormEl.addEventListener('submit', function(e){ e.preventDefault(); submitAuthForm(loginFormEl, 'login'); });
  }

  const registerFormEl = document.querySelector('#registerForm form');
  if(registerFormEl){
    registerFormEl.addEventListener('submit', function(e){ e.preventDefault(); submitAuthForm(registerFormEl, 'register'); });
  }

  // Admin login submit
  const adminLoginForm = document.getElementById('adminLoginForm');
  if(adminLoginForm){
    adminLoginForm.addEventListener('submit', function(e){ e.preventDefault(); submitAuthForm(adminLoginForm, 'admin'); });
  }


  // Attach click handlers to all login buttons
  document.querySelectorAll('.btnLogin-popup').forEach(btn => {
    btn.addEventListener('click', function(e){ e.stopPropagation(); openLoginPopup(); });
    // ensure pointer-events are enabled
    btn.style.pointerEvents = 'auto';
  });

  // Close popup when overlay or close button clicked
  if(popupOverlay) popupOverlay.addEventListener('click', closeLoginPopup);
  const closePopupBtn = document.getElementById('closePopup');
  if(closePopupBtn) closePopupBtn.addEventListener('click', closeLoginPopup);

  // Close auth modal when overlay or close button clicked
  if(modalOverlay) modalOverlay.addEventListener('click', closeAuthModal);
  const closeContainerBtn = document.getElementById('closeContainer');
  if(closeContainerBtn) closeContainerBtn.addEventListener('click', closeAuthModal);

  // Admin login button (if present) should open admin panel
  const adminLoginBtn = document.getElementById('adminLoginBtn');
  const adminLoginPanel = document.getElementById('adminLoginPanel');
  const closeAdminPanel = document.getElementById('closeAdminPanel');
  if(adminLoginBtn){
    adminLoginBtn.addEventListener('click', function(e){ e.preventDefault(); if(adminOverlay) addActive(adminOverlay); if(adminLoginPanel) adminLoginPanel.style.display = 'block'; });
  }
  if(adminOverlay) adminOverlay.addEventListener('click', function(){ if(adminLoginPanel) adminLoginPanel.style.display = 'none'; if(adminOverlay) removeActive(adminOverlay); });
  if(closeAdminPanel) closeAdminPanel.addEventListener('click', function(){ if(adminLoginPanel) adminLoginPanel.style.display = 'none'; if(adminOverlay) removeActive(adminOverlay); });

  // ensure that any full-page overlays don't block the header by default
  document.addEventListener('DOMContentLoaded', function(){
    if(popupOverlay) popupOverlay.style.pointerEvents = 'none';
    if(modalOverlay) modalOverlay.style.pointerEvents = 'none';
    if(adminOverlay) adminOverlay.style.pointerEvents = 'none';
  });

})();
