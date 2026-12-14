<?php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
startAppSession();

if (($_GET["logout"] ?? "") === "1") {
  $_SESSION = [];
  if (ini_get("session.use_cookies")) {
    $cookie = session_get_cookie_params();
    setcookie(session_name(), "", [
      "expires" => time() - 42000,
      "path" => $cookie["path"] ?: "/",
      "domain" => $cookie["domain"] ?? "",
      "secure" => (bool) $cookie["secure"],
      "httponly" => (bool) $cookie["httponly"],
      "samesite" => $cookie["samesite"] ?: "Lax",
    ]);
  }
  session_destroy();
  header("Location: login.php?logout=success");
  exit;
}

if (isAdminLoggedIn()) {
  header("Location: admin.php");
  exit;
}

$loginMessage = "";
$loginMessageType = "err";
$registerMessage = "";
$registerMessageType = "err";
$activeTab = "login";
$dbError = "";
$csrfToken = getCsrfToken();

try {
  require_once __DIR__ . "/koneksi.php";
  if (!isset($conn) || !($conn instanceof mysqli)) {
    throw new RuntimeException("Objek koneksi mysqli tidak tersedia.");
  }
} catch (Throwable $e) {
  error_log("Koneksi database login gagal: " . $e->getMessage());
  $dbError = "Database tidak dapat diakses. Periksa konfigurasi koneksi.php.";
}

if (($_GET["logout"] ?? "") === "success") {
  $loginMessage = "Anda berhasil keluar.";
  $loginMessageType = "ok";
} elseif (($_GET["required"] ?? "") === "admin") {
  $loginMessage = "Dashboard hanya dapat diakses oleh akun admin.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $action = (string) ($_POST["action"] ?? "login");
  $activeTab = $action === "register" ? "register" : "login";
  $submittedToken = (string) ($_POST["csrf_token"] ?? "");

  if (!verifyCsrfToken($submittedToken)) {
    $message = "Permintaan tidak valid. Muat ulang halaman lalu coba lagi.";
    if ($activeTab === "register") {
      $registerMessage = $message;
    } else {
      $loginMessage = $message;
    }
  } elseif ($dbError !== "") {
    $loginMessage = $dbError;
    $registerMessage = $dbError;
  } elseif ($action === "register") {
    $username = trim((string) ($_POST["username"] ?? ""));
    $email = trim((string) ($_POST["email"] ?? ""));
    $password = (string) ($_POST["password"] ?? "");
    $role = trim((string) ($_POST["role"] ?? "customer"));
    $agree = isset($_POST["agree"]);

    // Validasi role agar hanya menerima customer atau admin
    if (!in_array($role, ["customer", "admin"], true)) {
      $role = "customer";
    }

    if (!$agree) {
      $registerMessage = "Centang persetujuan terlebih dahulu.";
    } elseif (
      $username === "" ||
      strlen($username) > 60 ||
      strlen($email) > 120 ||
      !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
      $registerMessage = "Username atau email tidak valid.";
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
      $registerMessage = "Password harus berisi 8 sampai 72 karakter.";
    } else {
      try {
        $checkStmt = $conn->prepare(
          "SELECT id, username, email FROM users WHERE username = ? OR email = ? LIMIT 1"
        );
        $checkStmt->bind_param("ss", $username, $email);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($existing) {
          if (strcasecmp((string) $existing["email"], $email) === 0) {
            $registerMessage = "Email sudah terdaftar.";
          } else {
            $registerMessage = "Username sudah digunakan.";
          }
        } else {
          $passwordHash = password_hash($password, PASSWORD_DEFAULT);

          $stmt = $conn->prepare(
            "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)"
          );
          $stmt->bind_param("ssss", $username, $email, $passwordHash, $role);
          $stmt->execute();
          $stmt->close();

          $activeTab = "login";
          $loginMessage = "Registrasi berhasil. Silakan login menggunakan akun yang telah dibuat.";
          $loginMessageType = "ok";
        }
      } catch (mysqli_sql_exception $e) {
        error_log("Registrasi user gagal: " . $e->getMessage());
        $registerMessage = $e->getCode() === 1062
          ? "Username atau email sudah terdaftar."
          : "Registrasi gagal. Periksa tabel users pada database.";
      }
    }
  } elseif ($action === "login") {
    $email = trim((string) ($_POST["email"] ?? ""));
    $password = (string) ($_POST["password"] ?? "");

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
      $loginMessage = "Masukkan email dan password yang valid.";
    } else {
      try {
        $stmt = $conn->prepare(
          "SELECT id, username, email, password_hash, role FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, (string) $user["password_hash"])) {
          $loginMessage = "Email atau password salah.";
        } else {
          session_regenerate_id(true);
          $_SESSION["user_id"] = (int) $user["id"];
          $_SESSION["username"] = (string) $user["username"];
          $_SESSION["email"] = (string) $user["email"];
          
          $userRole = strtolower(trim((string) $user["role"]));
          $_SESSION["role"] = $userRole;
          $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

          // Pengarahan halaman (Redirect) berdasarkan role dari database
          if ($userRole === "admin") {
            header("Location: admin.php");
            exit;
          } else {
            header("Location: home.php");
            exit;
          }
        }
      } catch (mysqli_sql_exception $e) {
        error_log("Login gagal: " . $e->getMessage());
        $loginMessage = "Login gagal. Periksa koneksi database dan struktur tabel users.";
      }
    }
  } else {
    $loginMessage = "Aksi tidak dikenali.";
  }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login - RamStore</title>
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/login.css?v=<?= filemtime(__DIR__ . "/css/login.css") ?>" />
</head>

