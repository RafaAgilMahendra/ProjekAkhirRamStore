// Data fallback hanya dipakai jika window.DB_PRODUCTS tidak tersedia
const fallbackProducts = [
    { id: 1, name: "Nike AirMax", category: "sepatu", price: 1500000, stock: 10, img: "img/gambar5.jpeg" },
    { id: 2, name: "Crewneck", category: "pakaian", price: 500000, stock: 10, img: "img/gambar10.jpeg" },
    { id: 3, name: "Eiger", category: "tas", price: 750000, stock: 10, img: "img/gambar1.jpeg" },
    { id: 4, name: "Casio G-Shock", category: "aksesoris", price: 1200000, stock: 10, img: "img/gambar7.jpeg" },
    { id: 5, name: "Topi Nike", category: "topi", price: 150000, stock: 10, img: "img/topinikeRemovebg.png" },
    { id: 6, name: "Kacamata", category: "aksesoris", price: 850000, stock: 10, img: "img/gambar12.jpeg" },
    { id: 7, name: "Sabuk Kulit", category: "sabuk", price: 600000, stock: 10, img: "img/gambar9.jpeg" },
    { id: 8, name: "Celana Pendek", category: "celana", price: 150000, stock: 10, img: "img/gambar6.jpeg" },
    { id: 9, name: "The Nort Face Jacket", category: "pakaian", price: 5000000, stock: 10, img: "img/tnfwomenRemovebg.png" },
    { id: 10, name: "Adidas Samba", category: "sepatu", price: 2000000, stock: 10, img: "img/sepatu1Removebg.png" },
    { id: 11, name: "Polo t-shirt", category: "pakaian", price: 1200000, stock: 10, img: "img/gambar11.jpeg" },
    { id: 12, name: "Sandal ellesse", category: "sepatu", price: 1500000, stock: 10, img: "img/gambar8.jpeg" },
    { id: 13, name: "Topi Yankess", category: "topi", price: 950000, stock: 10, img: "img/gambar2.jpeg" },
    { id: 14, name: "Jam Eksklusif", category: "aksesoris", price: 1900000, stock: 10, img: "img/jamtangan1Removebg.png" }
];

function getProductsList() {
    if (Array.isArray(window.DB_PRODUCTS)) {
        return window.DB_PRODUCTS.map(p => ({
            ...p,
            id: Number(p.id),
            price: Number(p.price),
            stock: p.stock !== undefined ? Number(p.stock) : 10,
            category: String(p.category || "").toLowerCase()
        }));
    }
    if (window.RamStoreProducts && typeof window.RamStoreProducts.getAll === "function") {
        return window.RamStoreProducts.getAll();
    }
    return fallbackProducts;
}

function formatRupiah(num) {
    return "Rp" + Number(num || 0).toLocaleString("id-ID");
}

