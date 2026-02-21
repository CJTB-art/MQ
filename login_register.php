<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config.php'; // Ensure your DB connection is included

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: index.php");
  exit;
}

if (
  isset($_GET['form']) &&
  $_GET['form'] === 'register' &&
  empty($_SESSION['register_success'])
) {
  $_SESSION['active_form'] = 'register';

  // ✅ CLEAR OLD ERRORS
  unset($_SESSION['register_error']);

  if (!isset($_SESSION['register_step'])) {
    $_SESSION['register_step'] = 1;
  }
}

if (isset($_GET['form']) && $_GET['form'] === 'login') {
  $_SESSION['active_form'] = 'login';

  unset(
    $_SESSION['login_error'],
    $_SESSION['register_error'],
    $_SESSION['register_step'],
    $_SESSION['otp'],
    $_SESSION['otp_email'],
    $_SESSION['otp_verified']
  );
}

// === REGISTER USER ===
if (isset($_POST['register'])) {

  if (!isset($_POST['password'], $_POST['confirmPassword'])) {
    $_SESSION['register_error'] = 'Invalid form submission.';
    header("Location: index.php");
    exit;
  }

  if ($_POST['password'] !== $_POST['confirmPassword']) {
    $_SESSION['register_error'] = 'Passwords do not match!';
    $_SESSION['active_form'] = 'register';
    header("Location: index.php");
    exit;
  }

  // Get and trim data
  error_log("REGISTER ATTEMPT: " . json_encode($_POST));

  $_SESSION['active_form'] = 'register';

  $name = trim($_POST['name']);
  $email = trim($_POST['email']);
  $password_raw = $_POST['password'];
  $role = $_POST['role'];

  // Basic validation
  if (empty($name) || empty($email) || empty($password_raw) || empty($role)) {
    $_SESSION['register_error'] = 'All fields are required!';
    $_SESSION['register_data'] = $_POST;
    error_log("REGISTER ERROR: " . ($_SESSION['register_error'] ?? 'unknown'));
    header("Location: index.php");
    exit();
  }

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['register_error'] = 'Invalid email format!';
    $_SESSION['register_data'] = $_POST;
    error_log("REGISTER ERROR: " . ($_SESSION['register_error'] ?? 'unknown'));

    header("Location: index.php");
    exit();
  }

  // Hash the password
  $password = password_hash($password_raw, PASSWORD_DEFAULT);

  // Check if email already exists
  $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $stmt->store_result();

  if ($stmt->num_rows > 0) {
    $_SESSION['register_error'] = 'Email is already registered!';
    $_SESSION['register_data'] = $_POST;
    error_log("REGISTER ERROR: " . ($_SESSION['register_error'] ?? 'unknown'));
  } else {
    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, theme) VALUES (?, ?, ?, ?, 'black')");
    $stmt->bind_param("ssss", $name, $email, $password, $role);

    if ($stmt->execute() === false) {
      $_SESSION['register_error'] = 'Registration failed. Please try again.';
      error_log("REGISTER ERROR: " . ($_SESSION['register_error'] ?? 'unknown'));
    } else {
      unset($_SESSION['register_data']); // clear form data
      unset(
        $_SESSION['otp'],
        $_SESSION['otp_email'],
        $_SESSION['otp_verified'],
        $_SESSION['register_step']
      );
      $_SESSION['register_success'] = 'Registration successful!';
      $_SESSION['active_form'] = 'login';
    }
  }

  header("Location: index.php");
  exit();
}

// === LOGIN USER ===
$is_login_attempt = isset($_POST['login']) ||
  (
    isset($_POST['email'], $_POST['password']) &&
    !isset($_POST['register']) &&
    !isset($_POST['send_otp']) &&
    !isset($_POST['verify_otp'])
  );

