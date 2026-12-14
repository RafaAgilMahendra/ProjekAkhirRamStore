<?php
declare(strict_types=1);

require_once __DIR__ . "/auth.php";
requireAdmin();
require_once __DIR__ . "/koneksi.php";

$csrfToken = getCsrfToken();
$currentAdminId = (int)($_SESSION["user_id"] ?? 0);

$testimonialCategories = [
    "sepatu",
    "tas",
    "pakaian",
    "topi",
    "jam",
    "sabuk",
    "kacamata",
    "celana",
    "aksesoris",
];

$productCategories = [
    "sepatu",
    "pakaian",
    "tas",
    "aksesoris",
    "topi",
    "sabuk",
    "celana",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = (string)($_POST["csrf_token"] ?? "");
    if (!verifyCsrfToken($submittedToken)) {
        http_response_code(403);
        exit("Token CSRF tidak valid. Muat ulang halaman lalu coba lagi.");
    }

    $action = (string)($_POST["action"] ?? "");

    if ($action === "update_testimonial") {
        $id             = (int)($_POST["id"] ?? 0);
        $name           = trim((string)($_POST["customer_name"] ?? ""));
        $category       = strtolower(trim((string)($_POST["category"] ?? "")));
        $rating         = filter_var($_POST["rating"] ?? "", FILTER_VALIDATE_INT);
        $message        = trim((string)($_POST["message"] ?? ""));
        $nameLength     = function_exists("mb_strlen") ? mb_strlen($name, "UTF-8") : strlen($name);
        $messageLength  = function_exists("mb_strlen") ? mb_strlen($message, "UTF-8") : strlen($message);

        if (
            $id <= 0 ||
            $name === "" ||
            $nameLength > 100 ||
            !in_array($category, $testimonialCategories, true) ||
            $rating === false ||
            $rating < 1 ||
            $rating > 5 ||
            $message === "" ||
            $messageLength > 2000
        ) {
            http_response_code(422);
            exit("Data testimoni tidak valid. Periksa nama, kategori, rating, dan pesan.");
        }

        $stmt = $conn->prepare(
            "UPDATE testimonials SET customer_name = ?, category = ?, rating = ?, message = ? WHERE id = ?"
        );
        $stmt->bind_param("ssisi", $name, $category, $rating, $message, $id);
        $stmt->execute();
        $stmt->close();

        header("Location: admin.php#testimonials");
        exit;
    }

    if ($action === "delete_testimonial") {
        $id = (int)($_POST["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(422);
            exit("ID testimoni tidak valid.");
        }

        $stmt = $conn->prepare("DELETE FROM testimonials WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        header("Location: admin.php#testimonials");
        exit;
    }

    if ($action === "update_user") {
        $id = (int)($_POST["id"] ?? 0);
        $username = trim((string)($_POST["username"] ?? ""));
        $email = trim((string)($_POST["email"] ?? ""));
        $role = strtolower(trim((string)($_POST["role"] ?? "")));
        $usernameLength = function_exists("mb_strlen")
            ? mb_strlen($username, "UTF-8")
            : strlen($username);

        if (
            $id <= 0 ||
            $username === "" ||
            $usernameLength > 60 ||
            strlen($email) > 120 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !in_array($role, ["admin", "customer"], true)
        ) {
            http_response_code(422);
            exit("Data akun tidak valid. Periksa username, email, dan role.");
        }

        if ($id === $currentAdminId && $role !== "admin") {
            http_response_code(403);
            exit("Role akun admin yang sedang login tidak dapat diubah.");
        }

        $userCheck = $conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
        $userCheck->bind_param("i", $id);
        $userCheck->execute();
        $existingUser = $userCheck->get_result()->fetch_assoc();
        $userCheck->close();

        if (!$existingUser) {
            http_response_code(404);
            exit("Akun tidak ditemukan.");
        }

        if (strtolower((string)$existingUser["role"]) === "admin" && $role !== "admin") {
            $adminCountResult = $conn->query(
                "SELECT COUNT(*) AS total FROM users WHERE LOWER(role) = 'admin'"
            );
            $adminCount = (int)$adminCountResult->fetch_assoc()["total"];
            $adminCountResult->free();

            if ($adminCount <= 1) {
                http_response_code(409);
                exit("Role admin terakhir tidak dapat diubah.");
            }
        }

        $duplicateCheck = $conn->prepare(
            "SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1"
        );
        $duplicateCheck->bind_param("ssi", $username, $email, $id);
        $duplicateCheck->execute();
        $duplicateUser = $duplicateCheck->get_result()->fetch_assoc();
        $duplicateCheck->close();

        if ($duplicateUser) {
            http_response_code(409);
            exit("Username atau email sudah digunakan akun lain.");
        }

        try {
            $stmt = $conn->prepare(
                "UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?"
            );
            $stmt->bind_param("sssi", $username, $email, $role, $id);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                http_response_code(409);
                exit("Username atau email sudah digunakan akun lain.");
            }
            throw $e;
        }

        if ($id === $currentAdminId) {
            $_SESSION["username"] = $username;
            $_SESSION["email"] = $email;
            $_SESSION["role"] = $role;
        }

        header("Location: admin.php#users");
        exit;
    }

    if ($action === "delete_user") {
        $id = (int)($_POST["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(422);
            exit("ID akun tidak valid.");
        }

        if ($id === $currentAdminId) {
            http_response_code(403);
            exit("Akun admin yang sedang login tidak dapat dihapus.");
        }

        $userCheck = $conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
        $userCheck->bind_param("i", $id);
        $userCheck->execute();
        $existingUser = $userCheck->get_result()->fetch_assoc();
        $userCheck->close();

        if (!$existingUser) {
            http_response_code(404);
            exit("Akun tidak ditemukan.");
        }

        if (strtolower((string)$existingUser["role"]) === "admin") {
            $adminCountResult = $conn->query(
                "SELECT COUNT(*) AS total FROM users WHERE LOWER(role) = 'admin'"
            );
            $adminCount = (int)$adminCountResult->fetch_assoc()["total"];
            $adminCountResult->free();

            if ($adminCount <= 1) {
                http_response_code(409);
                exit("Admin terakhir tidak dapat dihapus.");
            }
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        header("Location: admin.php#users");
        exit;
    }

    if ($action === "create") {
        $name     = trim((string)($_POST["name"] ?? ""));
        $category = strtolower(trim((string)($_POST["category"] ?? "")));
        $price    = filter_var($_POST["price"] ?? "", FILTER_VALIDATE_INT);
        $stock    = filter_var($_POST["stock"] ?? "", FILTER_VALIDATE_INT);
        $img      = trim((string)($_POST["img"] ?? ""));
        $desc     = trim((string)($_POST["description"] ?? ""));

        if (
            $name === "" ||
            strlen($name) > 80 ||
            !in_array($category, $productCategories, true) ||
            $price === false || $price < 0 ||
            $stock === false || $stock < 0
        ) {
            http_response_code(422);
            exit("Data produk tidak valid.");
        }

        $stmt = $conn->prepare(
            "INSERT INTO products (name, category, price, stock, img, description) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssiiss", $name, $category, $price, $stock, $img, $desc);
        $stmt->execute();
        $stmt->close();

        header("Location: admin.php?status=created");
        exit;
    }

    if ($action === "update") {
        $id       = (int)($_POST["id"] ?? 0);
        $name     = trim((string)($_POST["name"] ?? ""));
        $category = strtolower(trim((string)($_POST["category"] ?? "")));
        $price    = filter_var($_POST["price"] ?? "", FILTER_VALIDATE_INT);
        $stock    = filter_var($_POST["stock"] ?? "", FILTER_VALIDATE_INT);
        $img      = trim((string)($_POST["img"] ?? ""));
        $desc     = trim((string)($_POST["description"] ?? ""));

        if (
            $id <= 0 ||
            $name === "" ||
            strlen($name) > 80 ||
            !in_array($category, $productCategories, true) ||
            $price === false || $price < 0 ||
            $stock === false || $stock < 0
        ) {
            http_response_code(422);
            exit("Data pembaruan produk tidak valid.");
        }

        $stmt = $conn->prepare(
            "UPDATE products SET name = ?, category = ?, price = ?, stock = ?, img = ?, description = ? WHERE id = ?"
        );
        $stmt->bind_param("ssiissi", $name, $category, $price, $stock, $img, $desc, $id);
        $stmt->execute();
        $stmt->close();

        header("Location: admin.php?status=updated");
        exit;
    }

    if ($action === "delete") {
        $id = (int)($_POST["id"] ?? 0);
        if ($id <= 0) {
            http_response_code(422);
            exit("ID produk tidak valid.");
        }

        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        header("Location: admin.php?status=deleted");
        exit;
    }
}

$products = [];
$productsError = "";
try {
    $result = $conn->query("SELECT * FROM products ORDER BY id DESC");
    if ($result instanceof mysqli_result) {
        $products = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    }
} catch (Throwable $e) {
    error_log("Gagal mengambil data products di admin.php: " . $e->getMessage());
    $productsError = "Data produk gagal dimuat.";
}

$adminUsers = [];
$usersError = "";
try {
    $usersResult = $conn->query(
        "SELECT id, username, email, role, created_at
         FROM users
         ORDER BY id DESC"
    );
    if ($usersResult instanceof mysqli_result) {
        $adminUsers = $usersResult->fetch_all(MYSQLI_ASSOC);
        $usersResult->free();
    } else {
        $usersError = "Data users gagal dimuat dari database.";
    }
} catch (Throwable $e) {
    error_log("Gagal mengambil data users di admin.php: " . $e->getMessage());
    $usersError = "Data users gagal dimuat.";
}

$adminTestimonials = [];
$testimonialsError = "";
try {
    $testimonialResult = $conn->query(
        "SELECT id, customer_name, category, rating, message, created_at
         FROM testimonials
         ORDER BY created_at DESC, id DESC"
    );
    if ($testimonialResult instanceof mysqli_result) {
        $adminTestimonials = $testimonialResult->fetch_all(MYSQLI_ASSOC);
        $testimonialResult->free();
    }
} catch (Throwable $e) {
    error_log("Gagal mengambil data testimonials di admin.php: " . $e->getMessage());
    $testimonialsError = "Data testimoni gagal dimuat. Periksa koneksi database dan tabel testimonials.";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard - RamStore</title>
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/admin.css" />
</head>
<body>
  <div class="admin-layout">
    <!-- Overlay Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand">
        <a href="home.php" class="brand-logo">
          <span class="brand-badge"><i class='bx bxs-store-alt'></i></span>
          <div>
            <strong>RamStore</strong>
            <small>Admin Panel</small>
          </div>
        </a>
        <button class="sidebar-close" id="sidebarClose" aria-label="Tutup menu">
          <i class='bx bx-x'></i>
        </button>
      </div>

      <nav class="sidebar-nav" aria-label="Navigasi Admin">
        <span class="nav-label">Menu Utama</span>
        <button class="nav-item active" data-view="dashboard" type="button">
          <i class='bx bxs-dashboard'></i>
          <span>Dashboard</span>
        </button>
        <button class="nav-item" data-view="products" type="button">
          <i class='bx bxs-package'></i>
          <span>Kelola Produk</span>
          <span class="nav-count" id="sidebarProductCount">0</span>
        </button>

        <span class="nav-label">Pengguna & Testimoni</span>
        <button class="nav-item" data-view="users" type="button">
          <i class='bx bxs-user'></i>
          <span>Users</span>
        </button>
        <button class="nav-item" data-view="testimonials" type="button">
          <i class='bx bxs-message-rounded-dots'></i>
          <span>Testimoni</span>
        </button>

        <span class="nav-label">Toko Publik</span>
        <a class="nav-item" href="produk.php">
          <i class='bx bx-table'></i>
          <span>Lihat Katalog Produk</span>
        </a>
        <a class="nav-item" href="home.php">
          <i class='bx bx-home-alt'></i>
          <span>Beranda Toko</span>
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="admin-profile">
          <div class="avatar"><i class='bx bxs-user-badge'></i></div>
          <div class="profile-info">
            <strong><?= htmlspecialchars((string)($_SESSION["username"] ?? "Admin"), ENT_QUOTES, "UTF-8") ?></strong>
            <span>Pengelola Katalog</span>
          </div>
        </div>
        <a href="login.php?logout=1" class="btn-logout" title="Keluar ke halaman Login">
          <i class='bx bx-log-out'></i>
          <span>Keluar</span>
        </a>
      </div>
    </aside>

    <!-- Main Content -->
    <div class="main-wrapper">
      <header class="topbar">
        <div class="topbar-left">
          <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">
            <i class='bx bx-menu'></i>
          </button>
          <div>
            <h1 class="topbar-title" id="topbarTitle">Dashboard Overview</h1>
            <p class="topbar-subtitle" id="topbarSubtitle">Ringkasan inventaris dan performa katalog RamStore</p>
          </div>
        </div>
        <div class="topbar-actions">
          <button class="btn btn-outline" id="btnGoToManage" type="button">
            <i class='bx bx-list-ul'></i>
            <span>Kelola Produk</span>
          </button>
          <button class="btn btn-primary" id="btnQuickAdd" type="button">
            <i class='bx bx-plus'></i>
            <span>Tambah Produk</span>
          </button>
        </div>
      </header>

      <main class="content">
        <!-- VIEW 1: DASHBOARD OVERVIEW -->
        <section id="view-dashboard" class="view-section active">
          <div class="stats-grid">
            <article class="stat-card">
              <div class="stat-icon icon-red"><i class='bx bxs-box'></i></div>
              <div class="stat-body">
                <span class="stat-label">Total Produk</span>
                <strong class="stat-value" id="statTotalProducts">0</strong>
                <span class="stat-meta">Item aktif di katalog</span>
              </div>
            </article>

            <article class="stat-card">
              <div class="stat-icon icon-dark"><i class='bx bxs-category'></i></div>
              <div class="stat-body">
                <span class="stat-label">Total Kategori</span>
                <strong class="stat-value" id="statTotalCategories">0</strong>
                <span class="stat-meta">Kategori tersedia</span>
              </div>
            </article>

            <article class="stat-card">
              <div class="stat-icon icon-green"><i class='bx bx-wallet'></i></div>
              <div class="stat-body">
                <span class="stat-label">Nilai Inventaris</span>
                <strong class="stat-value" id="statInventoryValue">Rp0</strong>
                <span class="stat-meta" id="statTotalStock">Total 0 unit stok</span>
              </div>
            </article>

            <article class="stat-card">
              <div class="stat-icon icon-amber"><i class='bx bx-error-circle'></i></div>
              <div class="stat-body">
                <span class="stat-label">Stok Menipis / Habis</span>
                <strong class="stat-value" id="statLowStock">0</strong>
                <span class="stat-meta">Stok &le; 5 unit</span>
              </div>
            </article>
          </div>

          <div class="dashboard-grid">
            <!-- Distribusi Kategori -->
            <section class="panel">
              <div class="panel-header">
                <div>
                  <h2>Distribusi Kategori</h2>
                  <p>Jumlah produk per kategori</p>
                </div>
                <button class="btn-link" id="dashViewProductsBtn" type="button">
                  Kelola Semua <i class='bx bx-right-arrow-alt'></i>
                </button>
              </div>
              <div class="category-bars" id="categoryBars"></div>
            </section>

            <!-- Produk Stok Menipis & Terbaru -->
            <section class="panel">
              <div class="panel-header">
                <div>
                  <h2>Perlu Perhatian Stok</h2>
                  <p>Produk dengan stok terendah</p>
                </div>
                <span class="badge badge-warning" id="lowStockBadge">0 item</span>
              </div>
              <div class="mini-list" id="lowStockList"></div>
            </section>
          </div>

          <!-- Ringkasan Produk Terbaru -->
          <section class="panel">
            <div class="panel-header">
              <div>
                <h2>Produk Terbaru di Katalog</h2>
                <p>5 produk terakhir yang tersimpan</p>
              </div>
              <button class="btn btn-sm btn-primary" id="dashAddProductBtn" type="button">
                <i class='bx bx-plus'></i> Tambah Baru
              </button>
            </div>
            <div class="table-responsive">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody id="recentProductsBody"></tbody>
              </table>
            </div>
          </section>
        </section>

        <!-- VIEW 2: KELOLA PRODUK (CRUD) -->
        <section id="view-products" class="view-section">
          <section class="panel">
            <div class="crud-toolbar">
              <div class="search-box">
                <i class='bx bx-search'></i>
                <input
                  type="text"
                  id="searchInput"
                  placeholder="Cari nama produk, deskripsi, atau ID..."
                  autocomplete="off"
                />
                <button class="clear-search" id="clearSearchBtn" type="button" title="Hapus pencarian" style="display: none;">
                  <i class='bx bx-x'></i>
                </button>
              </div>

              <div class="toolbar-controls">
                <select id="categoryFilter" class="form-select" aria-label="Filter kategori">
                  <option value="all">Semua Kategori</option>
                </select>

                <select id="sortSelect" class="form-select" aria-label="Urutkan produk">
                  <option value="newest">Terbaru (ID Desc)</option>
                  <option value="name-asc">Nama A - Z</option>
                  <option value="price-asc">Harga Terendah</option>
                  <option value="price-desc">Harga Tertinggi</option>
                  <option value="stock-asc">Stok Terendah</option>
                </select>

                <button class="btn btn-outline" id="btnResetProducts" type="button" title="Sinkronkan ulang data dari database">
                  <i class='bx bx-reset'></i>
                  <span>Sinkronkan DB</span>
                </button>

                <button class="btn btn-primary" id="btnAddProduct" type="button">
                  <i class='bx bx-plus'></i>
                  <span>Tambah Produk</span>
                </button>
              </div>
            </div>

            <div class="filter-pills" id="filterPills"></div>

            <div class="table-meta">
              <span id="tableResultCount">Menampilkan 0 produk</span>
            </div>

            <div class="table-responsive">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody id="crudTableBody"></tbody>
              </table>
            </div>

            <div class="empty-state" id="emptyState" style="display: none;">
              <i class='bx bx-package'></i>
              <h3>Produk tidak ditemukan</h3>
              <p>Coba ubah kata kunci pencarian atau tambah produk baru.</p>
              <button class="btn btn-primary" id="emptyAddBtn" type="button">
                <i class='bx bx-plus'></i> Tambah Produk
              </button>
            </div>
          </section>
        </section>

        <!-- VIEW 3: USERS -->
        <section id="view-users" class="view-section">
          <section class="panel">
            <div class="panel-header">
              <div>
                <h2>Data Users</h2>
                <p><?= count($adminUsers) ?> akun terdaftar</p>
              </div>
            </div>
            <?php if ($usersError !== ""): ?>
              <div class="empty-state">
                <i class='bx bx-error-circle'></i>
                <h3>Users tidak dapat dimuat</h3>
                <p><?= htmlspecialchars($usersError, ENT_QUOTES, "UTF-8") ?></p>
              </div>
            <?php elseif (empty($adminUsers)): ?>
              <div class="empty-state">
                <i class='bx bx-user-x'></i>
                <h3>Belum ada data users</h3>
                <p>Akun pengguna yang tersimpan di database akan ditampilkan di sini.</p>
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Username</th>
                      <th>Email</th>
                      <th>Role</th>
                      <th>Tanggal Terdaftar</th>
                      <th class="text-right">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($adminUsers as $adminUser): ?>
                      <?php
                        $userId = (int)$adminUser["id"];
                        $username = (string)$adminUser["username"];
                        $userEmail = (string)$adminUser["email"];
                        $userRole = strtolower((string)$adminUser["role"]);
                      ?>
                      <tr>
                        <td><?= $userId ?></td>
                        <td><?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?></td>
                        <td><?= htmlspecialchars($userEmail, ENT_QUOTES, "UTF-8") ?></td>
                        <td><?= htmlspecialchars(ucfirst($userRole), ENT_QUOTES, "UTF-8") ?></td>
                        <td><?= htmlspecialchars((string)$adminUser["created_at"], ENT_QUOTES, "UTF-8") ?></td>
                        <td class="text-right">
                          <div class="action-group">
                            <button
                              class="icon-btn edit"
                              type="button"
                              title="Edit akun"
                              aria-label="Edit akun #<?= $userId ?>"
                              data-action="edit-user"
                              data-id="<?= $userId ?>"
                              data-username="<?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>"
                              data-email="<?= htmlspecialchars($userEmail, ENT_QUOTES, "UTF-8") ?>"
                              data-role="<?= htmlspecialchars($userRole, ENT_QUOTES, "UTF-8") ?>"
                            >
                              <i class='bx bx-edit-alt'></i>
                            </button>
                            <button
                              class="icon-btn delete"
                              type="button"
                              title="Hapus akun"
                              aria-label="Hapus akun #<?= $userId ?>"
                              data-action="delete-user"
                              data-id="<?= $userId ?>"
                              data-username="<?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?>"
                              <?= $userId === $currentAdminId ? "disabled" : "" ?>
                            >
                              <i class='bx bx-trash'></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>
        </section>

        <!-- VIEW 4: TESTIMONI -->
        <section id="view-testimonials" class="view-section">
          <section class="panel">
            <div class="panel-header">
              <div>
                <h2>Testimoni Pelanggan</h2>
                <p><?= count($adminTestimonials) ?> testimoni tersimpan</p>
              </div>
              <a class="btn btn-outline" href="testimoni.php" target="_blank" rel="noopener">
                <i class='bx bx-link-external'></i> Lihat Halaman Publik
              </a>
            </div>

            <?php if ($testimonialsError !== ""): ?>
              <div class="empty-state">
                <i class='bx bx-error-circle'></i>
                <h3>Testimoni tidak dapat dimuat</h3>
                <p><?= htmlspecialchars($testimonialsError, ENT_QUOTES, "UTF-8") ?></p>
              </div>
            <?php elseif (empty($adminTestimonials)): ?>
              <div class="empty-state">
                <i class='bx bx-message-rounded-dots'></i>
                <h3>Belum ada testimoni</h3>
                <p>Testimoni yang dikirim pelanggan akan ditampilkan di sini.</p>
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="data-table">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Nama</th>
                      <th>Kategori</th>
                      <th>Rating</th>
                      <th>Pesan</th>
                      <th>Tanggal</th>
                      <th class="text-right">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($adminTestimonials as $testimonial): ?>
                      <?php
                        $testimonialId = (int)$testimonial["id"];
                        $testimonialName = (string)$testimonial["customer_name"];
                        $testimonialCategory = (string)$testimonial["category"];
                        $testimonialRating = (int)$testimonial["rating"];
                        $testimonialMessage = (string)$testimonial["message"];
                      ?>
                      <tr>
                        <td><?= $testimonialId ?></td>
                        <td><?= htmlspecialchars($testimonialName, ENT_QUOTES, "UTF-8") ?></td>
                        <td><?= htmlspecialchars(ucfirst($testimonialCategory), ENT_QUOTES, "UTF-8") ?></td>
                        <td><?= $testimonialRating ?>/5</td>
                        <td><?= nl2br(htmlspecialchars($testimonialMessage, ENT_QUOTES, "UTF-8")) ?></td>
                        <td><?= htmlspecialchars((string)$testimonial["created_at"], ENT_QUOTES, "UTF-8") ?></td>
                        <td class="text-right">
                          <div class="action-group">
                            <button
                              class="icon-btn edit"
                              type="button"
                              title="Edit testimoni"
                              aria-label="Edit testimoni #<?= $testimonialId ?>"
                              data-action="edit-testimonial"
                              data-id="<?= $testimonialId ?>"
                              data-name="<?= htmlspecialchars($testimonialName, ENT_QUOTES, "UTF-8") ?>"
                              data-category="<?= htmlspecialchars($testimonialCategory, ENT_QUOTES, "UTF-8") ?>"
                              data-rating="<?= $testimonialRating ?>"
                              data-message="<?= htmlspecialchars($testimonialMessage, ENT_QUOTES, "UTF-8") ?>"
                            >
                              <i class='bx bx-edit-alt'></i>
                            </button>
                            <button
                              class="icon-btn delete"
                              type="button"
                              title="Hapus testimoni"
                              aria-label="Hapus testimoni #<?= $testimonialId ?>"
                              data-action="delete-testimonial"
                              data-id="<?= $testimonialId ?>"
                              data-name="<?= htmlspecialchars($testimonialName, ENT_QUOTES, "UTF-8") ?>"
                            >
                              <i class='bx bx-trash'></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </section>
        </section>
      </main>
    </div>
  </div>

  <!-- MODAL: EDIT USER -->
  <div class="modal" id="userEditModal" aria-hidden="true">
    <div class="modal-dialog modal-sm">
      <div class="modal-header">
        <h2 id="userEditTitle">Edit Akun</h2>
        <button class="modal-close" type="button" data-close-modal="userEditModal" aria-label="Tutup">
          <i class='bx bx-x'></i>
        </button>
      </div>
      <form action="admin.php" method="POST" id="userEditForm">
        <input type="hidden" name="action" value="update_user" />
        <input type="hidden" name="id" id="userEditId" />
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>" />
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group full">
              <label for="userEditUsername">Username <span class="required">*</span></label>
              <input type="text" class="form-control" id="userEditUsername" name="username" maxlength="60" required />
            </div>
            <div class="form-group full">
              <label for="userEditEmail">Email <span class="required">*</span></label>
              <input type="email" class="form-control" id="userEditEmail" name="email" maxlength="120" required />
            </div>
            <div class="form-group full">
              <label for="userEditRole">Role <span class="required">*</span></label>
              <select class="form-control" id="userEditRole" name="role" required>
                <option value="customer">Customer</option>
                <option value="admin">Admin</option>
              </select>
            </div>
          </div>
          <small class="form-hint">Password akun tidak diubah melalui formulir ini.</small>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="userEditModal">Batal</button>
          <button type="submit" class="btn btn-primary">
            <i class='bx bx-save'></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: KONFIRMASI HAPUS USER -->
  <div class="modal" id="userDeleteModal" aria-hidden="true">
    <div class="modal-dialog modal-xs">
      <div class="modal-header">
        <h2>Hapus Akun</h2>
        <button class="modal-close" type="button" data-close-modal="userDeleteModal" aria-label="Tutup">
          <i class='bx bx-x'></i>
        </button>
      </div>
      <form action="admin.php" method="POST">
        <input type="hidden" name="action" value="delete_user" />
        <input type="hidden" name="id" id="userDeleteId" />
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>" />
        <div class="modal-body">
          <div class="confirm-box">
            <div class="confirm-icon danger"><i class='bx bx-trash'></i></div>
            <p id="userDeleteText">Apakah Anda yakin ingin menghapus akun ini?</p>
            <small>Akun dan akses masuk pengguna ini akan dihapus dari database.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="userDeleteModal">Batal</button>
          <button type="submit" class="btn btn-danger">
            <i class='bx bx-trash'></i> Ya, Hapus
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: EDIT TESTIMONI -->
  <div class="modal" id="testimonialEditModal" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 id="testimonialEditTitle">Edit Testimoni</h2>
        <button class="modal-close" type="button" data-close-modal="testimonialEditModal" aria-label="Tutup">
          <i class='bx bx-x'></i>
        </button>
      </div>
      <form action="admin.php" method="POST" id="testimonialEditForm">
        <input type="hidden" name="action" value="update_testimonial" />
        <input type="hidden" name="id" id="testimonialEditId" />
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>" />
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group full">
              <label for="testimonialEditName">Nama <span class="required">*</span></label>
              <input type="text" class="form-control" id="testimonialEditName" name="customer_name" maxlength="100" required />
            </div>
            <div class="form-group">
              <label for="testimonialEditCategory">Kategori <span class="required">*</span></label>
              <select class="form-control" id="testimonialEditCategory" name="category" required>
                <?php foreach ($testimonialCategories as $category): ?>
                  <option value="<?= htmlspecialchars($category, ENT_QUOTES, "UTF-8") ?>">
                    <?= htmlspecialchars(ucfirst($category), ENT_QUOTES, "UTF-8") ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="testimonialEditRating">Rating <span class="required">*</span></label>
              <select class="form-control" id="testimonialEditRating" name="rating" required>
                <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                  <option value="<?= $rating ?>"><?= $rating ?> bintang</option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="form-group full">
              <label for="testimonialEditMessage">Pesan <span class="required">*</span></label>
              <textarea class="form-control" id="testimonialEditMessage" name="message" rows="4" maxlength="2000" required></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="testimonialEditModal">Batal</button>
          <button type="submit" class="btn btn-primary">
            <i class='bx bx-save'></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: KONFIRMASI HAPUS TESTIMONI -->
  <div class="modal" id="testimonialDeleteModal" aria-hidden="true">
    <div class="modal-dialog modal-xs">
      <div class="modal-header">
        <h2>Hapus Testimoni</h2>
        <button class="modal-close" type="button" data-close-modal="testimonialDeleteModal" aria-label="Tutup">
          <i class='bx bx-x'></i>
        </button>
      </div>
      <form action="admin.php" method="POST">
        <input type="hidden" name="action" value="delete_testimonial" />
        <input type="hidden" name="id" id="testimonialDeleteId" />
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>" />
        <div class="modal-body">
          <div class="confirm-box">
            <div class="confirm-icon danger"><i class='bx bx-trash'></i></div>
            <p id="testimonialDeleteText">Apakah Anda yakin ingin menghapus testimoni ini?</p>
            <small>Tindakan ini akan menghapus testimoni dari database dan tidak dapat dibatalkan.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="testimonialDeleteModal">Batal</button>
          <button type="submit" class="btn btn-danger">
            <i class='bx bx-trash'></i> Ya, Hapus
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: CREATE / UPDATE PRODUK -->
  <div class="modal" id="productModal" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-header">
        <h2 id="productModalTitle">Tambah Produk Baru</h2>
        <button class="modal-close" type="button" data-close-modal="productModal" aria-label="Tutup">
          <i class='bx bx-x'></i>
        </button>
      </div>
      <form id="productForm" action="produk.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" id="prodId" name="id" />
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group full">
              <label for="prodName">Nama Produk <span class="required">*</span></label>
              <input type="text" id="prodName" name="name" class="form-control" placeholder="Contoh: Nike AirMax 90" required maxlength="80" />
            </div>

            <div class="form-group">
              <label for="prodCategory">Kategori <span class="required">*</span></label>
              <select id="prodCategory" name="category" class="form-control" required>
                <option value="sepatu">Sepatu</option>
                <option value="pakaian">Pakaian</option>
                <option value="tas">Tas</option>
                <option value="aksesoris">Aksesoris</option>
                <option value="topi">Topi</option>
                <option value="sabuk">Sabuk</option>
                <option value="celana">Celana</option>
              </select>
            </div>

            <div class="form-group">
              <label for="prodPrice">Harga (Rp) <span class="required">*</span></label>
              <input type="number" id="prodPrice" name="price" class="form-control" placeholder="500000" min="0" step="1000" required />
            </div>

            <div class="form-group">
              <label for="prodStock">Stok <span class="required">*</span></label>
              <input type="number" id="prodStock" name="stock" class="form-control" placeholder="10" min="0" step="1" required />
            </div>

            <div class="form-group">
              <label for="prodImgPreset">Pilih Gambar Aset</label>
              <select id="prodImgPreset" class="form-control">
                <option value="">-- Pilih dari folder img/ --</option>
              </select>
            </div>

            <div class="form-group full">
              <label for="prodImg">Path / URL Gambar <span class="required">*</span></label>
              <div class="image-input-row">
                <input type="text" id="prodImg" name="img" class="form-control" placeholder="Otomatis terisi saat upload atau isi img/... / https://..." />
                <label class="btn btn-outline upload-btn" for="prodImgFile">
                  <i class='bx bx-upload'></i> Upload
                </label>
                <input type="file" id="prodImgFile" name="img_file" accept="image/*" hidden />
              </div>
              <small class="form-hint">Upload gambar mandiri dari perangkat, pilih aset yang ada, atau masukkan path/URL gambar.</small>
            </div>

            <div class="form-group full">
              <div class="image-preview-box">
                <img id="prodImgPreview" src="img/gambar1.jpeg" alt="Preview produk" />
                <div class="preview-meta">
                  <strong id="previewNameText">Preview Gambar Produk</strong>
                  <span id="previewPathText">img/gambar1.jpeg</span>
                </div>
              </div>
            </div>

            <div class="form-group full">
              <label for="prodDesc">Deskripsi Produk</label>
              <textarea id="prodDesc" name="description" class="form-control" rows="3" placeholder="Tuliskan detail bahan, ukuran, atau keunggulan produk..."></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="productModal">Batal</button>
          <button type="submit" class="btn btn-primary" id="saveProductBtn">
            <i class='bx bx-save'></i> Simpan Produk
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL: DETAIL PRODUK -->
  <div class="modal" id="detailModal" aria-hidden="true">
    <div class="modal-dialog modal-sm">
      <div class="modal-header">
        <h2>Detail Produk</h2>
        <button class="modal-close" type="button" data-close-modal="detailModal" aria-label="Tutup">
          <i class='bx bx-x'></i>
        </button>
      </div>
      <div class="modal-body" id="detailModalBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal="detailModal">Tutup</button>
        <button type="button" class="btn btn-primary" id="detailEditBtn">
          <i class='bx bx-edit'></i> Edit Produk
        </button>
      </div>
    </div>
  </div>

  <!-- MODAL: KONFIRMASI HAPUS -->
  <div class="modal" id="deleteModal" aria-hidden="true">
    <div class="modal-dialog modal-xs">
      <div class="modal-header">
        <h2>Hapus Produk</h2>
        <button class="modal-close" type="button" data-close-modal="deleteModal" aria-label="Tutup">
          <i class='bx bx-x'></i>
        </button>
      </div>
      <div class="modal-body">
        <div class="confirm-box">
          <div class="confirm-icon danger"><i class='bx bx-trash'></i></div>
          <p id="deleteConfirmText">Apakah Anda yakin ingin menghapus produk ini?</p>
          <small>Tindakan ini akan menghapus produk dari database dan tidak dapat dibatalkan.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal="deleteModal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
          <i class='bx bx-trash'></i> Ya, Hapus
        </button>
      </div>
    </div>
  </div>

  <!-- MODAL: KONFIRMASI RESET / SINKRONISASI -->
  <div class="modal" id="resetModal" aria-hidden="true">
    <div class="modal-dialog modal-xs">
      <div class="modal-header">
        <h2>Sinkronkan Katalog</h2>
        <button class="modal-close" type="button" data-close-modal="resetModal" aria-label="Tutup">
          <i class='bx bx-x'></i>
        </button>
      </div>
      <div class="modal-body">
        <div class="confirm-box">
          <div class="confirm-icon warning"><i class='bx bx-reset'></i></div>
          <p>Muat ulang data katalog langsung dari database?</p>
          <small>Tampilan Dashboard dan tabel Kelola Produk akan diselaraskan dengan data terbaru di MySQL.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close-modal="resetModal">Batal</button>
        <button type="button" class="btn btn-primary" id="confirmResetBtn">
          <i class='bx bx-check'></i> Ya, Sinkronkan
        </button>
      </div>
    </div>
  </div>

  <!-- TOAST CONTAINER -->
  <div class="toast-container" id="toastContainer"></div>

  <script src="js/admin.js?v=<?= filemtime(__DIR__ . "/js/admin.js") ?>"></script>
</body>
</html>