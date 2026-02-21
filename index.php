<?php
session_start();
$_SESSION['register_step'] = $_SESSION['register_step'] ?? 1;
require_once 'config.php';

if (isset($_GET['form']) && $_GET['form'] === 'login') {
  $_SESSION['active_form'] = 'login';

  // Reset registration state when going back to login
  unset(
    $_SESSION['register_step'],
    $_SESSION['otp'],
    $_SESSION['otp_email'],
    $_SESSION['otp_verified'],
    $_SESSION['register_error'],
    $_SESSION['login_error'],
  );
}

if (isset($_GET['form']) && $_GET['form'] === 'login') {
  $_SESSION['active_form'] = 'login';
}

if (
  isset($_GET['form']) &&
  $_GET['form'] === 'register' &&
  empty($_SESSION['register_success'])
) {
  $_SESSION['active_form'] = 'register';

  if (!isset($_SESSION['register_step'])) {
    $_SESSION['register_step'] = 1;
  }
}

$errors = [
  'login' => $_SESSION['login_error'] ?? '',
  'register' => $_SESSION['register_error'] ?? ''
];
$activeForm = $_SESSION['active_form'] ?? 'login';

// === HANDLE ERROR MESSAGES FROM SESSION VALIDATOR ===
$status_message = '';
$status_type = '';

if (isset($_GET['error'])) {
  $error_code = $_GET['error'];

  $error_messages = [
    'account_inactive' => [
      'title' => '🚫 Account Deactivated',
      'message' => 'Your account has been deactivated by an administrator. Please contact support if you believe this is a mistake.',
      'type' => 'error',
      'icon' => '🚫'
    ],
    'account_deleted' => [
      'title' => '❌ Account Deleted',
      'message' => 'Your account has been permanently deleted. If you need to play again, please register a new account.',
      'type' => 'error',
      'icon' => '❌'
    ],
    'user_deleted' => [
      'title' => '❌ Account Not Found',
      'message' => 'Your account no longer exists in our system. Please register a new account to continue.',
      'type' => 'error',
      'icon' => '❌'
    ],
    'force_logout' => [
      'title' => '⚠️ Logged Out by Administrator',
      'message' => 'You were logged out by an administrator. This may be due to a security check or account update. Please log in again.',
      'type' => 'warning',
      'icon' => '⚠️'
    ],
    'session_expired' => [
      'title' => '⏰ Session Expired',
      'message' => 'Your session has expired for security reasons. Please log in again to continue.',
      'type' => 'info',
      'icon' => '⏰'
    ],
    'no_room_access' => [
      'title' => '🔒 Room Access Revoked',
      'message' => 'Your access to the game room has been revoked. Please contact your Game Master.',
      'type' => 'error',
      'icon' => '🔒'
    ]
  ];

  if (isset($error_messages[$error_code])) {
    $error_data = $error_messages[$error_code];
    $status_message = $error_data['message'];
    $status_type = $error_data['type'];
    $status_icon = $error_data['icon'];
    $status_title = $error_data['title'];
  }
}

function showError($error)
{
  return !empty($error) ? "<p class='error-message'>$error</p>" : '';
}

