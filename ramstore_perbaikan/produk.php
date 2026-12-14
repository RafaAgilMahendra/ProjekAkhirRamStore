<?php
require_once "koneksi.php";

function saveProductUpload(array $file): ?string
{
    if (empty($file["name"]) || ($file["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file["error"] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Gagal mengunggah file gambar.");
    }

    $allowedExt = ["jpg", "jpeg", "png", "webp", "gif"];
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $maxBytes = 2 * 1024 * 1024;

    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException("Format gambar harus JPG, JPEG, PNG, WEBP, atau GIF.");
    }
    if (($file["size"] ?? 0) > $maxBytes) {
        throw new RuntimeException("Ukuran gambar maksimal 2 MB.");
    }

    $uploadDir = __DIR__ . "/img/uploads";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileName = time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
    $destDisk = $uploadDir . "/" . $fileName;
    $dbPath   = "img/uploads/" . $fileName;

    if (!move_uploaded_file($file["tmp_name"], $destDisk)) {
        throw new RuntimeException("Gagal memindahkan file ke folder img/uploads.");
    }

    return $dbPath;
}

function deleteLocalUpload(?string $imgPath): void
{
    if (!$imgPath) {
        return;
    }
    $norm = str_replace("\\", "/", $imgPath);
    if (strpos($norm, "img/uploads/") === 0) {
        $full = __DIR__ . "/" . $norm;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

$isJsonReq = (($_GET["format"] ?? "") === "json") ||
    (stripos($_SERVER["HTTP_ACCEPT"] ?? "", "application/json") !== false && $_SERVER["REQUEST_METHOD"] === "POST");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header("Content-Type: application/json; charset=UTF-8");
    try {
        $action = $_POST["action"] ?? "create";

        if ($action === "delete" || ($_POST["_method"] ?? "") === "DELETE") {
            $id = (int)($_POST["id"] ?? 0);
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(["error" => "ID produk tidak valid."]);
                exit;
            }

            $cek = $conn->prepare("SELECT img FROM products WHERE id = ?");
            $cek->bind_param("i", $id);
            $cek->execute();
            $old = $cek->get_result()->fetch_assoc();

            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            if ($old) {
                deleteLocalUpload($old["img"]);
            }

            echo json_encode(["message" => "Produk dihapus", "id" => $id]);
            exit;
        }

        $name        = trim($_POST["name"] ?? "");
        $category    = strtolower(trim($_POST["category"] ?? ""));
        $price       = max(0, (int)($_POST["price"] ?? 0));
        $stock       = max(0, (int)($_POST["stock"] ?? 0));
        $description = trim($_POST["description"] ?? "");
        $uploaded    = saveProductUpload($_FILES["img_file"] ?? []);

        if ($action === "update" || ($_POST["_method"] ?? "") === "PUT") {
            $id = (int)($_POST["id"] ?? 0);
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(["error" => "ID produk tidak valid."]);
                exit;
            }

            $cek = $conn->prepare("SELECT img FROM products WHERE id = ?");
            $cek->bind_param("i", $id);
            $cek->execute();
            $existing = $cek->get_result()->fetch_assoc();
            if (!$existing) {
                http_response_code(404);
                echo json_encode(["error" => "Produk tidak ditemukan."]);
                exit;
            }

            if ($uploaded !== null) {
                deleteLocalUpload($existing["img"]);
                $img = $uploaded;
            } else {
                $manual = trim($_POST["img"] ?? "");
                $img = $manual !== "" ? $manual : $existing["img"];
            }

            if ($name === "" || $category === "" || $img === "") {
                http_response_code(400);
                echo json_encode(["error" => "Nama, kategori, dan foto produk wajib diisi."]);
                exit;
            }

            $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, stock=?, img=?, description=? WHERE id=?");
            $stmt->bind_param("ssiissi", $name, $category, $price, $stock, $img, $description, $id);
            $stmt->execute();

            echo json_encode(["message" => "Produk diperbarui", "id" => $id]);
            exit;
        }

        // CREATE
        $img = $uploaded ?? trim($_POST["img"] ?? "");
        if ($name === "" || $category === "" || $img === "") {
            http_response_code(400);
            echo json_encode(["error" => "Nama, kategori, dan foto produk wajib diisi."]);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO products (name, category, price, stock, img, description) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiiss", $name, $category, $price, $stock, $img, $description);
        $stmt->execute();

        echo json_encode(["message" => "Produk ditambahkan", "id" => (int)$stmt->insert_id]);
        exit;
    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode(["error" => $e->getMessage()]);
        exit;
    }
}