if ($is_login_attempt) {
  $email = trim($_POST['email']);
  $password = $_POST['password'];

  // Fetch user
  $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    if (password_verify($password, $user['password'])) {

      // ✅ UPDATE LAST LOGIN TIMESTAMP
      $updateLogin = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
      $updateLogin->bind_param("i", $user['id']);
      $updateLogin->execute();

      // Regenerate session ID
      session_regenerate_id(true);

      // Store session info
      $_SESSION['id']    = $user['id'];
      $_SESSION['name']  = $user['name'];
      $_SESSION['email'] = $user['email'];
      $_SESSION['role']  = $user['role'];
      $_SESSION['theme'] = $user['theme']; // <-- STEP 10A (Load theme)

      // === Ensure user_theme_unlock row exists ===
      $checkTheme = $conn->prepare("SELECT * FROM user_theme_unlocks WHERE user_id = ?");
      $checkTheme->bind_param("i", $user['id']);
      $checkTheme->execute();
      $themeResult = $checkTheme->get_result();

      if ($themeResult->num_rows === 0) {
        $createTheme = $conn->prepare("
        INSERT INTO user_theme_unlocks (
            user_id,
            theme_black,
            theme_music,
            theme_nature,
            theme_fire,
            theme_water,
            theme_space
        ) VALUES (?, 1, 0, 0, 0, 0, 0)
    ");
        $createTheme->bind_param("i", $user['id']);
        $createTheme->execute();
      }



      // Redirect based on role
      if ($user['role'] === 'admin') {
        header("Location: admin/admin.php");
      } else {
        header("Location: user/user_page.php");
      }
      exit();
    }
  }

  // Login failed
  $_SESSION['login_error'] = 'Incorrect email or password';
  header("Location: index.php");
  exit();
}


//SEND OTP AND VERIFY OTP HANDLING IN index.php
require __DIR__ . '/env.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/phpmailer/src/Exception.php';
require __DIR__ . '/phpmailer/src/PHPMailer.php';
require __DIR__ . '/phpmailer/src/SMTP.php';

//EMAIL FUNCTION
function sendEmail($to, $subject, $message)
{
  $mail = new PHPMailer(true);

  try {
    // SMTP CONFIG
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'stthomasmooreschool@gmail.com';
    $mail->Password   = 'yjed fntf miwj dkuq';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // EMAIL
    $mail->setFrom('stthomasmooreschool@gmail.com', 'Math Quest');
    $mail->addAddress($to);

    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $message;

    return $mail->send();
  } catch (Exception $e) {
    error_log($mail->ErrorInfo);
    return false;
  }
}

if (isset($_POST['send_otp'])) {
  $_SESSION['active_form'] = 'register';

  $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

  if (!$email) {
    $_SESSION['register_error'] = "Invalid email.";
    $_SESSION['register_step'] = 1;
    header("Location: index.php");
    exit;
  }

  // Check if email already exists
  $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $stmt->store_result();

  if ($stmt->num_rows > 0) {
    $_SESSION['register_error'] = "Email already registered.";
    $_SESSION['register_step'] = 1;
    header("Location: index.php");
    exit;
  }

  $otp = random_int(100000, 999999);

  $_SESSION['otp'] = $otp;
  $_SESSION['otp_email'] = $email;
  $_SESSION['otp_verified'] = false;

  $subject = "Math Quest OTP Verification";
  $message = "<h3>Your OTP Code</h3><p><b>$otp</b></p>";

  sendEmail($email, $subject, $message);

  $_SESSION['register_step'] = 2;
  header("Location: index.php");
  exit;
}

if (isset($_POST['verify_otp'])) {
  $_SESSION['active_form'] = 'register';

  if ($_POST['otp'] == ($_SESSION['otp'] ?? null)) {
    $_SESSION['otp_verified'] = true;
    $_SESSION['register_step'] = 3;
  } else {
    $_SESSION['register_error'] = "Invalid OTP.";
  }

  header("Location: index.php");
  exit;
}

header("Location: index.php");
exit;