function isActiveForm($formName, $activeForm)
{
  return $formName === $activeForm ? 'active' : '';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Math Quest</title>
  <meta name="theme-color" content="#87CEEB">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="Math Quest">
  <link rel="manifest" href="manifest.json">
  <link rel="apple-touch-icon" href="icons/icon-192.png">
  <link rel="icon" type="image/png" sizes="192x192" href="icons/icon-192.png">

  <link rel="stylesheet" href="css/lp.css" />

  <style>
    /* Cool Modal Popup Overlay */
    .status-modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.85);
      backdrop-filter: blur(8px);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      padding: 20px;
      animation: fadeIn 0.3s ease-out;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
      }

      to {
        opacity: 1;
      }
    }

    /* Modal Card */
    .status-modal {
      width: 100%;
      max-width: 420px;
      background: linear-gradient(145deg, #1a1a1a, #0d0d0d);
      border-radius: 24px;
      overflow: hidden;
      box-shadow:
        0 20px 60px rgba(0, 0, 0, 0.5),
        0 0 0 1px rgba(255, 255, 255, 0.1);
      animation: modalBounce 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
      position: relative;
    }

    @keyframes modalBounce {
      0% {
        opacity: 0;
        transform: scale(0.3) translateY(-100px);
      }

      50% {
        transform: scale(1.05);
      }

      100% {
        opacity: 1;
        transform: scale(1) translateY(0);
      }
    }

    /* Colorful Header Strip */
    .status-modal-header {
      padding: 0;
      height: 8px;
      background: linear-gradient(90deg,
          #ff6b6b 0%,
          #ffd93d 25%,
          #4fc3f7 50%,
          #4caf50 75%,
          #ff6b6b 100%);
      background-size: 200% 100%;
      animation: gradientShift 3s linear infinite;
    }

    .status-modal-header.error {
      background: linear-gradient(90deg, #ff6b6b, #ee5a6f, #c92a2a);
    }

    .status-modal-header.warning {
      background: linear-gradient(90deg, #ffd93d, #ffc93d, #f59f00);
    }

    .status-modal-header.info {
      background: linear-gradient(90deg, #4fc3f7, #42a5f5, #1976d2);
    }

    @keyframes gradientShift {
      0% {
        background-position: 0% 50%;
      }

      100% {
        background-position: 200% 50%;
      }
    }

    /* Modal Content */
    .status-modal-content {
      padding: 32px 24px 24px;
      text-align: center;
    }

    /* Animated Icon */
    .status-icon-container {
      width: 80px;
      height: 80px;
      margin: 0 auto 20px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.5rem;
      animation: iconPulse 2s ease-in-out infinite;
      position: relative;
    }

    .status-modal.error .status-icon-container {
      background: linear-gradient(135deg, rgba(255, 107, 107, 0.2), rgba(201, 42, 42, 0.2));
      box-shadow: 0 0 0 8px rgba(255, 107, 107, 0.1),
        0 0 30px rgba(255, 107, 107, 0.3);
    }

    .status-modal.warning .status-icon-container {
      background: linear-gradient(135deg, rgba(255, 217, 61, 0.2), rgba(245, 159, 0, 0.2));
      box-shadow: 0 0 0 8px rgba(255, 217, 61, 0.1),
        0 0 30px rgba(255, 217, 61, 0.3);
    }

    .status-modal.info .status-icon-container {
      background: linear-gradient(135deg, rgba(79, 195, 247, 0.2), rgba(25, 118, 210, 0.2));
      box-shadow: 0 0 0 8px rgba(79, 195, 247, 0.1),
        0 0 30px rgba(79, 195, 247, 0.3);
    }

    @keyframes iconPulse {

      0%,
      100% {
        transform: scale(1);
      }

      50% {
        transform: scale(1.1);
      }
    }

    /* Rotating Ring Effect */
    .status-icon-container::before {
      content: '';
      position: absolute;
      inset: -4px;
      border-radius: 50%;
      border: 2px solid transparent;
      animation: rotate 3s linear infinite;
    }

    .status-modal.error .status-icon-container::before {
      border-top-color: #ff6b6b;
      border-right-color: #ff6b6b;
    }

    .status-modal.warning .status-icon-container::before {
      border-top-color: #ffd93d;
      border-right-color: #ffd93d;
    }

    .status-modal.info .status-icon-container::before {
      border-top-color: #4fc3f7;
      border-right-color: #4fc3f7;
    }

    @keyframes rotate {
      from {
        transform: rotate(0deg);
      }

      to {
        transform: rotate(360deg);
      }
    }

    /* Text Styling */
    .status-title {
      font-size: 1.5rem;
      font-weight: 800;
      margin-bottom: 12px;
      background: linear-gradient(135deg, #fff, #ddd);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      line-height: 1.2;
    }

    .status-message {
      font-size: 1rem;
      color: #b0b0b0;
      line-height: 1.6;
      margin-bottom: 20px;
    }

    /* Help Box */
    .status-help {
      margin-top: 20px;
      padding: 16px;
      background: rgba(255, 255, 255, 0.03);
      border-radius: 12px;
      border: 1px solid rgba(255, 255, 255, 0.1);
      font-size: 0.9rem;
      text-align: left;
      color: #999;
      line-height: 1.6;
    }

    .status-help strong {
      color: #fff;
      font-weight: 700;
    }

    /* Action Button */
    .status-action-btn {
      width: 100%;
      padding: 14px 24px;
      border: none;
      border-radius: 12px;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
      text-transform: uppercase;
      letter-spacing: 1px;
      position: relative;
      overflow: hidden;
    }

    .status-modal.error .status-action-btn {
      background: linear-gradient(135deg, #ff6b6b, #ee5a6f);
      color: white;
      box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
    }

    .status-modal.warning .status-action-btn {
      background: linear-gradient(135deg, #ffd93d, #ffc93d);
      color: #000;
      box-shadow: 0 4px 15px rgba(255, 217, 61, 0.4);
    }

    .status-modal.info .status-action-btn {
      background: linear-gradient(135deg, #4fc3f7, #42a5f5);
      color: white;
      box-shadow: 0 4px 15px rgba(79, 195, 247, 0.4);
    }

    .status-action-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(255, 107, 107, 0.6);
    }

    .status-action-btn:active {
      transform: translateY(0);
    }

    /* Ripple Effect */
    .status-action-btn::before {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      width: 0;
      height: 0;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.5);
      transform: translate(-50%, -50%);
      transition: width 0.6s, height 0.6s;
    }

    .status-action-btn:active::before {
      width: 300px;
      height: 300px;
    }

    /* Close Icon (X) */
    .status-close {
      position: absolute;
      top: 16px;
      right: 16px;
      width: 32px;
      height: 32px;
      background: rgba(255, 255, 255, 0.1);
      border: none;
      border-radius: 50%;
      color: #fff;
      font-size: 18px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.3s;
      z-index: 10;
    }

    .status-close:hover {
      background: rgba(255, 255, 255, 0.2);
      transform: rotate(90deg);
    }

    /* Closing Animation */
    .status-modal-overlay.closing {
      animation: fadeOut 0.3s ease-out forwards;
    }

    .status-modal-overlay.closing .status-modal {
      animation: modalZoomOut 0.3s ease-out forwards;
    }

    @keyframes fadeOut {
      to {
        opacity: 0;
      }
    }

    @keyframes modalZoomOut {
      to {
        transform: scale(0.8);
        opacity: 0;
      }
    }

    /* Mobile Optimizations */
    @media (max-width: 480px) {
      .status-modal {
        max-width: 90%;
        border-radius: 20px;
      }

      .status-modal-content {
        padding: 28px 20px 20px;
      }

      .status-icon-container {
        width: 70px;
        height: 70px;
        font-size: 2rem;
      }

      .status-title {
        font-size: 1.3rem;
      }

      .status-message {
        font-size: 0.9rem;
      }

      .status-help {
        padding: 14px;
        font-size: 0.85rem;
      }

      .status-action-btn {
        padding: 12px 20px;
        font-size: 0.9rem;
      }
    }

    /* Tablet */
    @media (min-width: 481px) and (max-width: 768px) {
      .status-modal {
        max-width: 85%;
      }
    }

    /* Prevent body scroll when modal is open */
    body.modal-open {
      overflow: hidden;
    }

    /* Accessibility: Focus styles */
    .status-action-btn:focus,
    .status-close:focus {
      outline: 3px solid rgba(255, 255, 255, 0.5);
      outline-offset: 2px;
    }
  </style>

  <script>
    console.group("Math Quest Debug");
    console.log("Active Form:", "<?= $activeForm ?>");
    console.log("Register Step:", "<?= $_SESSION['register_step'] ?? 'undefined' ?>");
    console.log("Register Error:", "<?= addslashes($_SESSION['register_error'] ?? '') ?>");
    console.log("Login Error:", "<?= addslashes($_SESSION['login_error'] ?? '') ?>");
    console.groupEnd();
  </script>
</head>

<body>
  <div class="container">

    <!-- Status Modal Popup (if any error from session validator) -->
    <?php if ($status_message): ?>
      <div class="status-modal-overlay" id="statusModalOverlay">
        <div class="status-modal <?= $status_type ?>" id="statusModal">
          <div class="status-modal-header <?= $status_type ?>"></div>

          <button class="status-close" onclick="dismissModal()" aria-label="Close">×</button>

          <div class="status-modal-content">
            <div class="status-icon-container">
              <div class="status-icon"><?= $status_icon ?></div>
            </div>

            <h2 class="status-title"><?= $status_title ?></h2>
            <p class="status-message"><?= htmlspecialchars($status_message) ?></p>

            <?php if ($status_type === 'error' && in_array($_GET['error'] ?? '', ['account_inactive', 'account_deleted'])): ?>
              <div class="status-help">
                <strong>📞 Need Help?</strong><br><br>
                <?php if (($_GET['error'] ?? '') === 'account_inactive'): ?>
                  Contact your administrator at <strong>support@mathquest.com</strong> or ask your Game Master for assistance.
                <?php else: ?>
                  If you need to continue playing, you can register a new account using the registration form below.
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if ($status_type === 'warning'): ?>
              <div class="status-help">
                <strong>ℹ️ What happened?</strong><br><br>
                This is a routine security measure. Simply log in again to continue playing.
              </div>
            <?php endif; ?>

            <button class="status-action-btn" onclick="dismissModal()">
              <?php
              if ($status_type === 'error') {
                echo 'I Understand';
              } else if ($status_type === 'warning') {
                echo 'Continue';
              } else {
                echo 'Got It';
              }
              ?>
            </button>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="form-box <?= isActiveForm('login', $activeForm); ?>" id="login-form">

      <div class="logo-area">
        <div class="logo-wrapper">
          <img src="images/logo.png" alt="Math Quest Logo">
        </div>
      </div>

      <form action="login_register.php" method="post">
        <h2>Login</h2>
        <?= showError($errors['login']); ?>
        <input type="email" name="email" placeholder="Email" required />
        <input
          type="password"
          name="password"
          placeholder="Password"
          required />
        <button type="submit" name="login">Login</button>
        <p>
          Don't have an account?<a href="index.php?form=register">Register</a>
        </p>
      </form>
    </div>

    <div class="form-box <?= isActiveForm('register', $activeForm); ?>" id="register-form">
      <form action="login_register.php" method="post" class="position: relative;">

        <h2>Register</h2>
        <?= showError($errors['register']); ?>

        <?php if ($_SESSION['register_step'] == 1): ?>
          <!-- STEP 1 -->

          <input type="email" name="email" required placeholder="Email">
          <button name="send_otp">Send OTP</button>
          <p>
            Already have an account?<a href="index.php?form=login">Login</a>
          </p>

        <?php elseif ($_SESSION['register_step'] == 2): ?>
          <!-- STEP 2 -->
          <p>Email sent to <b><?= $_SESSION['otp_email'] ?></b></p>
          <input type="text" name="otp" placeholder="Enter OTP" required>
          <button name="verify_otp">Verify OTP</button>
          <p>
            Already have an account?<a href="index.php?form=login">Login</a>
          </p>

        <?php elseif ($_SESSION['register_step'] == 3 && $_SESSION['otp_verified']): ?>
          <!-- STEP 3 -->
          <input type="hidden" name="email" autocomplete="email" value="<?= $_SESSION['otp_email'] ?>">

          <input type="text" name="name" placeholder="Name" autocomplete="name" required>

          <input type="password" name="password" placeholder="Password" autocomplete="new-password" required>
          <input type="password" name="confirmPassword" placeholder="Confirm Password" autocomplete="new-password" required>

          <select name="role" required>
            <option value="user">User</option>
            <option value="admin">Admin</option>
          </select>

          <button type="submit" name="register">Register</button>
          <p>
            Already have an account?<a href="index.php?form=login">Login</a>
          </p>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <script src="js/main.js"></script>
  <script>
    // Dismiss modal with animation
    function dismissModal() {
      const overlay = document.getElementById('statusModalOverlay');
      if (overlay) {
        overlay.classList.add('closing');
        document.body.classList.remove('modal-open');

        setTimeout(() => {
          overlay.remove();
        }, 300);
      }
    }

    // Close modal when clicking outside
    document.addEventListener('DOMContentLoaded', () => {
      const overlay = document.getElementById('statusModalOverlay');

      if (overlay) {
        // Prevent body scroll when modal is open
        document.body.classList.add('modal-open');

        // Click outside to close
        overlay.addEventListener('click', (e) => {
          if (e.target === overlay) {
            dismissModal();
          }
        });

        // ESC key to close
        document.addEventListener('keydown', (e) => {
          if (e.key === 'Escape') {
            dismissModal();
          }
        });
      }
    });

    // Auto-dismiss info/warning messages after 10 seconds
    window.addEventListener('DOMContentLoaded', () => {
      const modal = document.querySelector('.status-modal');
      if (modal && (modal.classList.contains('info') || modal.classList.contains('warning'))) {
        setTimeout(() => {
          dismissModal();
        }, 10000);
      }
    });

    // Clear URL parameter after displaying message
    if (window.location.search.includes('error=')) {
      const url = new URL(window.location);
      url.searchParams.delete('error');
      window.history.replaceState({}, document.title, url.pathname);
    }

    // Add ripple effect to button
    document.addEventListener('DOMContentLoaded', () => {
      const btn = document.querySelector('.status-action-btn');
      if (btn) {
        btn.addEventListener('click', function(e) {
          // Button will trigger dismissModal via onclick
          // This is just for the visual ripple effect
        });
      }
    });

    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.getRegistrations()
          .then(registrations => {
            const stale = registrations
              .filter(reg => reg.active && reg.active.scriptURL.includes('/service-worker.js'))
              .map(reg => reg.unregister());
            return Promise.all(stale);
          })
          .then(() => navigator.serviceWorker.register('./sw.js', { scope: './' }))
          .then(reg => console.log('[Math Quest] SW registered:', reg.scope))
          .catch(err => console.error('[Math Quest] SW error:', err));
      });
    }
  </script>
</body>

</html>
