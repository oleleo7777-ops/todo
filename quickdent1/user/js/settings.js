// Settings page script: load user info, handle save/reset, show date
document.addEventListener('DOMContentLoaded', function() {
  const accountForm = document.getElementById('accountForm');
  const emailEl = document.getElementById('email');
  const phoneEl = document.getElementById('phone');
  const passwordEl = document.getElementById('password');
  // Profile slider element (read-only/details UI lives inside this when present)

  function apiPath(path) {
    const base = (window.QD_API_BASE || '');
    return base + path;
  }

  // Load current user info and populate form fields
  function loadUserInfo() {
    fetch(apiPath('backend/get_user_info.php'), { credentials: 'include' })
      .then(r => r.json())
      .then(json => {
        if (!json || !json.success) {
          console.warn('Failed to load user info', json);
          return;
        }

        // Extract returned objects so local code doesn't reference undefined globals
        const user = (json.user) ? json.user : {};
        const profile = (json.profile) ? json.profile : {};

      
        // Populate displayed user name if present
        const userNameEl = document.getElementById('userName');
        if (userNameEl && user.username) userNameEl.textContent = user.username;
        // Do not populate password field for security; clear placeholder
        if (passwordEl) passwordEl.value = '';
      })
      .catch(err => console.error('Error loading user info:', err));
  }

  // Handle form submission (save changes)
  if (accountForm) {
    accountForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const phone = (phoneEl && phoneEl.value) ? phoneEl.value.trim() : '';
      const email = (emailEl && emailEl.value) ? emailEl.value.trim() : '';
      const password = (passwordEl && passwordEl.value) ? passwordEl.value : '';

      if (!phone) {
        alert('Please enter a phone number');
        return;
      }

      const payload = { phone: phone, email: email };
      if (password && password !== '••••••••') payload.password = password;

      fetch(apiPath('backend/update_user.php'), {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
      .then(r => r.json())
      .then(data => {
        if (data && data.success) {
          alert('Changes saved successfully!');
          // Clear password field after successful save
          if (passwordEl) passwordEl.value = '';
          // Reload user data to reflect any server-side changes
          loadUserInfo();
        } else {
          alert('Error saving changes: ' + (data && data.message ? data.message : 'Unknown error'));
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Network error while saving changes');
      });
    });
  }

  // Reset form to last-saved values
  window.resetForm = function() {
    loadUserInfo();
    if (passwordEl) passwordEl.value = '';
  };

  // Provide a small displayDate helper to avoid console errors
  function displayDate() {
    try {
      const el = document.getElementById('currentDate');
      if (el) el.textContent = new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    } catch (e) { /* ignore */ }
  }

  // Initialize
  displayDate();
  loadUserInfo();
  // Settings menu internal navigation (left column)
  const settingsMenuLinks = document.querySelectorAll('.settings-menu a');
  if (settingsMenuLinks && settingsMenuLinks.length) {
    settingsMenuLinks.forEach(a => {
      a.addEventListener('click', (e) => {
        e.preventDefault();
        // (removed) previously hid profile UI on every settings tab click — simplified
      
        // mark active link
        settingsMenuLinks.forEach(x => x.classList.remove('active'));
        a.classList.add('active');

        const hash = (a.getAttribute('href') || '').replace('#','');
        if (hash === 'account') {
          // show the account card inside the settings view and restore profile slider if moved
          const settingsSec = document.getElementById('settingsSection');
          if (settingsSec) settingsSec.classList.add('active');
          const profileSec = document.getElementById('profileSection');
          // ensure profileDetails (read-only view) is hidden and restored to its original place when showing account
          const profileDetails = document.getElementById('profileDetails');
          if (profileDetails) {
            try { profileDetails.classList.remove('active'); profileDetails.style.display = ''; } catch(e){}
            // if it was moved into settings grid previously, move it back to original parent
            if (profileDetails._origParent) {
              try {
                if (profileDetails.parentElement) profileDetails.parentElement.removeChild(profileDetails);
                profileDetails._origParent.insertBefore(profileDetails, profileDetails._origNext || null);
              } catch(e) { /* ignore */ }
              profileDetails.classList.remove('account-card');
            }
          }
          try {
            const settingsGrid = document.querySelector('.settings-grid');
            const accountCard = settingsGrid && settingsGrid.querySelector('.account-card');
         
            if (accountCard) accountCard.style.display = '';
            // if slider was previously moved into settings-grid, move it back to its original parent
            if (slider && slider._origParent) {
              slider.style.maxWidth = '';
              slider.style.display = '';
              if (slider.parentElement) slider.parentElement.removeChild(slider);
              try { slider._origParent.insertBefore(slider, slider._origNext || null); } catch(e) { /* ignore */ }
            }
          } catch (e) { /* ignore */ }
          // focus first input
          setTimeout(() => { emailEl && emailEl.focus(); }, 50);
        } else if (hash === 'personal-info') {
          // Show profile details if available; otherwise show the editable profile slider
          const settingsSec = document.getElementById('settingsSection');
          if (settingsSec) settingsSec.classList.add('active');
          try {
            const settingsGrid = document.querySelector('.settings-grid');
            const accountCard = settingsGrid && settingsGrid.querySelector('.account-card');
            if (accountCard) accountCard.style.display = 'none';

            
            const profileDetails = document.getElementById('profileDetails');

            if (profileDetails && settingsGrid) {
              // Existing behavior: move the read-only profileDetails into the right column
              try {
                if (!profileDetails._origParent) {
                  profileDetails._origParent = profileDetails.parentElement;
                  profileDetails._origNext = profileDetails.nextSibling;
                }
                profileDetails.classList.add('account-card');
                profileDetails.style.display = 'block';
                profileDetails.style.width = '100%';
                profileDetails.style.boxSizing = 'border-box';

                const accountCardEl = settingsGrid.querySelector('.account-card:not(#profileDetails)');
                if (accountCardEl) {
                  try { accountCardEl.style.display = 'none'; } catch(e){}
                  try { settingsGrid.insertBefore(profileDetails, accountCardEl); } catch(e) { settingsGrid.appendChild(profileDetails); }
                } else {
                  try { settingsGrid.appendChild(profileDetails); } catch(e){}
                }
                // hide editable slider when read-only details are present
                if (slider) slider.style.display = 'none';
              } catch(e) { console.error('Error moving profileDetails into settings grid', e); }
            } else {
              // No read-only profileDetails element — fall back to showing the profile slider
              if (slider) {
                slider.style.display = '';
                slider.style.maxWidth = '';
                // ensure slider is placed inside settings grid right column so it appears beside the menu
                if (!slider._origParent) {
                  slider._origParent = slider.parentElement;
                  slider._origNext = slider.nextSibling;
                }
                try {
                  const accountCardEl = settingsGrid && settingsGrid.querySelector('.account-card:not(#profileDetails)');
                  if (accountCardEl) {
                    try { settingsGrid.insertBefore(slider, accountCardEl); } catch(e) { settingsGrid.appendChild(slider); }
                  } else if (settingsGrid) {
                    try { settingsGrid.appendChild(slider); } catch(e){}
                  }
                } catch(e) { /* ignore */ }
              }
            }
          } catch (e) { /* ignore */ }
        } else {
          // for other items, show settingsSection and display a placeholder panel if needed
          const settingsSec = document.getElementById('settingsSection');
          if (settingsSec) settingsSec.classList.add('active');
          // hide profileDetails when other items are selected and restore if moved
          try {
            const pd = document.getElementById('profileDetails');
            if (pd) {
              pd.classList.remove('active'); pd.style.display = 'none';
              if (pd._origParent) {
                if (pd.parentElement) pd.parentElement.removeChild(pd);
                try { pd._origParent.insertBefore(pd, pd._origNext || null); } catch(e){}
                pd.classList.remove('account-card');
              }
            }
          } catch(e){}
        }
      });
    });
  }
});