<body>
  <main class="container">
    <section class="form-panel panel" aria-label="Form">
      <div class="tabs" role="tablist" aria-label="Login dan Registrasi">
        <div class="tab <?= $activeTab === "login" ? "active" : "" ?>" id="tabLogin" role="tab"
          aria-selected="<?= $activeTab === "login" ? "true" : "false" ?>">Login</div>
        <div class="tab <?= $activeTab === "register" ? "active" : "" ?>" id="tabRegister" role="tab"
          aria-selected="<?= $activeTab === "register" ? "true" : "false" ?>">Registrasi</div>
      </div>

      <!-- LOGIN -->
      <div id="viewLogin" style="<?= $activeTab === "login" ? "" : "display:none;" ?>">
        <h2 class="form-title">Masuk</h2>
        <p class="form-subtitle">Masuk ke akun Anda (Admin atau Customer).</p>

        <div class="message <?= $loginMessage !== "" ? "show " . $loginMessageType : "" ?>" id="loginMsg" role="status">
          <?= htmlspecialchars($loginMessage, ENT_QUOTES, "UTF-8") ?></div>

        <form id="loginForm" action="login.php" method="POST" autocomplete="on">
          <input type="hidden" name="action" value="login" />
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>" />
          <label class="field">
            <span class="sr-only">Email</span>
            <div class="input-wrap">
              <i class='bx bx-envelope' aria-hidden="true"></i>
              <input type="email" name="email" placeholder="Email" required />
            </div>
          </label>

          <label class="field">
            <span class="sr-only">Password</span>
            <div class="input-wrap">
              <i class='bx bx-lock-alt' aria-hidden="true"></i>
              <input type="password" name="password" placeholder="Password" required />
              <button type="button" class="toggle-password" aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">
                <i class='bx bx-hide' aria-hidden="true"></i>
              </button>
            </div>
          </label>

          <div class="row">
            <label class="remember"><input type="checkbox" name="remember" /> Remember me</label>
            <a href="#" onclick="return false">Forgot Password?</a>
          </div>
          <button class="btn" type="submit">Login</button>

          <div class="switch-text">
            Belum punya akun? <a href="#" id="goRegister">Buat akun</a>
          </div>
        </form>
      </div>

      <!-- REGISTER -->
      <div id="viewRegister" style="<?= $activeTab === "register" ? "" : "display:none;" ?>">
        <h2 class="form-title">Buat Akun</h2>
        <p class="form-subtitle">Pilih role dan lengkapi data untuk mendaftar.</p>

        <div class="message <?= $registerMessage !== "" ? "show " . $registerMessageType : "" ?>" id="registerMsg"
          role="status"><?= htmlspecialchars($registerMessage, ENT_QUOTES, "UTF-8") ?></div>

        <form id="registerForm" action="login.php" method="POST" autocomplete="on">
          <input type="hidden" name="action" value="register" />
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>" />
          
          <label class="field">
            <span class="sr-only">Username</span>
            <div class="input-wrap">
              <i class='bx bx-user' aria-hidden="true"></i>
              <input type="text" name="username" placeholder="Username" maxlength="60" required />
            </div>
          </label>

          <label class="field">
            <span class="sr-only">Email</span>
            <div class="input-wrap">
              <i class='bx bx-envelope' aria-hidden="true"></i>
              <input type="email" name="email" placeholder="Email" maxlength="120" required />
            </div>
          </label>

          <!-- PILIHAN ROLE (CUSTOMER / ADMIN) -->
          <label class="field">
            <span class="sr-only">Role Akun</span>
            <div class="input-wrap">
              <i class='bx bx-shield' aria-hidden="true"></i>
              <select name="role" id="role" style="width: 100%; background: transparent; border: 0; outline: 0; color: #fff; font-size: 14px;" required>
                <option value="" disabled selected style="background: #121214; color: #fff;">Pilih Role</option>
                <option value="customer" style="background: #121214; color: #fff;">Customer</option>
                <option value="admin" style="background: #121214; color: #fff;">Admin</option>
              </select>
            </div>
          </label>

          <label class="field">
            <span class="sr-only">Password</span>
            <div class="input-wrap">
              <i class='bx bx-lock-alt' aria-hidden="true"></i>
              <input type="password" name="password" placeholder="Password (minimal 8 karakter)" minlength="8"
                maxlength="72" required />
              <button type="button" class="toggle-password" aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">
                <i class='bx bx-hide' aria-hidden="true"></i>
              </button>
            </div>
          </label>

          <div class="row">
            <label class="remember"><input type="checkbox" name="agree" required /> I agree</label>
            <span style="color:rgba(255,255,255,.55); font-size:13px;">&nbsp;</span>
          </div>

          <button class="btn" type="submit">Registration</button>

          <div class="switch-text">
            Sudah punya akun? <a href="#" id="goLogin">Login</a>
          </div>
        </form>
      </div>
    </section>
  </main>

  <script src="js/login.js?v=<?= filemtime(__DIR__ . "/js/login.js") ?>"></script>
</body>

</html>