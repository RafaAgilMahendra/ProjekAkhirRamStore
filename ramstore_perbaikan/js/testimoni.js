if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initTestimoniPage);
} else {
    initTestimoniPage();
}

function initTestimoniPage() {
    const yearEl = document.getElementById("year");
    if (yearEl) {
        yearEl.textContent = new Date().getFullYear();
    }

    const filterButtons = document.querySelectorAll(".filter-btn");
    const gridEl = document.getElementById("testimonialGrid");
    const emptyMsgEl = document.getElementById("emptyTestimonialMsg");

    filterButtons.forEach(btn => {
        btn.addEventListener("click", () => {
            filterButtons.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");

            const filter = (btn.getAttribute("data-filter") || "all").toLowerCase();
            const cards = document.querySelectorAll("#testimonialGrid .card");
            let visibleCount = 0;

            cards.forEach(card => {
                const cat = (card.getAttribute("data-category") || "").toLowerCase();
                const show = filter === "all" || cat === filter;
                card.style.display = show ? "" : "none";
                if (show) visibleCount += 1;
            });

            // Atur visibilitas pesan kosong utama dari database jika ada
            if (emptyMsgEl) {
                emptyMsgEl.style.display = (cards.length === 0) ? "block" : "none";
            }

            // Tangani pesan jika tidak ada card yang cocok dengan filter kategori tertentu
            let noMatchEl = document.getElementById("noFilterMatchMsg");
            if (cards.length > 0 && visibleCount === 0) {
                if (!noMatchEl && gridEl) {
                    noMatchEl = document.createElement("p");
                    noMatchEl.id = "noFilterMatchMsg";
                    noMatchEl.style.textAlign = "center";
                    noMatchEl.style.gridColumn = "1 / -1";
                    noMatchEl.style.padding = "24px 0";
                    gridEl.appendChild(noMatchEl);
                }
                if (noMatchEl) {
                    noMatchEl.textContent = "Belum ada testimoni pada kategori ini.";
                    noMatchEl.style.display = "block";
                }
            } else if (noMatchEl) {
                noMatchEl.remove();
            }
        });
    });

    const menuIcon = document.querySelector("#menu-icon");
    const navMenu = document.querySelector(".icons-container");

    if (menuIcon && navMenu) {
        menuIcon.addEventListener("click", () => {
            navMenu.classList.toggle("active");
            menuIcon.classList.toggle("bx-x");
        });
    }
}