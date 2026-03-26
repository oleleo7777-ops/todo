
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>QuickDent — Book Appointment (User)</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

  <link rel="stylesheet" href="../css/user--dashboard.css">
  <style>
    /* Inline high-specificity overrides to force responsive layout on tablet/mobile */
    @media (max-width:1024px){
      .sidebar{display:none!important; visibility:hidden!important;}
      .dashboard, .container, .content-grid, .content-area{margin:0!important; padding:6px!important; width:100%!important; max-width:100%!important;}
      .settings-grid, .settings-card, .account-card{width:100%!important; max-width:100%!important; padding:12px!important;}
      .profile-slider, .profile-slider .slides, .profile-slider .slide{width:100%!important; max-width:100%!important; padding:0!important; margin:0!important;}
      .profile-slider .slide .form, .profile-slider .slide #medicalSection, .form__container, form#patientInfoForm{width:100%!important; max-width:100%!important; padding:0 6px!important; margin:0!important;}
      .form__input, .form__button, .btn, .btn-primary, .btn-cancel{width:100%!important; box-sizing:border-box!important;}
    }
    @media (max-width:420px){
      /* extra small phones: remove any centering */
      html,body{width:100vw!important;overflow-x:hidden!important;margin:0!important;padding:0!important}
      .profile-slider .slide{justify-content:flex-start!important;align-items:flex-start!important}
    }
  </style>
