<?php
require_once "koneksi.php";

$allowedCategories = ["pakaian", "celana", "sepatu", "tas", "topi", "sabuk", "aksesoris"];
$rawCategory = strtolower(trim($_GET["category"] ?? "all"));
$category = in_array($rawCategory, $allowedCategories, true) ? $rawCategory : "all";

if ($category !== "all") {
    $stmt = $conn->prepare(
        "SELECT id, name, category, price, stock, img, description
         FROM products
         WHERE LOWER(category) = ?
         ORDER BY id DESC"
    );
    $stmt->bind_param("s", $category);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query(
        "SELECT id, name, category, price, stock, img, description
         FROM products
         ORDER BY id DESC"
    );
}

if (!$result) {
    http_response_code(500);
    die("Gagal mengambil data galeri dari database.");
}

$galleryProducts = $result->fetch_all(MYSQLI_ASSOC);

$categoryTitles = [
    "all"       => "Semua Katalog Produk",
    "pakaian"   => "Katalog Pakaian",
    "celana"    => "Katalog Celana",
    "sepatu"    => "Katalog Sepatu",
    "tas"       => "Katalog Tas",
    "topi"      => "Katalog Topi",
    "sabuk"     => "Katalog Sabuk",
    "aksesoris" => "Katalog Aksesoris",
];
$headingTitle = $categoryTitles[$category] ?? "Semua Katalog Produk";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galeri Produk - RamStore</title>
    <link rel="stylesheet" href="css/galeri.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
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
            <div class="nav-right-icons">
                <a href="login.php" class="btn-login-nav">Login</a>
                <i class='bx bx-menu' id="menu-icon"></i>
            </div>
        </div>
    </header>

    <main>

        <section class="product-banner container">
            <div class="banner-box animate-bg">
                <div class="banner-text">
                    <span class="tag">SPESIAL BULAN INI</span>
                    <h1>Koleksi Streetwear Terlengkap</h1>
                    <p>Upgrade penampilanmu dengan produk original pilihan. Dapatkan potongan harga otomatis saat checkout.</p>
                </div>
            </div>
        </section>

        <section class="filter-section container">
            <div class="filter-wrapper">
                <button type="button" class="filter-btn <?= $category === 'all' ? 'active' : '' ?>" data-filter="all">Semua Produk</button>
                <button type="button" class="filter-btn <?= $category === 'pakaian' ? 'active' : '' ?>" data-filter="pakaian">Pakaian</button>
                <button type="button" class="filter-btn <?= $category === 'celana' ? 'active' : '' ?>" data-filter="celana">Celana</button>
                <button type="button" class="filter-btn <?= $category === 'sepatu' ? 'active' : '' ?>" data-filter="sepatu">Sepatu</button>
                <button type="button" class="filter-btn <?= $category === 'tas' ? 'active' : '' ?>" data-filter="tas">Tas</button>
                <button type="button" class="filter-btn <?= $category === 'topi' ? 'active' : '' ?>" data-filter="topi">Topi</button>
                <button type="button" class="filter-btn <?= $category === 'sabuk' ? 'active' : '' ?>" data-filter="sabuk">Sabuk</button>
                <button type="button" class="filter-btn <?= $category === 'aksesoris' ? 'active' : '' ?>" data-filter="aksesoris">Aksesoris</button>
            </div>
        </section>

        <section class="shop container">
            <h2 class="section-title" id="galleryTitle"><?= htmlspecialchars($headingTitle) ?></h2>
            <div class="shop-contain" id="galleryContainer">
                <?php if (empty($galleryProducts)): ?>
                    <p id="emptyGalleryMessage" style="text-align: center; width: 100%; padding: 24px 0;">
                        Belum ada produk pada kategori ini.
                    </p>
                <?php else: ?>
                    <?php foreach ($galleryProducts as $item): ?>
                        <?php $catSlug = strtolower(trim((string)$item["category"])); ?>
                        <div class="product-box" data-category="<?= htmlspecialchars($catSlug) ?>">
                            <img
                                src="<?= htmlspecialchars($item["img"]) ?>"
                                alt="<?= htmlspecialchars($item["name"]) ?>"
                                class="product-img"
                                onerror="this.src='img/gambar1.jpeg'"
                            >
                            <h2 class="product-title"><?= htmlspecialchars($item["name"]) ?></h2>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

    </main>

    <footer>
        <div class="footer-content container">
            <div class="footer-brand">
                <h3>RamStore</h3>
                <p>Destinasi fashion dan apparel retail terbaik untuk menunjang penampilan harian Anda dengan produk berkualitas tinggi.</p>
            </div>
            <div class="footer-links">
                <h4>Navigasi</h4>
                <a href="home.php">Home</a>
                <a href="tentang.php">Tentang Kami</a>
                <a href="produk.php">Penjualan Produk</a>
                <a href="testimoni.php">Testimoni</a>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; 2026 RamStore. All Rights Reserved.
        </div>
    </footer>

    <script>
        window.DB_PRODUCTS = <?= json_encode(
            $galleryProducts,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>;
    </script>
    <script src="js/galeri.js"></script>
</body>
</html>