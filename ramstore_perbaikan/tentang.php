<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang - RamStore</title>
    <link rel="stylesheet" href="css/tentang.css">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
</head>
<body>

    <!-- NAVBAR ATAS YANG DISESUAIKAN DENGAN FORMAT HOME -->
    <header>
        <div class="nav container">
            <a href="home.html" class="logo">RamStore</a>
            
            <!-- Menu Navigasi Tengah -->
            <div class="icons-container">
                <a class="navigation" href="home.php">Home</a>
                <a class="navigation" href="galeri.php">Galeri</a>
                <a class="navigation" href="produk.php">Produk</a>
                <a class="navigation" href="testimoni.php">Testimoni</a>
                <a class="navigation" href="tentang.php">Tentang</a>
            </div>
            
            <!-- Aksi Kanan (Tombol Login & Hamburger) -->
            <div class="header-actions">
                <a href="login.html" class="btnLogin-link"><button class="btnLogin-popup">Login</button></a>
                <!-- Tombol tiga garis khusus di Handphone -->
                <i class='bx bx-menu' id="menu-icon"></i>
            </div>
        </div>
    </header>

    <main class="page">
        <!-- SECTION 1: HERO (KARTU TENTANG UTAMA) -->
        <section class="hero animate-fade">
            <div class="hero-card">
                <div class="hero-title">Tentang RamStore</div>
                <h1 class="hero-heading">Belanja lebih nyaman, cepat, dan original</h1>
                <p class="hero-text">
                    RamStore berkomitmen menjual produk berkualitas dengan harga terjangkau dan original.
                    Kami terus berusaha memberikan pengalaman belanja terbaik untuk pelanggan secara digital dan terpercaya.
                </p>
            </div>
        </section>

        <!-- SECTION 2: KENAPA HARUS MEMILIH KAMI (KARTU FITUR UNIK) -->
        <section class="why-us container">
            <h2 class="section-title">Kenapa Memilih RamStore?</h2>
            <div class="why-grid">
                <div class="why-card">
                    <i class='bx bx-check-shield'></i>
                    <h3>100% Produk Original</h3>
                    <p>Kami menjamin seluruh suplai apparel dan streetwear melewati proses kurasi keaslian yang ketat.</p>
                </div>
                <div class="why-card">
                    <i class='bx bx-trending-up'></i>
                    <h3>Selalu Up-To-Date</h3>
                    <p>Katalog kami selalu diperbarui mengikuti tren fashion terkini agar gayamu tidak pernah ketinggalan jaman.</p>
                </div>
                <div class="why-card">
                    <i class='bx bx-git-commit'></i>
                    <h3>Pelayanan Cepat</h3>
                    <p>Sistem inventori terintegrasi memastikan pengemasan dan penyerahan ke kurir ekspedisi berjalan instan.</p>
                </div>
            </div>
        </section>

        <!-- SECTION 4: KONTAK TOKO -->
        <section class="section container">
            <h2 class="section-title">Kontak Toko</h2>
            <p class="section-subtitle">Silakan hubungi kami untuk pertanyaan produk, ketersediaan stok, atau bantuan pembelian.</p>

            <div class="contact-grid">
                <div class="contact-card">
                    <i class='bx bx-map'></i>
                    <h3>Alamat</h3>
                    <p>Jl. Soekarno Hatta, Semarang</p>
                </div>

                <div class="contact-card">
                    <i class='bx bxs-phone'></i>
                    <h3>No. WhatsApp</h3>
                    <p>+62 812-3456-7890</p>
                    <a class="contact-link" href="https://wa.me/6281234567890" target="_blank" rel="noopener">Chat sekarang</a>
                </div>

                <div class="contact-card">
                    <i class='bx bx-envelope'></i>
                    <h3>Email</h3>
                    <p>rammskyz21@gmail.com</p>
                    <a class="contact-link" href="mailto:rammskyz21@gmail.com">Kirim email</a>
                </div>

                <div class="contact-card">
                    <i class='bx bx-time'></i>
                    <h3>Jam Operasional</h3>
                    <p>09.00 - 22.00</p>
                </div>
            </div>
        </section>
    </main>

    <!-- FOOTER YANG SESUAI DENGAN BERANDA UTAMA -->
    <footer>
        <div class="footer-content container">
            <div class="footer-brand">
                <h3>RamStore</h3>
                <p>Destinasi fashion dan apparel retail terbaik untuk menunjang penampilan harian Anda dengan jaminan originalitas.</p>
            </div>
            <div class="footer-links">
                <h4>Navigasi</h4>
                <a href="home.html">Home</a>
                <a href="tentang.html">Tentang Kami</a>
                <a href="produk.html">Katalog Produk</a>
                <a href="testimoni.html">Testimoni</a>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; 2026 RamStore. All Rights Reserved.
        </div>
    </footer>

    <script src="js/tentang.js"></script>
    <script type="text/javascript">
        // Handler klik menu hamburger di handphone agar navigasi sinkron dengan home.html
        const menuIcon = document.querySelector('#menu-icon');
        const iconsContainer = document.querySelector('.icons-container');

        menuIcon.addEventListener('click', () => {
            menuIcon.classList.toggle('bx-x');
            iconsContainer.classList.toggle('active');
        });
    </script>
</body>
</html>