</head>
<body class="appointments-page">
  <?php
    session_start();
    $patientName = isset($_SESSION['username']) && $_SESSION['username'] !== '' ? $_SESSION['username'] : '';
  ?>
  <script>
    const patientName = <?php echo json_encode($patientName); ?>;
    // Dynamically set API base path for user pages
    (function(){
      const pathname = window.location.pathname;
      const userIndex = pathname.lastIndexOf('/user');
      const baseUrl = userIndex !== -1 ? pathname.substring(0, userIndex) : '';
      window.QD_API_BASE = baseUrl ? (baseUrl + '/') : '/';
      console.log('[API] QD_API_BASE set to:', window.QD_API_BASE);
    })();
  </script>
  <!-- delegated handler removed to avoid conflicting double handlers -->
  <!-- Preview modal shown before final submit -->
  <div id="previewModal" class="preview-modal" style="display:none; pointer-events:none">
    <div class="preview-content">
      <button class="preview-close" aria-label="Close preview">×</button>
      <h3 style="margin-top:0; color:#0b3a40;">Preview Assessment</h3>
      <div class="preview-body" style="max-height:60vh; overflow:auto; padding-right:8px;"></div>
      <div style="display:flex; gap:12px; justify-content:flex-end; margin-top:12px;">
        <button id="cancelPreview" class="btn btn-cancel">Cancel</button>
        <button id="confirmSubmit" class="btn btn-primary">Confirm Submit</button>
      </div>
    </div>
  </div>


  <div class="container">
    <aside class="sidebar">
      <div class="logo-section">
        <img src="../../public/images/logo60x60.png" alt="QuickDent" class="logo-img">
        <h2>QuickDent</h2>
      </div>
      <p class="section-label">Main</p>
      <nav class="menu">
        <a href="#" class="menu-item"><i class="fas fa-home"></i> Dashboard</a>
        <a href="#" class="menu-item active"><i class="fas fa-calendar-check"></i> Appointments</a>
        <a href="#" class="menu-item"><i class="fas fa-user"></i> Profile</a>
        <a href="#" class="menu-item"><i class="fas fa-cog"></i> Settings</a>
      </nav>
      <p class="section-label account-label">Account</p>
      <a href="logout.php" class="menu-item logout"> <i class="fas fa-sign-out-alt"></i> Logout </a>
      <div class="footer-text">QuickDent Booking</div>
    </aside>

    <main class="dashboard">
      <header class="top-bar">
        <div style="display:flex; align-items:center; gap:12px;">
          <button id="sidebarToggle" class="hamburger-button" aria-label="Toggle menu" aria-expanded="false" title="Menu">☰</button>
        <div>
          <p id="currentDate" style="font-size: 12px; color: #999; margin-bottom: 8px;"></p>
        
        </div>
        <div class="user-profile">
          <h1>Welcome, <span id="userName"><?php echo htmlspecialchars($patientName); ?></span></h1>
          
        </div>
      </header>

      <!-- PROFILE -->
       <div class="section" id="profileDetails" style="display:none;">
    <section class="profile container">
        <div class="profile__flex">
            <div class="profile__left">
                <p class="profile__title">Patient record</p>
                <h1 class="profile__name">Rye Agoto</h1>
            </div>
            <button class="profile__edit"><i class="fa-regular fa-pen-to-square"></i> Edit</button>
            </div>
    </section>

    <!-- PATIENT DETAILS -->
     <section class="details container">
        <div class="details__patient">
            <span class="details__icon"><i class="fa-regular fa-id-card"></i></span>
            <div class="details__text">
                <p class="details__title">Patient details</p>
                <p class="details__subtitle">Core personal and contact information.</p>
            </div>
        </div>
        <div class="details__grid">
            <div class="details__info-left">
                <div class="details__info">
                    <p class="details__info-title">Full name</p>
                    <input type="textarea" class="details__name" value="-" readonly >
                </div>
                <div class="details__info">
                    <p class="details__info-title">Age</p>
                    <input type="textarea" class="details__birth" value="-" readonly>
                </div>
                <div class="details__info">
                    <p class="details__info-title">Home address</p>
                    <input type="textarea" class="details__home" value="-" readonly>
                </div>
            </div>
            <div class="details__info-right">
                <div class="details__info">
                    <p class="details__info-title">Gender</p>
                    <input type="textarea" class="details__gender" value="-" readonly>
                </div>
                <div class="details__info">
                    <p class="details__info-title">Mobile number</p>
                    <input type="textarea" class="details__contact" value="-" readonly>
                </div>
            </div>
        </div>
     </section>

     <!-- MEDICAL HISTORY -->
        <section class="history container">
            <div class="history__patient">
                <span class="history__icon"><i class="fa-regular fa-clipboard"></i></span>
                <div class="history__text">
                    <p class="history__title">Medical history</p>
                    <p class="history__subtitle">A short summary of relevant health information.</p>
                </div>
            </div>
            <div class="history__grid">
                <div class="history__info-left">
                    <div class="history__info">
                        <p class="history__info-title">General health</p>
                        <input type="textarea" class="history__allergies" value="-" readonly >
                    </div>
                    <div class="history__info">
                        <p class="history__info-title">Current treatment</p>
                        <input type="textarea" class="history__medications" value="-" readonly>
                    </div>
                    <div class="history__info">
                        <p class="history__info-title">Maintenance medications</p>
                        <input type="textarea" class="history__medications" value="-" readonly>
                    </div>
                    <div class="history__info">
                        <p class="history__info-title">Hospitalized for a serious illness or surgery</p>
                        <input type="textarea" class="history__medications" value="-" readonly>
                    </div>
                    <div class="history__info">
                        <p class="history__info-title">Other medical conditions</p>
                        <input type="textarea" class="history__medications" value="-" readonly>
                    </div>
                </div>
                <div class="history__info-right">
                    <div class="history__info">
                        <p class="history__info-title">Known allergies</p>
                        <input type="textarea" class="history__surgeries" value="-" readonly>
                    </div>
                    <div class="history__info">
                        <p class="history__info-title">Pregnant</p>
                        <input type="textarea" class="history__conditions" value="-" readonly>
                    </div>
                    <div class="history__info">
                        <p class="history__info-title">Last medical check-up</p>
                        <input type="textarea" class="history__conditions" value="-" readonly>
                    </div>
                </div>
            </div>
        </section>
        </div>

      
  
     
      <div id="appointmentsSection" class="section active">
        <div class="content-grid">
          <div class="left-section">
            <h1 id="service-id">Reason for visit</h1>
            <p id="p-id">Pick that fits your visit</p>

            <div class="services-grid services-pills">
              <button type="button" class="service-pill" data-service="Dental Pain">Dental Pain</button>
              <button type="button" class="service-pill" data-service="Checkup">Checkup</button>
              <button type="button" class="service-pill" data-service="Cleaning">Cleaning</button>
              <button type="button" class="service-pill" data-service="Filling (Pasta)">Filling (Pasta)</button>
              <button type="button" class="service-pill" data-service="Extraction (Bunot)">Extraction (Bunot)</button>
              <button type="button" class="service-pill" data-service="Veneers / Crowns / Bridge">Veneers / Crowns / Bridge</button>
              <button type="button" class="service-pill" data-service="Braces">Braces</button>
              <button type="button" class="service-pill" data-service="Wisdom Tooth Removal">Wisdom Tooth Removal</button>
              <button type="button" class="service-pill" data-service="Root Canal Treatment">Root Canal Treatment</button>
              <button type="button" class="service-pill" data-service="Whitening">Whitening</button>

              <div class="other-field">
                <input id="otherService" placeholder="Others" />
              </div>
            </div>

            <div class="calendar-widget">
              <div class="calendar-header">
                <span class="month-year" id="monthYear"></span>
                <div class="nav-buttons">
                  <button class="prev-btn">&lt;</button>
                  <button class="next-btn">&gt;</button>
                </div>
              </div>

              <div class="weekdays">
                <div class="weekday">Mo</div>
                <div class="weekday">Tu</div>
                <div class="weekday">We</div>
                <div class="weekday">Th</div>
                <div class="weekday">Fr</div>
                <div class="weekday">Sa</div>
                <div class="weekday">Su</div>
              </div>

              <div class="calendar-dates" id="calendarDates"></div>

              <div class="calendar-legend">
                <div class="legend-item"><span class="dot available"></span> Available</div>
                <div class="legend-item"><span class="dot booked"></span> Booked</div>
                <div class="legend-item"><span class="dot closed"></span> Clinic Closed</div>
              </div>
            </div>
          </div>

          <div class="right-section">
            <div class="doctor-panel">
              <div class="doctor-header">
                <h3>Doctor available today</h3>
                <span class="date-range"><script>document.write(new Date().toLocaleDateString());</script></span>
              </div>
              <div class="doctor-info">
                <h4>Dr. sej.777</h4>
                <p class="specialty">Orthodontist</p>
                <p class="availability">Next available: 2:30 PM</p>
              </div>
            </div>

            <div class="selected-date-display" style="margin-bottom: 20px; padding: 12px 16px; background: #f0f8f7; border-radius: 8px; border-left: 3px solid #026c66;">
              <span style="font-size: 12px; color: #999;">Selected date:</span>
              <span id="selectedDateText" style="font-weight: 600; color: #026c66; font-size: 14px; margin-left: 6px;">None selected</span>
            </div>

            <div class="time-slots-widget">
              <div class="slots-header">
                <h3>Time slots</h3>
              </div>

              <div class="time-slots-list" id="timeSlotsList" style="display: flex; flex-direction: column; gap: 8px;">
              </div>

              <button class="book-btn">Book appointment</button>
            </div>
          </div>
          
        </div>
      </div>
        <div id="settingsSection" class="section">
           <div class="content-area">
        <div class="settings-grid">
          
          <!-- Left Column - Settings Menu -->
          <div class="settings-card">
            <h2 class="card-title">Patient Settings</h2>
            <p class="card-subtitle">Choose what to edit.</p>
            <ul class="settings-menu">
              <li><a href="#account" class="active">Account</a></li>
              <li><a href="#personal-info">Personal Info</a> </li>
              <li><a href="#notifications">Notifications</a></li>
              <li><a href="#privacy">Privacy & Security</a></li>
              <li><a href="#accessibility">Language & Accessibility</a></li>
            </ul>
          </div>

          
          

          <!-- Right Column - Account Form -->
          <div class="account-card">
            <h2 class="card-title">Account</h2>
            <p class="card-subtitle">Update how we contact you and your password.</p>
            
            <form id="accountForm">
              <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="jess.almanza@example.com" >
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="phone">Phone</label>
                  <input type="tel" id="phone" name="phone" value="+1 (555) 123-4567" placeholder="Enter your phone number">
                </div>

                <div class="form-group password-field">
                  <label for="password">Password</label>
                  <input type="password" id="password" name="password" value="••••••••" >
                  <a href="#" class="change-password-link">Change</a>
                </div>
              </div>

              <div class="button-group">
                <button type="button" class="btn btn-cancel" onclick="resetForm()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save changes</button>
              </div>
            </form>
          </div>
        </div>
      </div>
          </div>

          
          
        
          <!-- Dashboard placeholder (menu expects this ID) -->
          <div id="dashboardSection" class="section">
            <div style="padding:32px;">
              <h2>Dashboard</h2>
              <p>Overview coming soon.</p>
            </div>
          </div>

          <!-- Profile section: Patient Info + Medical History -->
        <div id="profileSection" class="section">
          <!-- Slider wrapper: holds patient info (slide 1) and medical history (slide 2) -->
          <div id="profileSlider" class="profile-slider">
            <div class="slides">
              <div class="slide">
                <div class="form">
      <form id="patientInfoForm" class="form__container">

    <div class="form__column">
      <h2 class="form__title">Patient Info</h2>

      <div class="form__group">
        <label class="form__label">Last Name *</label>
        <input type="text" name="last_name" class="form__input" placeholder="Last Name">
      </div>

      <div class="form__group">
        <label class="form__label">First Name *</label>
        <input type="text" name="first_name" class="form__input" placeholder="First Name">
      </div>

      <div class="form__group">
        <label class="form__label">Middle Name</label>
        <input type="text" name="middle_name" class="form__input" placeholder="Middle Name">
      </div>

      <div class="form__group">
        <label class="form__label">Mobile Number *</label>
        <input type="number" name="mobile" class="form__input" placeholder="09XXXXXXXXX">
      </div>

      <div class="form__group">
        <label class="form__label">Email Address</label>
        <input type="email" name="email" class="form__input" placeholder="Email Address">
      </div>

    </div>

    <div class="form__column">
      <h2 class="form__title">Additional Info</h2>

      <div class="form__group">
        <label class="form__label">Gender *</label>
        <select name="gender" class="form__input">
          <option>Gender</option>
          <option>Male</option>
          <option>Female</option>
        </select>
      </div>

      <div class="form__group">
        <label class="form__label">Age *</label>
        <input type="number" name="age" class="form__input" placeholder="Age">
      </div>

      <div class="form__group">
        <label class="form__label">Address *</label>
        <input type="text" name="address" class="form__input" placeholder="Address">
      </div>

      <button id="savePatientInfo" type="button" class="form__button">Submit</button>

    </div>

  </form>
  <!-- Live profile preview shown while filling the form (richer card layout) -->
  <div id="liveProfilePreview" style="display:none; max-width:920px; margin:12px auto;">
    <div style="display:flex; gap:16px; flex-direction:column;">
      <div style="background:#fff; border:1px solid #e6f0ee; border-radius:10px; padding:16px; display:flex; justify-content:space-between; align-items:center;">
        <div>
          <div style="font-size:12px;color:#777;margin-bottom:4px;">Patient record</div>
          <div id="previewFullName" style="font-size:20px; font-weight:700;">Unnamed</div>
        </div>
        <div>
          <button id="previewEditBtn" class="btn btn-cancel" style="padding:6px 10px; border-radius:6px;">Edit</button>
        </div>
      </div>

      <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
        <div style="background:#fff; border:1px solid #e6f0ee; border-radius:10px; padding:12px;">
          <h4 style="margin-top:0;">Patient details</h4>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; font-size:13px; color:#444;">
            <div><div style="color:#777;">Full name</div><div id="previewNameLine">-</div></div>
            <div><div style="color:#777;">Gender</div><div id="previewGender">-</div></div>
            <div><div style="color:#777;">Date of birth</div><div id="previewDob">-</div></div>
            <div><div style="color:#777;">Mobile number</div><div id="previewMobile">-</div></div>
            <div style="grid-column:1 / -1;"><div style="color:#777;">Home address</div><div id="previewAddress">-</div></div>
          </div>
        </div>

        <div style="background:#fff; border:1px solid #e6f0ee; border-radius:10px; padding:12px;">
          <h4 style="margin-top:0;">Medical history</h4>
          <div style="font-size:13px; color:#444; display:grid; grid-template-columns:1fr 1fr; gap:8px;">
            <div><div style="color:#777;">Last medical check-up</div><div id="previewLastCheck">-</div></div>
            <div><div style="color:#777;">Known allergies</div><div id="previewAllergies">-</div></div>
            <div style="grid-column:1 / -1;"><div style="color:#777;">Other medical conditions</div><div id="previewOtherMedical">-</div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  

  
                </div>
              </div>

              <div class="slide">
        <div id="medicalSection" class="content-grid profile-grid" style=" height:auto; max-width:1000px; margin:24px auto;">
          <div style= "width:100%; display:flex; justify-content:flex-end;">
            <button id="editPatientInfoBtn" class="btn btn-cancel" style="margin-bottom:12px">Edit Patient Info</button>
          </div>
          <div class="profile-card profile-card--wide">
            <h3>Medical History</h3>
            <ol class="medical-list">
              <li>
                <div class="question-text">Do you consider yourself to be in good health currently?</div>
                <div class="radio-group"><label><input type="radio" name="q1" value="yes" /> Yes</label> <label><input type="radio" name="q1" value="no" /> No</label></div>
              </li>
              <li>
                <div class="question-text">Are you currently undergoing any medical treatment?</div>
                <div class="radio-group"><label><input type="radio" name="q2" value="yes" /> Yes</label> <label><input type="radio" name="q2" value="no" /> No</label></div>
                <div class="answer-field" id="q2_answer" style=" display:none; margin-top:12px;"><input class="form-input" name="q2_details" placeholder="If yes, please describe your treatment"  style="width: 300px;"/></div>
              </li>
              <li>
                <div class="question-text">Are you taking any maintenance medications?</div>
                <div class="radio-group"><label><input type="radio" name="q3" value="yes" /> Yes</label> <label><input type="radio" name="q3" value="no" /> No</label></div>
                <div class="answer-field" id="q3_answer" style="display:none; margin-top:12px;"><input class="form-input" name="q3_details" placeholder="If yes, list medications"  style="width: 300px;"/></div>
              </li>
              <li>
                <div class="question-text">Have you ever been hospitalized for a serious illness or surgery?</div>
                <div class="radio-group"><label><input type="radio" name="q4" value="yes" /> Yes</label> <label><input type="radio" name="q4" value="no" /> No</label></div>
                <div class="answer-field" id="q4_answer" style="display:none; margin-top:12px;"><textarea class="form-input" name="q4_details" placeholder="If yes, describe hospitalization or surgery" style="width: 300px;"></textarea></div>
              </li>
              <li>
                <div class="question-text">Do you have any known allergies (drugs, food, latex, etc.)?</div>
                <div class="radio-group"><label><input type="radio" name="q5" value="yes" /> Yes</label> <label><input type="radio" name="q5" value="no" /> No</label></div>
                <div class="answer-field" id="q5_answer" style=" display:none; margin-top:12px;"><input class="form-input" name="q5_details" placeholder="If yes, list allergies"  style="width: 300px;"/></div>
              </li>
              <li>
                <div class="question-text">Are you currently pregnant or nursing?</div>
                <div class="radio-group"><label><input type="radio" name="q6" value="yes" /> Yes</label> <label><input type="radio" name="q6" value="no" /> No</label></div>
              </li>
              <li>
                <div class="question-text">Date of your last medical check-up</div>
                <div class="answer-field">
                  <input type="date" class="form-input" name="last_check" style="width: 180px;" max="<?php echo date('Y-m-d'); ?>" />
                </div>
              </li>
              <li>
                <div class="question-text">Do you have any other medical conditions or illnesses not listed above?</div>
                <div class="answer-field"><textarea class="form-input" name="other_medical" placeholder="Please list all that apply..." style="width: 150px;"></textarea></div>
              </li>
            </ol>
          </div>

          <div class="profile-card profile-card--narrow">
            <h3>Consent & Acknowledgement</h3>
            <div class="consent-card">
              <label class="consent-main"><input type="checkbox" name="consent" id="consentCheckbox" /> <span>I acknowledge that I have TRUTHFULLY completed the questionnaire and understand the guidelines. I will seek assistance from the staff if needed. I agree to disclose all past illnesses, medical, and dental history.</span></label>
              <p class="consent-note">I understand that providing incorrect information about medications, allergies, or illnesses can be harmful to my health. I will inform the staff of any changes in my health at my next appointment.</p>
              <label class="consent-terms"><input type="checkbox" name="agree_terms" id="agreeTerms" /> <span>I agree and accept all the details above as well as the <a href="#">Terms and Conditions</a> and <a href="#">Privacy Policy</a>.</span></label>
              <div class="form-row"><button id="submitAssessmentBtn" class="btn btn-primary" disabled>Submit Assessment</button></div>
            </div>
          </div>
        </div>

    
        

              </div> <!-- /.slide (medical) -->
            </div> <!-- /.slides -->
          </div> <!-- /#profileSlider -->

          <!-- Full-width update button for profile (spans both columns) -->
          <div class="profile-update-bar">
          </div>
        </div>
     
    </main>
      <script>
        // Selection styles/behavior for calendar dates and time slots.
        // Service pill multi-selection (max 3) is handled in the bottom IIFE.
        (function(){
          // calendar dates: delegate if buttons are added dynamically
          const cal = document.getElementById('calendarDates');
          if (cal) {
            cal.addEventListener('click', (e) => {
              const b = e.target.closest('button');
              if (!b) return;
              // clear previous
              cal.querySelectorAll('button.selected').forEach(x=>x.classList.remove('selected'));
              b.classList.add('selected');
            });
          }

          // time slots: delegate to allow single selection
          const slots = document.getElementById('timeSlotsList');
          if (slots) {
            slots.addEventListener('click', (e) => {
              const item = e.target.closest('.time-slot');
              if (!item) return;
              // only allow selecting available slots
              if (item.classList.contains('unavailable')) return;
              slots.querySelectorAll('.time-slot.selected').forEach(x=>x.classList.remove('selected'));
              item.classList.add('selected');
            });
          }
        })();
      </script>


    <!-- sidebar overlay for mobile -->
    <div id="sidebarOverlay" class="sidebar-overlay" style="display:none"></div>


  <script src="js/menu.js"></script>
  <script src="js/settings.js"></script>

  <script>
    
    
    (async function(){
      document.getElementById('userName').textContent = patientName.split(' ')[0];

      // Top date
      document.getElementById('currentDate').textContent = new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

      // Load existing profile (if authenticated) and prefill patient info form
      (async function loadProfile() {
        try {
          const resp = await fetch('../backend/get_user_info.php', { credentials: 'include' });
          if (!resp.ok) return;
          const j = await resp.json();
          if (!j.success) return;
          const profile = j.profile || {};
          const user = j.user || {};
          const form = document.getElementById('patientInfoForm');
          if (!form) return;
          if (profile.first_name) form.querySelector('[name="first_name"]').value = profile.first_name;
          if (profile.last_name) form.querySelector('[name="last_name"]').value = profile.last_name;
          if (profile.middle_name) form.querySelector('[name="middle_name"]').value = profile.middle_name;
          if (profile.age) form.querySelector('[name="age"]').value = profile.age;
          if (profile.gender) {
            const sel = form.querySelector('[name="gender"]');
            if (sel) {
              Array.from(sel.options).forEach(o => { if (o.text === profile.gender) o.selected = true; });
            }
          }
          if (profile.address) form.querySelector('[name="address"]').value = profile.address;
          if (user.email) form.querySelector('[name="email"]').value = user.email;
          if (user.phone) form.querySelector('[name="mobile"]').value = user.phone;
          // Keep the read-only profileDetails panel in sync on initial load
          try {
            const pd = document.getElementById('profileDetails');
            if (pd) {
              // show the read-only panel if we have profile data
              if ((profile.first_name || profile.last_name || user.phone || user.email)) {
                pd.style.display = '';
              }

              // set the large profile heading to the user's first name when available
              const heading = pd.querySelector('.profile__name');
              if (heading) heading.textContent = profile.first_name || (user.username || patientName).split(' ')[0] || heading.textContent;

              const fullName = ([profile.first_name, profile.middle_name, profile.last_name].filter(Boolean).join(' ')).trim();
              const elName = pd.querySelector('.details__name');
              if (elName) elName.value = fullName || elName.value || '';
              const elGender = pd.querySelector('.details__gender');
              if (elGender) elGender.value = profile.gender || elGender.value || '';
              const elHome = pd.querySelector('.details__home');
              if (elHome) elHome.value = profile.address || elHome.value || '';
              const elAge = pd.querySelector('.details__birth');
              if (elAge) elAge.value = (profile.age || profile.age === 0) ? profile.age : elAge.value || '';
              const elMobile = pd.querySelector('.details__contact');
              if (elMobile) elMobile.value = user.phone || elMobile.value || '';
            }
          } catch (e) { console.warn('Could not sync profileDetails on load', e); }
          // update preview values
          try { document.getElementById('previewNameLine').textContent = ((profile.first_name||'') + ' ' + (profile.last_name||'')).trim() || 'Unnamed'; } catch(e){}
          try { document.getElementById('previewGender').textContent = profile.gender || '-'; } catch(e){}
          try { document.getElementById('previewMobile').textContent = user.phone || '-'; } catch(e){}
          try { document.getElementById('previewAddress').textContent = profile.address || '-'; } catch(e){}

          // update read-only medical history panel if data available
          try {
            const med = j.medical || null;
            if (med) {
              const answers = med.answers || {};
              // helper to set by title text
              document.querySelectorAll('.history__info').forEach(info => {
                const titleEl = info.querySelector('.history__info-title');
                const inputEl = info.querySelector('input, textarea');
                if (!titleEl || !inputEl) return;
                const title = (titleEl.textContent || '').trim().toLowerCase();
                if (title.indexOf('general health') !== -1) {
                  // q1 is yes/no
                  const v = (answers.q1 === 'yes') ? 'Patient reports being in good health currently.' : ((answers.q1 === 'no') ? 'Patient reports not being in good health.' : (inputEl.value || ''));
                  inputEl.value = v;
                } else if (title.indexOf('current treatment') !== -1) {
                  const v = (answers.q2 === 'yes') ? (answers.q2_details || 'Undergoing medical treatment') : 'No current treatment recorded';
                  inputEl.value = v;
                } else if (title.indexOf('maintenance medications') !== -1) {
                  const v = (answers.q3 === 'yes') ? (answers.q3_details || 'Maintenance medications listed') : 'No maintenance medications listed.';
                  inputEl.value = v;
                } else if (title.indexOf('hospitalized') !== -1) {
                  const v = (answers.q4 === 'yes') ? (answers.q4_details || 'Hospitalized previously') : 'No hospitalization or surgery reported';
                  inputEl.value = v;
                } else if (title.indexOf('other medical conditions') !== -1) {
                  inputEl.value = med.other || inputEl.value || '';
                } else if (title.indexOf('known allergies') !== -1) {
                  const v = (answers.q5 === 'yes') ? (answers.q5_details || 'Known allergies listed') : 'No known allergies';
                  inputEl.value = v;
                } else if (title.indexOf('pregnant') !== -1) {
                  const v = (answers.q6 === 'yes') ? 'Yes' : 'No';
                  inputEl.value = v;
                } else if (title.indexOf('last medical check-up') !== -1) {
                  inputEl.value = med.last_check || inputEl.value || '';
                }
              });
            }
          } catch (e) { console.warn('Could not sync medical history on load', e); }
          // Prefer AJAX-fetched username for header (fixes cases where initial PHP render used Guest)
          try {
            const headerNameEl = document.getElementById('userName');
            if (headerNameEl) {
              const derived = (profile.first_name || user.username || patientName || 'Guest').toString().trim();
              headerNameEl.textContent = derived.split(' ')[0] || 'Guest';
            }
          } catch (e) { /* ignore */ }
        } catch (e) { console.warn('Could not load profile', e); }
      })();

      // ===== SERVICE PILLS =====
      const otherInput = document.getElementById('otherService');
      const MAX_SERVICE_SELECTION = 3;
      document.querySelectorAll('.service-pill').forEach(btn => {
  btn.addEventListener('click', () => {
    const selected = document.querySelectorAll('.service-pill.selected');
    if (btn.classList.contains('selected')) {
      btn.classList.remove('selected');
    } else {
      if (selected.length >= MAX_SERVICE_SELECTION) {
        alert(`You can select up to ${MAX_SERVICE_SELECTION} services.`);
        return;
      }
      btn.classList.add('selected');
    }
    otherInput.value = '';
  });
});
      otherInput.addEventListener('input', () => {
        if (otherInput.value.trim().length) document.querySelectorAll('.service-pill').forEach(b => b.classList.remove('selected'));
      });

      // ===== TIME SLOTS (30-min steps, 08:00–18:00) =====
      const slotStart = 8;  // 8 AM
      const slotEnd = 18;   // 6 PM
      const slots = [];
      let slotOverrides = {}; // map time_24 => { available:0|1 }

      async function loadSlotOverrides() {
        try {
          const res = await fetch('../backend/time_slots.php?action=list');
          if (!res.ok) return;
          const arr = await res.json();
          slotOverrides = {};
          if (Array.isArray(arr)) arr.forEach(r => { slotOverrides[r.time_24] = { available: Number(r.available) }; });
        } catch (e) {
          console.warn('Could not load slot overrides', e);
        }
      }

      // Poll for admin changes so user UI stays in sync. Poll interval: 10s.
      let slotPollTimer = null;
      function startSlotPolling() {
        if (slotPollTimer) return;
        slotPollTimer = setInterval(async () => {
          const prevSelected = selectedTime;
          await loadSlotOverrides();
          renderTimeSlots();
          // restore selection if still available
          if (prevSelected) {
            const selStill = !slotOverrides[prevSelected] || slotOverrides[prevSelected].available == 1;
            if (!selStill) {
              selectedTime = null;
              document.querySelectorAll('.time-slot-row .ts-badge').forEach(b => b.classList.remove('selected'));
            }
          }
        }, 10000);
      }
      function stopSlotPolling() { if (slotPollTimer) { clearInterval(slotPollTimer); slotPollTimer = null; } }

      // refresh on window focus (useful after admin edits)
      window.addEventListener('focus', async () => { await loadSlotOverrides(); renderTimeSlots(); });



      function formatTime(h, m = 0) {
  const date = new Date();
  date.setHours(h, m);
  return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
}
      for (let h = slotStart; h < slotEnd; h++) {
  slots.push({
    label: `${formatTime(h,0)} - ${formatTime(h,30)}`,
    value: `${String(h).padStart(2,'0')}:00`
  });
  slots.push({
    label: `${formatTime(h,30)} - ${formatTime(h+1,0)}`,
    value: `${String(h).padStart(2,'0')}:30`
  });
}


      const timeSlotsList = document.getElementById('timeSlotsList');
      let selectedTime = null;

      function isUnavailable(time24) {
        const [hh, mm] = time24.split(':').map(Number);
        const minutes = hh * 60 + mm;
        const beforeNine = minutes < (9 * 60);
        const lunch = minutes >= (12 * 60) && minutes < (13 * 60);
        return beforeNine || lunch;
      }

      function renderTimeSlots() {
        timeSlotsList.innerHTML = '';
        slots.forEach(s => {
          const row = document.createElement('div');
          // check admin overrides first
          const override = slotOverrides[s.value];
          const unavailable = (override ? (override.available == 0) : isUnavailable(s.value));
          row.className = `time-slot-row ${unavailable ? 'unavailable' : 'available'}`;
          row.innerHTML = `
            <span class="ts-time">${s.label}</span>
            <span class="ts-badge ${unavailable ? '' : 'available'}">${unavailable ? 'Unavailable' : 'Available'}</span>
          `;
          if (!unavailable) {
            row.addEventListener('click', () => {
              document.querySelectorAll('.time-slot-row .ts-badge').forEach(b => b.classList.remove('selected'));
              row.querySelector('.ts-badge').classList.add('selected');
              selectedTime = s.value; // HH:MM (24h)
            });
          }
          timeSlotsList.appendChild(row);
        });
      }
      await loadSlotOverrides();
      renderTimeSlots();

      // ===== CALENDAR DATE SELECTION (inline) =====
      let selectedDate = null;
      const calendarDates = document.getElementById('calendarDates');
      const monthYearSpan = document.getElementById('monthYear');
      const prevBtn = document.querySelector('.prev-btn');
      const nextBtn = document.querySelector('.next-btn');
      const selectedDateText = document.getElementById('selectedDateText');
      let currentDate = new Date();

      function renderCalendar() {
        calendarDates.innerHTML = '';
        const year = currentDate.getFullYear();
        const month = currentDate.getMonth();
        monthYearSpan.textContent = currentDate.toLocaleString('en-US', { month: 'long', year: 'numeric' });

        // Compute first day index with Monday as first column (Monday=0)
        const rawFirst = new Date(year, month, 1).getDay(); // Sunday=0
        const firstDay = (rawFirst + 6) % 7; // shift so Monday=0
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        // Insert empty placeholders for days before the 1st
        for (let i = 0; i < firstDay; i++) {
          const emptyCell = document.createElement('div');
          emptyCell.style.cssText = 'background: transparent; cursor: default;';
          calendarDates.appendChild(emptyCell);
        }

        // Today's date (no time) for comparisons
        const today = new Date();
        const todayY = today.getFullYear();
        const todayM = today.getMonth();
        const todayD = today.getDate();

        for (let day = 1; day <= daysInMonth; day++) {
          const dateObj = new Date(year, month, day);
          const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.textContent = day;
          const baseBtnStyle = `padding: 8px 12px; border: 1px solid #dbe8e6; background: #fff; color: #333; border-radius: 10px; cursor: pointer; font-weight: 500; transition: all 0.15s ease; margin: 6px 6px; min-width:54px; height:36px; display:inline-flex; align-items:center; justify-content:center;`;
          btn.style.cssText = baseBtnStyle;

          // Disable days in the past (strict date compare)
          let disabled = false;
          if (year < todayY || (year === todayY && month < todayM) || (year === todayY && month === todayM && day < todayD)) {
            disabled = true;
          }

          if (disabled) {
            // keep the same base button design but make it visually muted and not interactive
            btn.disabled = true;
            btn.classList.add('cal-disabled');
            btn.setAttribute('aria-disabled', 'true');
            btn.setAttribute('tabindex', '-1');
            // apply base style then a muted appearance
            btn.style.cssText = baseBtnStyle + 'opacity:0.55; color:#b7bfc0; cursor:default;';
          } else {
            // If this date was previously selected, mark it as selected on render
            if (selectedDate === dateStr) {
              btn.classList.add('cal-selected');
              // apply matching inline styles so selection is visible despite base inline styles
              btn.style.background = '#026c66';
              btn.style.color = '#fff';
              btn.style.borderColor = '#026c66';
            }

            btn.addEventListener('click', () => {
              document.querySelectorAll('#calendarDates button').forEach(b => {
                b.classList.remove('cal-selected');
                // Preserve the visual style for disabled (non-selectable) dates
                if (!b.classList.contains('cal-disabled') && !b.disabled) {
                  b.style.cssText = baseBtnStyle; // reset to base style for selectable dates
                } else {
                  // Re-apply muted disabled appearance so it doesn't get overwritten
                  b.style.cssText = baseBtnStyle + 'opacity:0.55; color:#b7bfc0; cursor:default;';
                }
              });
              btn.classList.add('cal-selected');
              btn.style.background = '#026c66';
              btn.style.color = '#fff';
              btn.style.borderColor = '#026c66';
              selectedDate = dateStr;
              selectedDateText.textContent = new Date(dateStr).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
            });
          }

          calendarDates.appendChild(btn);
        }
      }
      prevBtn.addEventListener('click', () => { currentDate.setMonth(currentDate.getMonth() - 1); renderCalendar(); });
      nextBtn.addEventListener('click', () => { currentDate.setMonth(currentDate.getMonth() + 1); renderCalendar(); });
      renderCalendar();

      // ===== BOOK APPOINTMENT =====
      const bookBtn = document.querySelector('.book-btn');
      
      // Helper to POST appointment to admin server
      async function postAppointmentToServer(apt) {
        try {
          const res = await fetch('../backend/appointments.php?action=create', {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(apt)
          });
          if (res.ok) {
            console.log('✓ Appointment posted to admin server');
            return true;
          } else {
            console.warn('Server responded with status:', res.status);
            return false;
          }
        } catch (e) {
          console.error('PostAppointmentToServer error:', e);
          return false;
        }
      }

      if (bookBtn) {
        bookBtn.addEventListener('click', () => {
          if (!selectedDate) { alert('Please select a date.'); return; }
          if (!selectedTime) { alert('Please select a time.'); return; }

          const sels = document.querySelectorAll('.service-pill.selected');
          let reason = '';
          if (sels.length) {
            reason = Array.from(sels).map(s => s.getAttribute('data-service')).filter(Boolean).join(', ');
          } else if (otherInput.value && otherInput.value.trim().length) {
            reason = otherInput.value.trim();
          }
          if (!reason) { alert('Please select a service or enter one in "Reason for visit".'); return; }

          try {
            const key = 'quickdent_appointments';
            const raw = localStorage.getItem(key);
            const arr = raw ? JSON.parse(raw) : [];
            const nextId = arr.length ? Math.max(...arr.map(a=>a.id||0)) + 1 : 1;

            const newApt = {
              id: nextId,
              patient: patientName || 'Guest',
              reason,
              provider: 'Clinic',
              status: 'Pending',
              appointment_date: selectedDate,      // YYYY-MM-DD
              appointment_time_24: selectedTime,   // HH:MM
              contact: '',
              notes: '',
              duration_min: 30
            };

            arr.unshift(newApt);
            localStorage.setItem(key, JSON.stringify(arr));
            alert('✓ Appointment booked successfully!');

            // POST to admin server (fire and forget with logging)
            postAppointmentToServer({
              patient: newApt.patient,
              reason: newApt.reason,
              provider: newApt.provider,
              status: newApt.status,
              appointment_date: newApt.appointment_date,
              appointment_time_24: newApt.appointment_time_24,
              contact: newApt.contact,
              notes: newApt.notes,
              duration_min: newApt.duration_min
            }).catch(e => console.error(e));

            // Reset UI
            document.querySelectorAll('.service-pill').forEach(b=>b.classList.remove('selected'));
            otherInput.value = '';
            selectedTime = null;
            selectedDate = null;
            selectedDateText.textContent = 'None selected';
            document.querySelectorAll('.time-slot-row .ts-badge').forEach(b => b.classList.remove('selected'));
            renderCalendar();
            renderTimeSlots();
          } catch (e) {
            console.error(e);
            alert('Unable to save appointment.');
          }
        });
      }

      // ===== PROFILE: save patient info =====
          const savePatientBtn = document.getElementById('savePatientInfo');
      if (savePatientBtn) {
        savePatientBtn.addEventListener('click', async () => {
          const form = document.getElementById('patientInfoForm');
          // required fields: last_name, first_name, mobile
          const required = ['last_name','first_name','mobile'];
          for (const name of required) {
            const el = form.querySelector(`[name="${name}"]`);
            if (!el || !el.value || !el.value.trim()) {
              alert('Please fill the required field: ' + (name.replace('_',' ') ) );
              el && el.focus();
              return;
            }
          }
          const data = {
            last_name: form.querySelector('input[name="last_name"]').value.trim(),
            first_name: form.querySelector('input[name="first_name"]').value.trim(),
            middle_name: form.querySelector('input[name="middle_name"]')?.value.trim() || '',
            phone: form.querySelector('input[name="mobile"]').value.trim() || '',
            email: form.querySelector('input[name="email"]')?.value.trim() || '',
            gender: form.querySelector('select[name="gender"]')?.value || '',
            address: form.querySelector('input[name="address"]')?.value.trim() || '',
            age: form.querySelector('input[name="age"]')?.value ? parseInt(form.querySelector('input[name="age"]')?.value, 10) : null
          };
          try {
            const res = await fetch('../backend/update_user.php', { method: 'POST', credentials: 'include', headers: {'Content-Type':'application/json'}, body: JSON.stringify(data) });
            const j = await res.json();
            if (j.success) {
              alert('Patient info updated');
              // Refresh profile from server to ensure `profiles` table was updated and UI reflects saved values
              try {
                const r2 = await fetch('../backend/get_user_info.php', { credentials: 'include' });
                if (r2.ok) {
                  const fresh = await r2.json();
                  const profile = fresh.profile || {};
                  const user = fresh.user || {};
                  // Update form values (in case server normalized them)
                  if (profile.first_name) form.querySelector('[name="first_name"]').value = profile.first_name;
                  if (profile.last_name) form.querySelector('[name="last_name"]').value = profile.last_name;
                  if (profile.middle_name) form.querySelector('[name="middle_name"]').value = profile.middle_name;
                  if (profile.age) form.querySelector('[name="age"]').value = profile.age;
                  if (profile.gender) {
                    const sel = form.querySelector('[name="gender"]');
                    if (sel) Array.from(sel.options).forEach(o => { if (o.text === profile.gender) o.selected = true; });
                  }
                  if (profile.address) form.querySelector('[name="address"]').value = profile.address;
                  if (user.email) form.querySelector('[name="email"]').value = user.email;
                  if (user.phone) form.querySelector('[name="mobile"]').value = user.phone;
                  // Also update the read-only profileDetails panel so saved data is immediately visible
                  try {
                    const pd = document.getElementById('profileDetails');
                    if (pd) {
                      const fullName = ([profile.first_name, profile.middle_name, profile.last_name].filter(Boolean).join(' ')).trim();
                      const elName = pd.querySelector('.details__name');
                      if (elName) elName.value = fullName || elName.value || '';
                      const elGender = pd.querySelector('.details__gender');
                      if (elGender) elGender.value = profile.gender || elGender.value || '';
                      const elHome = pd.querySelector('.details__home');
                      if (elHome) elHome.value = profile.address || elHome.value || '';
                      const elAge = pd.querySelector('.details__birth');
                      if (elAge) elAge.value = (profile.age || profile.age === 0) ? profile.age : elAge.value || '';
                      const elMobile = pd.querySelector('.details__contact');
                      if (elMobile) elMobile.value = user.phone || elMobile.value || '';
                    }
                  } catch(e) { console.warn('Could not update profileDetails UI', e); }
                }
              } catch(e) { console.warn('Could not refresh profile after save', e); }
              // reveal medical history + consent area and enable submit
              const med = document.getElementById('medicalSection');
              if (med) {
                // animate slider: move to second slide (medical history)
                const slides = document.querySelector('#profileSlider .slides');
                const slider = document.getElementById('profileSlider');
                if (slides) {
                  slides.style.transform = 'translateX(-100%)';
                }
                if (slider) slider.classList.add('is-slid');
                med.scrollIntoView({ behavior: 'smooth', block: 'center' });
              }
              const submitBtn = document.getElementById('submitAssessmentBtn');
              if (submitBtn) submitBtn.disabled = false;
            } else {
              alert('Error: ' + (j.message||'Unknown'));
            }
          } catch (e) { console.error(e); alert('Failed to save'); }
        });
      }

      // allow editing patient info by sliding back
      const editPatientBtn = document.getElementById('editPatientInfoBtn');
      if (editPatientBtn) {
        editPatientBtn.addEventListener('click', () => {
          const slides = document.querySelector('#profileSlider .slides');
          if (slides) slides.style.transform = 'translateX(0)';
          const slider = document.getElementById('profileSlider');
          if (slider) slider.classList.remove('is-slid');
          // make sure the patient info slide is visible again
          const firstSlide = document.querySelector('#profileSlider .slides .slide');
          if (firstSlide) firstSlide.style.display = '';
          const form = document.getElementById('patientInfoForm');
          if (form) form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
      }

      // ===== PROFILE: submit assessment =====
      const submitAssessmentBtn = document.getElementById('submitAssessmentBtn');
      if (submitAssessmentBtn) {
        submitAssessmentBtn.addEventListener('click', async () => {
          // Ensure profile fields are filled
          const form = document.getElementById('patientInfoForm');
          const required = ['last_name','first_name','mobile','email','gender','address','last_check'];
          for (const name of required) {
            const el = document.querySelector(`#profileSection [name="${name}"]`);
            if (!el || !el.value || !el.value.toString().trim()) {
              alert('Please fill the required field: ' + (name.replace('_',' ')));
              el && el.focus();
              return;
            }
          }

          // gather and validate radio answers (all required)
          const answers = {};
          const lis = Array.from(document.querySelectorAll('#profileSection .medical-list li'));
          for (let i=0;i<lis.length;i++) {
            const li = lis[i];
            const radios = li.querySelectorAll('input[type=radio]');
            if (radios.length) {
              const name = radios[0].name;
              const sel = li.querySelector('input[type=radio]:checked');
              if (!sel) {
                alert('Please answer question ' + (i+1));
                li.scrollIntoView({behavior:'smooth', block:'center'});
                return;
              }
              answers[name] = sel.value;
            } else {
              // non-radio item (e.g., date input or free-text)
              const inputEl = li.querySelector('input, textarea, select');
              const inferredName = inputEl ? (inputEl.name || ('q'+(i+1))) : ('q'+(i+1));
              let val = inputEl ? (inputEl.value || '').toString().trim() : '';
              // If it's a date input, attempt to read valueAsDate or attribute value if .value is empty
              if (inputEl && inputEl.type === 'date' && !val) {
                try {
                  if (inputEl.valueAsDate) {
                    const d = inputEl.valueAsDate;
                    const y = d.getFullYear();
                    const m = String(d.getMonth()+1).padStart(2,'0');
                    const dd = String(d.getDate()).padStart(2,'0');
                    val = `${y}-${m}-${dd}`;
                  } else if (inputEl.getAttribute && inputEl.getAttribute('value')) {
                    val = inputEl.getAttribute('value').toString().trim();
                  }
                } catch(e) { /* ignore */ }
              }
              // required: last_check must be answered
              if (val === '' && ['last_check'].includes(inferredName)) {
                alert('Please answer question ' + (i+1));
                inputEl && inputEl.focus();
                li.scrollIntoView({behavior:'smooth', block:'center'});
                return;
              }
              if (val !== '') answers[inferredName] = val;
            }
          }

          // include conditional free-text details when user answered 'yes'
          try {
            if (answers.q2 === 'yes') answers.q2_details = document.querySelector('#profileSection [name="q2_details"]')?.value || '';
            if (answers.q3 === 'yes') answers.q3_details = document.querySelector('#profileSection [name="q3_details"]')?.value || '';
            if (answers.q4 === 'yes') answers.q4_details = document.querySelector('#profileSection [name="q4_details"]')?.value || '';
            if (answers.q5 === 'yes') answers.q5_details = document.querySelector('#profileSection [name="q5_details"]')?.value || '';
          } catch(e) { /* ignore */ }

          // ensure consent checkbox is checked
          const consent = document.getElementById('consentCheckbox') || document.querySelector('#profileSection input[name="consent"]');
          if (consent && !consent.checked) {
            alert('Please acknowledge the consent before submitting the assessment.');
            consent.scrollIntoView({behavior:'smooth', block:'center'});
            return;
          }

          // show preview modal instead of immediately posting
          const modal = document.getElementById('previewModal');
          const body = modal.querySelector('.preview-body');
          body.innerHTML = '';
          // helper: copy current values into attributes/textContent so cloneNode(true) reflects current inputs
          function copyValuesToAttributes(rootEl) {
            if (!rootEl) return;
            rootEl.querySelectorAll('input,textarea,select').forEach(el => {
              const tag = el.tagName.toUpperCase();
              if (tag === 'TEXTAREA') {
                el.textContent = el.value || '';
              } else if (tag === 'SELECT') {
                Array.from(el.options).forEach(opt => {
                  if (opt.selected) opt.setAttribute('selected','selected'); else opt.removeAttribute('selected');
                });
              } else {
                try { el.setAttribute('value', el.value || ''); } catch(e){}
              }
            });
          }
          // clone the medical and consent cards for preview (copy values first)
          const wide = document.querySelector('#profileSection .profile-card--wide');
          const narrow = document.querySelector('#profileSection .profile-card--narrow');
          if (wide) { copyValuesToAttributes(wide); body.appendChild(wide.cloneNode(true)); }
          if (narrow) { copyValuesToAttributes(narrow); body.appendChild(narrow.cloneNode(true)); }
          modal.style.display = 'flex';
          modal.style.pointerEvents = 'auto';

          const closePreview = () => { modal.style.display = 'none'; modal.style.pointerEvents = 'none'; };
          modal.querySelector('.preview-close').onclick = closePreview;
          modal.querySelector('#cancelPreview').onclick = closePreview;

          const confirmBtn = modal.querySelector('#confirmSubmit');
          confirmBtn.onclick = async () => {
            // persist profile first
            const profileData = {
              first_name: form.querySelector('[name="first_name"]').value.trim(),
              last_name: form.querySelector('[name="last_name"]').value.trim(),
              middle_name: form.querySelector('[name="middle_name"]')?.value.trim() || '',
              phone: form.querySelector('[name="mobile"]').value.trim() || '',
              email: form.querySelector('[name="email"]')?.value.trim() || '',
              gender: form.querySelector('[name="gender"]')?.value || '',
              address: form.querySelector('[name="address"]')?.value.trim() || ''
            };
            try {
              const upd = await fetch('../backend/update_user.php', { method: 'POST', credentials: 'include', headers: {'Content-Type':'application/json'}, body: JSON.stringify(profileData) });
              const uj = await upd.json();
              if (!uj.success) { alert('Unable to save profile: ' + (uj.message || 'Unknown')); return; }
            } catch (e) { console.error(e); alert('Failed to save profile'); return; }

            const last_check = document.querySelector('#profileSection [name="last_check"]')?.value || null;
            const other = document.querySelector('#profileSection [name="other_medical"]')?.value || null;
            try {
              const res = await fetch('../backend/save_assessment.php', { method: 'POST', credentials: 'include', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ answers, last_check, other }) });
              const j = await res.json();
              if (j.success) {
                alert('Assessment saved');
                // Slide the profile slider back to the first slide (same behavior as desktop/4k)
                const slides = document.querySelector('#profileSlider .slides');
                const slider = document.getElementById('profileSlider');
                if (slides) slides.style.transform = 'translateX(0)';
                if (slider) slider.classList.remove('is-slid');
                // ensure we scroll to the profile top so the slide is visible on mobile
                try { document.getElementById('profileSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' }); } catch(e){}
                // hide the first slide (patient info) after the slide animation completes so it disappears like before
                setTimeout(() => {
                  const firstSlide = document.querySelector('#profileSlider .slides .slide');
                  if (firstSlide) firstSlide.style.display = 'none';
                }, 360);
                // refresh medical history UI from server so read-only panel shows latest answers
                try {
                  const r3 = await fetch('../backend/get_user_info.php', { credentials: 'include' });
                  if (r3.ok) {
                    const fresh = await r3.json();
                    const med = fresh.medical || null;
                    if (med) {
                      const answers2 = med.answers || {};
                      document.querySelectorAll('.history__info').forEach(info => {
                        const titleEl = info.querySelector('.history__info-title');
                        const inputEl = info.querySelector('input, textarea');
                        if (!titleEl || !inputEl) return;
                        const title = (titleEl.textContent || '').trim().toLowerCase();
                        if (title.indexOf('general health') !== -1) {
                          inputEl.value = (answers2.q1 === 'yes') ? 'Patient reports being in good health currently.' : ((answers2.q1 === 'no') ? 'Patient reports not being in good health.' : inputEl.value || '');
                        } else if (title.indexOf('current treatment') !== -1) {
                          inputEl.value = (answers2.q2 === 'yes') ? (answers2.q2_details || 'Undergoing medical treatment') : 'No current treatment recorded';
                        } else if (title.indexOf('maintenance medications') !== -1) {
                          inputEl.value = (answers2.q3 === 'yes') ? (answers2.q3_details || 'Maintenance medications listed') : 'No maintenance medications listed.';
                        } else if (title.indexOf('hospitalized') !== -1) {
                          inputEl.value = (answers2.q4 === 'yes') ? (answers2.q4_details || 'Hospitalized previously') : 'No hospitalization or surgery reported';
                        } else if (title.indexOf('other medical conditions') !== -1) {
                          inputEl.value = med.other || inputEl.value || '';
                        } else if (title.indexOf('known allergies') !== -1) {
                          inputEl.value = (answers2.q5 === 'yes') ? (answers2.q5_details || 'Known allergies listed') : 'No known allergies';
                        } else if (title.indexOf('pregnant') !== -1) {
                          inputEl.value = (answers2.q6 === 'yes') ? 'Yes' : 'No';
                        } else if (title.indexOf('last medical check-up') !== -1) {
                          inputEl.value = med.last_check || inputEl.value || '';
                        }
                      });
                    }
                  }
                } catch(e) { console.warn('Could not refresh medical history after save', e); }
              } else alert('Error: ' + (j.message||'Unknown'));
            } catch (e) { console.error(e); alert('Failed to save assessment'); }

            closePreview();
          };
        });
      }

      // ===== CONDITIONAL FIELDS: show details when Yes selected =====
      function toggleConditional(name, targetId) {
        document.querySelectorAll(`input[name="${name}"]`).forEach(r => {
          r.addEventListener('change', () => {
            const target = document.getElementById(targetId);
            if (!target) return;
            if (r.value === 'yes' && r.checked) {
              target.style.display = 'block';
              const focusable = target.querySelector('input, textarea, select');
              if (focusable) try { focusable.focus(); } catch(e){}
            }
            if (r.value === 'no' && r.checked) {
              target.style.display = 'none';
              const focusable = target.querySelector('input, textarea, select');
              if (focusable) try { focusable.blur(); } catch(e){}
            }
          });
        });
      }
      // initialize toggle for q2, q3, q4 and q5
      toggleConditional('q2','q2_answer');
      toggleConditional('q3','q3_answer');
      toggleConditional('q4','q4_answer');
      toggleConditional('q5','q5_answer');

      // ensure fields are visible if page restored with values
      document.addEventListener('DOMContentLoaded', () => {
        ['q2','q3','q4','q5'].forEach(q => {
          const yes = document.querySelector(`input[name="${q}"][value="yes"]`);
          if (yes && yes.checked) {
            const el = document.getElementById(q + '_answer');
            if (el) el.style.display = 'block';
          }
        });
      });
    })();
  </script>
  <!-- sidebar toggle handled by menu.js -->
</body>
</html>