function escapeHtml(text) {
    return String(text ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

let cart = [];
const body = document.getElementById("productTableBody");

function setActiveFilterButton(filter = "all") {
    const normFilter = String(filter || "all").toLowerCase();
    const buttons = Array.from(document.querySelectorAll(".filter-btn"));
    const matched = buttons.find(btn => {
        const btnFilter = (btn.getAttribute("data-filter") || "").toLowerCase();
        return btnFilter === normFilter;
    });
    const targetBtn = matched || buttons.find(btn => (btn.getAttribute("data-filter") || "").toLowerCase() === "all");

    buttons.forEach(btn => btn.classList.toggle("active", btn === targetBtn));
    return targetBtn ? (targetBtn.getAttribute("data-filter") || "all").toLowerCase() : "all";
}

// Fungsi Render Tabel
function renderTable(filter = "all") {
    if (!body) return;
    const appliedFilter = setActiveFilterButton(filter);
    const currentProducts = getProductsList();
    const filtered = appliedFilter === "all"
        ? currentProducts
        : currentProducts.filter(p => String(p.category || "").toLowerCase() === appliedFilter);

    if (filtered.length === 0) {
        body.innerHTML = `
            <tr>
                <td colspan="5" style="text-align:center; padding:20px;">Belum ada produk pada kategori ini.</td>
            </tr>
        `;
        return;
    }

    body.innerHTML = filtered.map(p => {
        const isAvailable = Number(p.stock ?? 1) > 0;
        const catLabel = p.category ? p.category.charAt(0).toUpperCase() + p.category.slice(1) : "";
        return `
            <tr>
                <td class="cell-img">
                    <img src="${escapeHtml(p.img)}" alt="${escapeHtml(p.name)}" width="50" onerror="this.src='img/gambar1.jpeg'" />
                </td>
                <td class="prod-name">${escapeHtml(p.name)}</td>
                <td><span class="prod-cat">${escapeHtml(catLabel)}</span></td>
                <td class="price">${formatRupiah(p.price)}</td>
                <td>
                    ${isAvailable
                        ? `<button type="button" class="btn-add" onclick="addToCart(${p.id})">Keranjang</button>`
                        : `<button type="button" class="btn-add" disabled>Habis</button>`
                    }
                </td>
            </tr>
        `;
    }).join("");
}

// Fungsi Tambah ke Keranjang
function addToCart(productId) {
    const product = getProductsList().find(p => Number(p.id) === Number(productId));
    if (!product) return;
    if (product.stock !== undefined && Number(product.stock) <= 0) return;

    cart.push({ ...product, cartId: Date.now() + Math.random() });
    const countEl = document.getElementById("cartCount");
    if (countEl) countEl.innerText = cart.length;
}

// Fungsi Buka Modal Keranjang
function viewCart() {
    const modal = document.getElementById("cartModal");
    const listDiv = document.getElementById("cartItemsList");
    const totalDiv = document.getElementById("cartTotal");
    if (!modal || !listDiv || !totalDiv) return;

    if (cart.length === 0) {
        listDiv.innerHTML = "<p>Keranjang Anda masih kosong.</p>";
        totalDiv.innerHTML = "";
    } else {
        listDiv.innerHTML = cart.map((item, index) => `
            <div class="cart-item">
                <span>${index + 1}. ${escapeHtml(item.name)} - ${formatRupiah(item.price)}</span>
                <button type="button" class="btn-hapus" onclick="removeFromCart(${item.cartId})">Hapus</button>
            </div>
        `).join("");

        const total = cart.reduce((sum, item) => sum + Number(item.price || 0), 0);

        totalDiv.innerHTML = `
            <div style="margin-top: 15px; border-top: 2px solid #eee; padding-top: 10px;">
                <p style="font-size: 1.1rem; margin-bottom: 10px;">Total Bayar: <strong>${formatRupiah(total)}</strong></p>
                <button type="button" class="btn-checkout" onclick="checkout()">Checkout Sekarang</button>
            </div>
        `;
    }

    modal.style.display = "block";
}

function checkout() {
    alert("Pesanan berhasil diproses! Terima kasih.");
    cart = [];
    const countEl = document.getElementById("cartCount");
    if (countEl) countEl.innerText = 0;
    closeCart();
    window.location.href = "produk.php";
}

// Fungsi Menutup Modal
function closeCart() {
    const modal = document.getElementById("cartModal");
    if (modal) modal.style.display = "none";
}

// Fungsi Hapus Item
function removeFromCart(cartId) {
    cart = cart.filter(item => item.cartId !== cartId);
    const countEl = document.getElementById("cartCount");
    if (countEl) countEl.innerText = cart.length;
    viewCart();
}

// Hamburger Logic
const menuIcon = document.querySelector("#menu-icon");
if (menuIcon) {
    menuIcon.addEventListener("click", () => {
        const navMenu = document.querySelector(".icons-container");
        if (navMenu) navMenu.classList.toggle("active");
    });
}

// Filter Logic (mendukung data-filter jika ada, atau tetap memakai link PHP jika tidak ada)
document.querySelectorAll(".filter-btn[data-filter]").forEach(btn => {
    btn.addEventListener("click", (e) => {
        e.preventDefault();
        const nextFilter = (e.currentTarget.getAttribute("data-filter") || "all").toLowerCase();
        const url = new URL(window.location.href);
        url.searchParams.set("category", nextFilter);
        window.history.replaceState({}, "", url.toString());
        renderTable(nextFilter);
    });
});

// Ambil kategori awal dari URL (?category=...) jika ada
const urlCategory = new URLSearchParams(window.location.search).get("category") || "all";
renderTable(urlCategory);