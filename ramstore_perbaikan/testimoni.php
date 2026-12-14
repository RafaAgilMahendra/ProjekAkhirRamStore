<?php
require_once "koneksi.php";

$errorMsg = "";
$successMsg = (($_GET["status"] ?? "") === "sukses")
    ? "Testimoni berhasil dikirim dan tersimpan ke database."
    : "";

$allowedCategories = [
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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customerName = trim((string)($_POST["name"] ?? ""));
    $category     = strtolower(trim((string)($_POST["category"] ?? "")));
    $message      = trim((string)($_POST["message"] ?? ""));
    $ratingRaw    = $_POST["rating"] ?? "";
    $rating       = filter_var($ratingRaw, FILTER_VALIDATE_INT);

    if ($customerName === "" || $category === "" || $message === "" || $rating === false) {
        $errorMsg = "Nama, kategori, rating, dan pesan wajib diisi.";
    } elseif ($rating < 1 || $rating > 5) {
        $errorMsg = "Rating harus dipilih antara 1 sampai 5.";
    } elseif (!in_array($category, $allowedCategories, true)) {
        $errorMsg = "Kategori produk tidak valid.";
    } elseif ((function_exists("mb_strlen") ? mb_strlen($customerName, "UTF-8") : strlen($customerName)) > 100) {
        $errorMsg = "Nama maksimal 100 karakter.";
    } elseif ((function_exists("mb_strlen") ? mb_strlen($message, "UTF-8") : strlen($message)) > 2000) {
        $errorMsg = "Pesan maksimal 2.000 karakter.";
    } elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $errorMsg = "Koneksi database (\$conn) tidak ditemukan di koneksi.php.";
    } else {
        try {
            $stmt = $conn->prepare(
                "INSERT INTO testimonials (customer_name, category, rating, message) VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("ssis", $customerName, $category, $rating, $message);
            $stmt->execute();
            $stmt->close();

            header("Location: testimoni.php?status=sukses");
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log("Gagal INSERT testimonials: " . $e->getMessage());
            $errorMsg = "Testimoni gagal disimpan. Periksa koneksi dan struktur tabel database.";
        }
    }
}

$dbTestimonials = [];
if (isset($conn) && ($conn instanceof mysqli)) {
    try {
        $result = $conn->query(
            "SELECT id, customer_name, category, rating, message, created_at
             FROM testimonials
             ORDER BY created_at DESC, id DESC"
        );
        if ($result) {
            $dbTestimonials = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();
        }
    } catch (mysqli_sql_exception $e) {
        $errorMsg = $errorMsg ?: ("Gagal mengambil data testimoni: " . $e->getMessage());
    }
}

function getInitialAvatar(string $name): string
{
    $clean = trim($name);
    if ($clean === "") {
        return "U";
    }
    if (function_exists("mb_substr") && function_exists("mb_strtoupper")) {
        return mb_strtoupper(mb_substr($clean, 0, 1, "UTF-8"), "UTF-8");
    }
    return strtoupper(substr($clean, 0, 1));
}