$allowedCategories = ["sepatu", "tas", "pakaian", "topi", "aksesoris", "sabuk", "celana"];
$rawCategory = strtolower(trim($_GET["category"] ?? "all"));
$category = in_array($rawCategory, $allowedCategories, true) ? $rawCategory : "all";

$result = $conn->query("SELECT id, name, category, price, stock, img, description FROM products ORDER BY id DESC");
if (!$result) {
    http_response_code(500);
    die("Gagal mengambil data produk dari database.");
}

$allRows = $result->fetch_all(MYSQLI_ASSOC);
$rows = $category === "all"
    ? $allRows
    : array_values(array_filter(
        $allRows,
        static fn(array $row): bool => strtolower((string)$row["category"]) === $category
    ));

if ($isJsonReq) {
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Tabel Produk - RamStore</title>
  <link rel="stylesheet" href="css/produk.css" />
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
        <a href="login.php"><button class="btnLogin-popup" type="button">Login</button></a>
        <i class='bx bx-menu' id="menu-icon"></i>
      </div>
    </div>
  </header>

  <main class="table-section">
    <div class="container">
      <h1 class="page-title">Tabel Produk</h1>

      <div class="table-toolbar">
        <div class="cart-info" onclick="viewCart()" style="cursor: pointer;">
          <i class='bx bx-cart'></i>
          <span>Keranjang: <strong id="cartCount">0</strong> item</span>
        </div>
        <div class="filters">
          <a class="filter-btn <?= $category === 'all' ? 'active' : '' ?>" data-filter="all" href="produk.php?category=all">Semua</a>
          <a class="filter-btn <?= $category === 'sepatu' ? 'active' : '' ?>" data-filter="sepatu" href="produk.php?category=sepatu">Sepatu</a>
          <a class="filter-btn <?= $category === 'tas' ? 'active' : '' ?>" data-filter="tas" href="produk.php?category=tas">Tas</a>
          <a class="filter-btn <?= $category === 'pakaian' ? 'active' : '' ?>" data-filter="pakaian" href="produk.php?category=pakaian">Pakaian</a>
          <a class="filter-btn <?= $category === 'topi' ? 'active' : '' ?>" data-filter="topi" href="produk.php?category=topi">Topi</a>
          <a class="filter-btn <?= $category === 'aksesoris' ? 'active' : '' ?>" data-filter="aksesoris" href="produk.php?category=aksesoris">Aksesoris</a>
          <a class="filter-btn <?= $category === 'sabuk' ? 'active' : '' ?>" data-filter="sabuk" href="produk.php?category=sabuk">Sabuk</a>
          <a class="filter-btn <?= $category === 'celana' ? 'active' : '' ?>" data-filter="celana" href="produk.php?category=celana">Celana</a>
        </div>
      </div>

      <div class="table-wrap">
        <div class="table-responsive">
          <table>
            <thead>
              <tr>
                <th>Gambar</th>
                <th>Produk</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody id="productTableBody">
              <?php if (empty($rows)): ?>
                <tr>
                  <td colspan="5" style="text-align:center; padding:20px;">Belum ada produk pada kategori ini.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($rows as $item): ?>
                  <?php
                    $stock = (int)$item["stock"];
                    $catSlug = strtolower((string)$item["category"]);
                  ?>
                  <tr data-category="<?= htmlspecialchars($catSlug) ?>">
                    <td>
                      <img
                        src="<?= htmlspecialchars($item["img"]) ?>"
                        alt="<?= htmlspecialchars($item["name"]) ?>"
                        width="60"
                        onerror="this.src='img/gambar1.jpeg'"
                      />
                    </td>
                    <td><?= htmlspecialchars($item["name"]) ?></td>
                    <td><?= htmlspecialchars(ucfirst($catSlug)) ?></td>
                    <td>Rp<?= number_format((int)$item["price"], 0, ",", ".") ?></td>
                    <td>
                      <?php if ($stock > 0): ?>
                        <button type="button" onclick="addToCart(<?= (int)$item['id'] ?>)">Keranjang</button>
                      <?php else: ?>
                        <button type="button" disabled>Habis</button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>

  <div id="cartModal" class="modal">
    <div class="modal-content">
      <span class="close-btn" onclick="closeCart()">&times;</span>
      <h2>Keranjang Anda</h2>
      <div id="cartItemsList"></div>
      <div id="cartTotal"></div>
    </div>
  </div>

  <script>
    window.DB_PRODUCTS = <?= json_encode($allRows, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  </script>
  <script src="js/produk.js"></script>
</body>
</html>