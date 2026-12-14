// Inisialisasi
if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", ready);
} else {
    ready();
}

const categoryTitles = {
    all: "Semua Katalog Produk",
    pakaian: "Katalog Pakaian",
    celana: "Katalog Celana",
    sepatu: "Katalog Sepatu",
    tas: "Katalog Tas",
    topi: "Katalog Topi",
    sabuk: "Katalog Sabuk",
    aksesoris: "Katalog Aksesoris"
};

function ready() {
    setupFilter();
    setupMobileMenu();
}

// ==================== LOGIKA FILTER ====================
function setupFilter() {
    const filterButtons = document.querySelectorAll(".filter-btn");
    const productBoxes = document.querySelectorAll(".product-box");
    const titleEl = document.getElementById("galleryTitle");
    const containerEl = document.getElementById("galleryContainer");

    if (!filterButtons.length || !containerEl) return;

    filterButtons.forEach(button => {
        button.addEventListener("click", () => {
            const currentActive = document.querySelector(".filter-btn.active");
            if (currentActive) {
                currentActive.classList.remove("active");
            }
            button.classList.add("active");

            const filter = (button.dataset.filter || "all").toLowerCase();

            if (titleEl) {
                titleEl.textContent = categoryTitles[filter] || "Semua Katalog Produk";
            }

            let visibleCount = 0;

            productBoxes.forEach(box => {
                const category = (box.dataset.category || "").toLowerCase();
                const isMatch = filter === "all" || category === filter;

                if (box._hideTimeout) {
                    clearTimeout(box._hideTimeout);
                    box._hideTimeout = null;
                }

                if (isMatch) {
                    visibleCount += 1;
                    box.style.display = "";
                    requestAnimationFrame(() => {
                        box.classList.remove("hide");
                    });
                } else {
                    box.classList.add("hide");
                    box._hideTimeout = setTimeout(() => {
                        box.style.display = "none";
                    }, 350);
                }
            });

            // Jika halaman dibuka langsung dengan ?category=... dari PHP, muat ulang agar data kategori penuh dari DB muncul
            const urlParams = new URLSearchParams(window.location.search);
            const urlCategory = (urlParams.get("category") || "all").toLowerCase();
            if (urlCategory !== "all" && filter !== urlCategory) {
                window.location.href = `galeri.php?category=${encodeURIComponent(filter)}`;
                return;
            }

            let emptyMsg = document.getElementById("emptyFilterMessage");
            if (visibleCount === 0) {
                if (!emptyMsg) {
                    emptyMsg = document.createElement("p");
                    emptyMsg.id = "emptyFilterMessage";
                    emptyMsg.style.textAlign = "center";
                    emptyMsg.style.width = "100%";
                    emptyMsg.style.padding = "24px 0";
                    containerEl.appendChild(emptyMsg);
                }
                emptyMsg.textContent = "Belum ada produk pada kategori ini.";
            } else if (emptyMsg) {
                emptyMsg.remove();
            }
        });
    });
}

// ==================== MOBILE MENU ====================
function setupMobileMenu() {
    const menuIcon = document.querySelector("#menu-icon");
    const navMenu = document.querySelector("#nav-menu");

    if (menuIcon && navMenu) {
        menuIcon.addEventListener("click", () => {
            navMenu.classList.toggle("active");
            menuIcon.classList.toggle("bx-x");
        });
    }
}