function formatTestimonialDate(?string $dateStr): string
{
    if (!$dateStr) {
        return "";
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $months = [
        1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April",
        5 => "Mei", 6 => "Juni", 7 => "Juli", 8 => "Agustus",
        9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember"
    ];
    $day   = (int)date("j", $ts);
    $month = $months[(int)date("n", $ts)] ?? date("F", $ts);
    $year  = date("Y", $ts);
    return "{$day} {$month} {$year}";
}

function renderStars(int $rating): string
{
    $rating = max(1, min(5, $rating));
    return str_repeat("★", $rating) . str_repeat("☆", 5 - $rating);
}

function getCategoryLabel(string $cat): string
{
    $map = [
        "sepatu"    => "Sepatu",
        "tas"       => "Tas",
        "pakaian"   => "Pakaian",
        "topi"      => "Topi",
        "jam"       => "Jam Tangan",
        "sabuk"     => "Sabuk",
        "kacamata"  => "Kacamata",
        "celana"    => "Celana",
        "aksesoris" => "Aksesoris",
    ];
    $key = strtolower(trim($cat));
    return $map[$key] ?? ucfirst($key);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Testimoni - RamStore</title>
  <link rel="stylesheet" href="css/testimoni.css" />
  <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
</head>
<body>
  <header>
    <div class="nav container">
      <a href="home.php" class="logo">RamStore</a>
      <div class="icons-container" id="nav-menu">
        <a class="navigation" href="home.php">Home</a>
        <a class="navigation" href="galeri.php">Galeri</a>
        <a class="navigation" href="produk.php">Produk</a>
        <a class="navigation" href="testimoni.php">Testimoni</a>
        <a class="navigation" href="tentang.php">Tentang</a>
      </div>

      <div class="header-actions">
        <a href="login.php" class="btnLogin-link">
          <button class="btnLogin-popup" type="button">Login</button>
        </a>
        <i class='bx bx-menu' id="menu-icon"></i>
      </div>
    </div>
  </header>

  <main>
    <section class="hero">
      <h1>Testimoni Pelanggan</h1>
      <p>Masukan dari pelanggan kami yang sudah belanja di RamStore.</p>
    </section>

    <section class="filters" aria-label="Filter testimoni">
      <button class="filter-btn active" type="button" data-filter="all">Semua</button>
      <button class="filter-btn" type="button" data-filter="sepatu">Sepatu</button>
      <button class="filter-btn" type="button" data-filter="tas">Tas</button>
      <button class="filter-btn" type="button" data-filter="pakaian">Pakaian</button>
      <button class="filter-btn" type="button" data-filter="topi">Topi</button>
      <button class="filter-btn" type="button" data-filter="jam">Jam Tangan</button>
      <button class="filter-btn" type="button" data-filter="sabuk">Sabuk</button>
      <button class="filter-btn" type="button" data-filter="kacamata">Kacamata</button>
    </section>

    <section class="container">
      <div class="grid" id="testimonialGrid">
        <?php if (empty($dbTestimonials)): ?>
          <p id="emptyTestimonialMsg" style="text-align: center; grid-column: 1 / -1; padding: 24px 0;">
            Belum ada testimoni. Silakan tulis testimoni pertama Anda di bawah.
          </p>
        <?php else: ?>
          <?php foreach ($dbTestimonials as $row): ?>
            <?php
              $nameVal   = (string)($row["customer_name"] ?? "");
              $catVal    = strtolower(trim((string)($row["category"] ?? "")));
              $ratingVal = (int)($row["rating"] ?? 5);
              $msgVal    = (string)($row["message"] ?? "");
              $initial   = getInitialAvatar($nameVal);
            ?>
            <article class="card" data-category="<?= htmlspecialchars($catVal) ?>">
              <div class="top">
                <div class="avatar"><?= htmlspecialchars($initial) ?></div>
                <div style="text-align:left; flex:1;">
                  <div class="name"><?= htmlspecialchars($nameVal) ?></div>
                  <div class="date"><?= htmlspecialchars(formatTestimonialDate($row["created_at"] ?? null)) ?></div>
                </div>
                <div class="stars" aria-label="<?= $ratingVal ?> bintang"><?= renderStars($ratingVal) ?></div>
              </div>
              <p class="review"><?= nl2br(htmlspecialchars($msgVal)) ?></p>
              <span class="product-tag"><?= htmlspecialchars(getCategoryLabel($catVal)) ?></span>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <section class="form-section">
      <div class="form-wrap">
        <h2>Tulis Testimoni Kamu</h2>

        <?php if ($successMsg !== ""): ?>
          <p style="color: #15803d; margin-bottom: 12px; font-weight: 500;"><?= htmlspecialchars($successMsg) ?></p>
        <?php endif; ?>

        <?php if ($errorMsg !== ""): ?>
          <p style="color: #b91c1c; margin-bottom: 12px; font-weight: 500;"><?= htmlspecialchars($errorMsg) ?></p>
        <?php endif; ?>

        <form id="testimonialForm" action="testimoni.php" method="post">
          <div class="form-grid">
            <div class="field">
              <label for="name">Nama</label>
              <input
                id="name"
                name="name"
                type="text"
                placeholder="Masukkan nama"
                value="<?= htmlspecialchars((string)($_POST["name"] ?? "")) ?>"
                required
              />
            </div>
            <div class="field">
              <label for="category">Kategori Produk</label>
              <?php $selectedCat = strtolower(trim((string)($_POST["category"] ?? "sepatu"))); ?>
              <select id="category" name="category" required>
                <option value="sepatu" <?= $selectedCat === "sepatu" ? "selected" : "" ?>>Sepatu</option>
                <option value="tas" <?= $selectedCat === "tas" ? "selected" : "" ?>>Tas</option>
                <option value="pakaian" <?= $selectedCat === "pakaian" ? "selected" : "" ?>>Pakaian</option>
                <option value="topi" <?= $selectedCat === "topi" ? "selected" : "" ?>>Topi</option>
                <option value="jam" <?= $selectedCat === "jam" ? "selected" : "" ?>>Jam Tangan</option>
                <option value="sabuk" <?= $selectedCat === "sabuk" ? "selected" : "" ?>>Sabuk</option>
                <option value="kacamata" <?= $selectedCat === "kacamata" ? "selected" : "" ?>>Kacamata</option>
              </select>
            </div>
          </div>

          <div class="field" style="margin-top:12px;">
            <label for="rating">Rating</label>
            <select id="rating" name="rating" required>
              <option value="">Pilih rating</option>
              <?php for ($i = 5; $i >= 1; $i--): ?>
                <option value="<?= $i ?>" <?= (string)($_POST["rating"] ?? "") === (string)$i ? "selected" : "" ?>><?= $i ?> bintang</option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="field" style="margin-top:12px;">
            <label for="message">Pesan</label>
            <textarea
              id="message"
              name="message"
              placeholder="Tulis pengalaman kamu..."
              required
            ><?= htmlspecialchars((string)($_POST["message"] ?? "")) ?></textarea>
          </div>

          <div class="actions">
            <button class="btn" type="submit">Kirim Testimoni</button>
          </div>
        </form>
      </div>
    </section>
  </main>

  <footer>
    &copy; <span id="year"></span> RamStore. Terima kasih atas kepercayaannya.
  </footer>
  <script src="js/testimoni.js"></script>
</body>
</html>