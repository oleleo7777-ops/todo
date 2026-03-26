



<!--   login-dashboard      -->
  
<?php
session_start();
$errors = [
    'login' => $_SESSION['login_error'] ?? '',
    'register' => $_SESSION['register_error'] ?? '',
];

$activeForm = $_SESSION['active_form'] ?? 'login';

unset($_SESSION['login_error'], $_SESSION['register_error'], $_SESSION['active_form']);

function showError($error) {
    return !empty($error) ? "<p class='error-message'>" . htmlspecialchars($error) . "</p>" : '';
}

function isActiveForm($formName, $activeForm) {
    return $formName === $activeForm ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuickDent - Dental Appointment System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/login_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>
    <!-- HEADER -->
    <header>
      <div class="container">
        <nav>
          <a href="#" class="logo"> <i class="fa-solid fa-tooth"></i> QuickDent </a>
          <div class="nav">
            <ul class="nav-links" id="navLinks">
              <li><a href="#about">About</a></li>
              <li><a href="#services">Services</a></li>
              <li><a href="#feedback">Feedback</a></li>
              <li><a href="#contact">Contact</a></li>
              <li><a href="#">Terms and Privacy Policies</a></li>
            </ul>
            <button class="btnLogin-popup">Login</button>
          </div>

          <div class="burger" id="burger">
            <span></span>
            <span></span>
            <span></span>
          </div>
        </nav>
      </div>
    </header>

    <!-- ========== HERO SECTION ========== -->
    <section class="hero">
      <div class="container">
        <div class="hero__content">
          <div class="hero__text-group">
            <h1 class="hero__title">
              Your smile, <br />
              our prioriteeth
            </h1>
            <p class="hero__subtitle">
              Find, Book, and Manage Your Dental Appointments Easily In QuickDent

QuickDent a simple way to book dental appointments online. Patients can book, manage, and track their appointments easily, while clinics can organize schedules quickly and efficiently.  making dental care more convenient and accessible for everyone.

            </p>
            <div class="hero__cta">
              <button class="btn btn--primary btnLogin-popup">Book Appointment</button>
              <button class="btn btn--outline">Learn More</button>
            </div>
          </div>
          <img src="quickdent1/images/dentist.png" alt="Dentist" class="hero__image" />
        </div>
      </div>
    </section>

    <!-- ==================== SERVICES SECTION ==================== -->
    <section class="services">
        <div class="container">
            <h2 class="services__title">OUR SERVICES</h2>
            <div class="services__grid">
                <article class="service">
                    <img src="images/callendar.png" alt="Calendar service" class="service__icon">
                    <p class="service__text">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor.</p>
                </article>
                <article class="service">
                    <img src="images/callendar.png" alt="Calendar service" class="service__icon">
                    <p class="service__text">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor.</p>
                </article>
                <article class="service">
                    <img src="images/callendar.png" alt="Calendar service" class="service__icon">
                    <p class="service__text">Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- ==================== FOOTER ==================== -->
    <footer class="footer">
        <div class="container">
            <div class="footer__grid">
                <div class="footer__about">
                    <img src="images/qcklogo.png" alt="QuickDent" class="footer__logo">
                    <h3 class="footer__brand">QuickDent</h3>
                    <p class="footer__description">Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry's standard dummy text ever since the 1500s.</p>
                </div>
                <div class="footer__section">
                    <h3 class="footer__title">INFORMATION</h3>
                    <ul class="footer__links">
                        <li><a href="#" class="footer__link">Home</a></li>
                        <li><a href="#" class="footer__link">About us</a></li>
                        <li><a href="#" class="footer__link">Contact us</a></li>
                        <li><a href="#" class="footer__link">Privacy policy</a></li>
                    </ul>
                </div>
                <div class="footer__section">
                    <h3 class="footer__title">GET IN TOUCH</h3>
                    <p class="footer__contact">09637802851</p>
                    <p><a href="https://www.facebook.com/sejxa" class="footer__link">QuickDent Official</a></p>
                </div>
            </div>
        </div>
    </footer>

    <!-- ==================== LOGIN POPUP ==================== -->
    <!-- Overlay backdrop for popup -->
    <div class="popup-overlay" id="popupOverlay"></div>
    
    <!-- Small popup with login/register buttons -->
    <div class="login-popup" id="loginPopup">
        <span class="close-btn" id="closePopup">&times;</span>
        <h2>Login</h2>
        <form>
            <button type="button" id="usersLoginBtn" class="btn-users" onclick="usersLoginHandler(event)">Users login</button>
            <button type="button" id="adminLoginBtn" class="btn-admin">Admin log in</button>
        </form>
    </div>

    <!-- Modal backdrop for login/register container -->
    <div class="modal-overlay" id="modalOverlay"></div>

    <!-- Main login/register modal with two-panel design -->
    <div class="auth-modal modal-container" id="loginContainer">
        <span class="modal-close" id="closeContainer">&times;</span>
        
        <div class="auth-modal__content">
            <!-- LEFT PANEL - FORM -->
            <div class="auth-modal__form-panel">
                <!-- LOGIN FORM -->
                <div class="auth-form login-form" id="loginForm">
                    <h2 class="auth-form__title">Login</h2>
                    <form method="post" onsubmit="return false;">
                        <?= showError($errors['login']); ?>
                        <div class="input-group">
                            <input type="text" name="username" placeholder="Username or Phone" required class="input-field"/>
                            <i class="fa-solid fa-user input-icon"></i>
                        </div>
                        <div class="input-group">
                            <input type="password" name="password" placeholder="Password" required class="input-field"/>
                            <i class="fa-solid fa-lock input-icon"></i>
                        </div>
                        <a href="#" class="forgot-link">Forgot password?</a>
                        <button type="submit" class="btn-submit">Login</button>
                    </form>
                    <div class="auth-toggle">
                        <p>Don't have an account? <button type="button" class="toggle-btn" id="toRegister">Register</button></p>
                    </div>
                </div>

                <!-- REGISTER FORM -->
                <div class="auth-form register-form" id="registerForm" style="display: none;">
                    <h2 class="auth-form__title">Register</h2>
                    <form method="post" onsubmit="return false;">
                        <?= showError($errors['register']); ?>
                        <div class="input-group">
                            <input type="text" name="username" placeholder="Username" required class="input-field"/>
                            <i class="fa-solid fa-user input-icon"></i>
                        </div>
                        <div class="input-group">
                            <input type="tel" name="phone" placeholder="Phone Number" required pattern="[0-9]+" class="input-field"/>
                            <i class="fa-solid fa-phone input-icon"></i>
                        </div>
                        <div class="input-group">
                            <input type="password" name="password" placeholder="Password" required class="input-field"/>
                            <i class="fa-solid fa-lock input-icon"></i>
                        </div>
                        <button type="submit" class="btn-submit">Register</button>
                    </form>
                    <div class="auth-toggle">
                        <p>Already have an account? <button type="button" class="toggle-btn" id="toLogin">Login</button></p>
                    </div>
                </div>
            </div>

            <!-- RIGHT PANEL - GRADIENT BACKGROUND -->
            <div class="auth-modal__side-panel">
                <!-- LOGIN SIDE PANEL -->
                <div class="side-panel login-side" id="loginSide">
                    <div class="side-panel__content">
                        <h3>Welcome To Quickdent</h3>
                       
                    </div>
                </div>

                <!-- REGISTER SIDE PANEL -->
                <div class="side-panel register-side" id="registerSide" style="display: none;">
                    <div class="side-panel__content">
                        <h3>Hello, Welcome!</h3>
                
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Login Panel -->
    <div class="modal-overlay" id="adminOverlay" style="display: none;"></div>
    <div class="admin-login-panel" id="adminLoginPanel" style="display: none;">
        <span class="close-btn" id="closeAdminPanel">&times;</span>
        <h2>Admin Login</h2>
        <form id="adminLoginForm">
            <div class="input-group">
                <i class="fa-solid fa-user input-icon"></i>
                <input type="text" id="admin_id" name="admin_id" placeholder="User ID" required class="input-field">
            </div>

            <div class="input-group">
                <input type="password" id="admin_password" name="admin_password" placeholder="Password" required class="input-field">
                <i class="fa-solid fa-lock input-icon"></i>
            </div>

            <label class="remember-check">
                <input type="checkbox" name="remember">
                <span>Remember me</span>
            </label>

            <a href="#" class="forgot-link">Forgot password?</a>

            <button type="submit" class="btn-submit">Login</button>
            <button type="button" class="btn-back" id="backToSSO">Back</button>
        </form>
    </div>

    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
    <script src="loginjs/js/index.js"></script>
    <script src="loginjs/js/auth.js"></script>
</body>
</html>