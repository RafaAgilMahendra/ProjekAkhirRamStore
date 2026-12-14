(function () {
  // Endpoint berada di root folder (bukan di dalam folder api/)
  const PRODUCT_ENDPOINT = "produk.php";

  const CATEGORIES = [
    "sepatu",
    "pakaian",
    "tas",
    "aksesoris",
    "topi",
    "sabuk",
    "celana"
  ];

  const AVAILABLE_IMAGES = [
    { label: "Gambar 1 (img/gambar1.jpeg)", path: "img/gambar1.jpeg" },
    { label: "Gambar 2 (img/gambar2.jpeg)", path: "img/gambar2.jpeg" },
    { label: "Gambar 3 (img/gambar3.jpeg)", path: "img/gambar3.jpeg" },
    { label: "Gambar 4 (img/gambar4.jpeg)", path: "img/gambar4.jpeg" },
    { label: "Gambar 5 (img/gambar5.jpeg)", path: "img/gambar5.jpeg" },
    { label: "Gambar 6 (img/gambar6.jpeg)", path: "img/gambar6.jpeg" },
    { label: "Gambar 7 (img/gambar7.jpeg)", path: "img/gambar7.jpeg" },
    { label: "Gambar 8 (img/gambar8.jpeg)", path: "img/gambar8.jpeg" },
    { label: "Gambar 9 (img/gambar9.jpeg)", path: "img/gambar9.jpeg" },
    { label: "Gambar 10 (img/gambar10.jpeg)", path: "img/gambar10.jpeg" },
    { label: "Gambar 11 (img/gambar11.jpeg)", path: "img/gambar11.jpeg" },
    { label: "Gambar 12 (img/gambar12.jpeg)", path: "img/gambar12.jpeg" }
  ];

  // State
  let productsCache = [];
  let currentView = "dashboard";
  let searchQuery = "";
  let selectedCategory = "all";
  let sortBy = "newest";
  let pendingDeleteId = null;
  let activeDetailId = null;

  // DOM Elements
  const sidebar = document.getElementById("sidebar");
  const sidebarOverlay = document.getElementById("sidebarOverlay");
  const menuToggle = document.getElementById("menuToggle");
  const sidebarClose = document.getElementById("sidebarClose");
  const navItems = document.querySelectorAll(".nav-item[data-view]");
  const sidebarProductCount = document.getElementById("sidebarProductCount");

  const topbarTitle = document.getElementById("topbarTitle");
  const topbarSubtitle = document.getElementById("topbarSubtitle");
  const viewSections = document.querySelectorAll(".view-section");

  // Dashboard elements
  const statTotalProducts = document.getElementById("statTotalProducts");
  const statTotalCategories = document.getElementById("statTotalCategories");
  const statInventoryValue = document.getElementById("statInventoryValue");
  const statTotalStock = document.getElementById("statTotalStock");
  const statLowStock = document.getElementById("statLowStock");
  const categoryBars = document.getElementById("categoryBars");
  const lowStockList = document.getElementById("lowStockList");
  const lowStockBadge = document.getElementById("lowStockBadge");
  const recentProductsBody = document.getElementById("recentProductsBody");

  // CRUD elements
  const searchInput = document.getElementById("searchInput");
  const clearSearchBtn = document.getElementById("clearSearchBtn");
  const categoryFilter = document.getElementById("categoryFilter");
  const sortSelect = document.getElementById("sortSelect");
  const filterPills = document.getElementById("filterPills");
  const tableResultCount = document.getElementById("tableResultCount");
  const crudTableBody = document.getElementById("crudTableBody");
  const emptyState = document.getElementById("emptyState");

  // Form Modal elements
  const productModal = document.getElementById("productModal");
  const productModalTitle = document.getElementById("productModalTitle");
  const productForm = document.getElementById("productForm");
  const saveProductBtn = document.getElementById("saveProductBtn");
  const prodIdInput = document.getElementById("prodId");
  const prodNameInput = document.getElementById("prodName");
  const prodCategoryInput = document.getElementById("prodCategory");
  const prodPriceInput = document.getElementById("prodPrice");
  const prodStockInput = document.getElementById("prodStock");
  const prodImgPreset = document.getElementById("prodImgPreset");
  const prodImgInput = document.getElementById("prodImg");
  const prodImgFile = document.getElementById("prodImgFile");
  const prodImgPreview = document.getElementById("prodImgPreview");
  const previewNameText = document.getElementById("previewNameText");
  const previewPathText = document.getElementById("previewPathText");
  const prodDescInput = document.getElementById("prodDesc");

  // Detail, Delete & Reset Modals
  const detailModal = document.getElementById("detailModal");
  const detailModalBody = document.getElementById("detailModalBody");
  const detailEditBtn = document.getElementById("detailEditBtn");
  const deleteModal = document.getElementById("deleteModal");
  const deleteConfirmText = document.getElementById("deleteConfirmText");
  const confirmDeleteBtn = document.getElementById("confirmDeleteBtn");
  const resetModal = document.getElementById("resetModal");
  const confirmResetBtn = document.getElementById("confirmResetBtn");
  const testimonialEditModal = document.getElementById("testimonialEditModal");
  const testimonialEditId = document.getElementById("testimonialEditId");
  const testimonialEditTitle = document.getElementById("testimonialEditTitle");
  const testimonialEditName = document.getElementById("testimonialEditName");
  const testimonialEditCategory = document.getElementById("testimonialEditCategory");
  const testimonialEditRating = document.getElementById("testimonialEditRating");
  const testimonialEditMessage = document.getElementById("testimonialEditMessage");
  const testimonialDeleteModal = document.getElementById("testimonialDeleteModal");
  const testimonialDeleteId = document.getElementById("testimonialDeleteId");
  const testimonialDeleteText = document.getElementById("testimonialDeleteText");
  const userEditModal = document.getElementById("userEditModal");
  const userEditId = document.getElementById("userEditId");
  const userEditTitle = document.getElementById("userEditTitle");
  const userEditUsername = document.getElementById("userEditUsername");
  const userEditEmail = document.getElementById("userEditEmail");
  const userEditRole = document.getElementById("userEditRole");
  const userDeleteModal = document.getElementById("userDeleteModal");
  const userDeleteId = document.getElementById("userDeleteId");
  const userDeleteText = document.getElementById("userDeleteText");
  const toastContainer = document.getElementById("toastContainer");

  // ==================== HELPERS ====================
  function escapeHtml(value) {
    return String(value ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function formatRupiah(num) {
    return "Rp" + Number(num || 0).toLocaleString("id-ID");
  }

  function getStockStatus(stock) {
    const qty = Number(stock) || 0;
    if (qty <= 0) return { label: "Habis", cls: "badge-danger" };
    if (qty <= 5) return { label: "Menipis", cls: "badge-warning" };
    return { label: "Tersedia", cls: "badge-success" };
  }

  function showToast(message, type = "success") {
    const toast = document.createElement("div");
    toast.className = `toast ${type}`;
    const iconClass =
      type === "danger"
        ? "bx-error-circle"
        : type === "info"
        ? "bx-info-circle"
        : "bx-check-circle";
    toast.innerHTML = `<i class='bx ${iconClass}'></i><span>${escapeHtml(message)}</span>`;
    toastContainer.appendChild(toast);
    setTimeout(() => {
      toast.remove();
    }, 3200);
  }

  function openModal(modalEl) {
    modalEl.classList.add("open");
    modalEl.setAttribute("aria-hidden", "false");
  }

  function closeModal(modalEl) {
    modalEl.classList.remove("open");
    modalEl.setAttribute("aria-hidden", "true");
  }

  function toggleSidebar(open) {
    sidebar.classList.toggle("open", open);
    sidebarOverlay.classList.toggle("active", open);
  }

  function normalizeProduct(item) {
    return {
      id: Number(item.id) || 0,
      name: String(item.name ?? ""),
      category: String(item.category ?? "").toLowerCase(),
      price: Number(item.price) || 0,
      stock: Number(item.stock) || 0,
      img: String(item.img ?? "img/gambar1.jpeg"),
      description: String(item.description ?? item.desc ?? "")
    };
  }

  async function parseResponseSafely(res) {
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch (_) {
      throw new Error(text.trim() || `Respon tidak valid dari ${PRODUCT_ENDPOINT} (HTTP ${res.status})`);
    }
  }

  // ==================== DATABASE SYNC (produk.php) ====================
  async function fetchProductsFromServer() {
    const separator = PRODUCT_ENDPOINT.includes("?") ? "&" : "?";
    const res = await fetch(`${PRODUCT_ENDPOINT}${separator}format=json&_t=${Date.now()}`, {
      cache: "no-store",
      headers: { Accept: "application/json" }
    });
    const data = await parseResponseSafely(res);

    if (!res.ok) {
      throw new Error(data.error || "Gagal mengambil data produk dari database.");
    }

    const list = Array.isArray(data) ? data : (Array.isArray(data.products) ? data.products : []);
    productsCache = list.map(normalizeProduct);
    renderAll();
  }

  async function submitProductFormData(formData) {
    const res = await fetch(PRODUCT_ENDPOINT, {
      method: "POST",
      body: formData,
      headers: { Accept: "application/json" }
    });
    const data = await parseResponseSafely(res);

    if (!res.ok || data.error) {
      throw new Error(data.error || "Gagal menyimpan perubahan ke database.");
    }
    return data;
  }

  async function deleteProductOnServer(id) {
    const fd = new FormData();
    fd.append("action", "delete");
    fd.append("_method", "DELETE");
    fd.append("id", String(id));

    const res = await fetch(PRODUCT_ENDPOINT, {
      method: "POST",
      body: fd,
      headers: { Accept: "application/json" }
    });
    const data = await parseResponseSafely(res);

    if (!res.ok || data.error) {
      throw new Error(data.error || "Gagal menghapus produk dari database.");
    }
    return data;
  }

  // ==================== NAVIGATION ====================
  const viewConfig = {
    dashboard: {
      title: "Dashboard Overview",
      subtitle: "Ringkasan inventaris dan performa katalog RamStore"
    },
    products: {
      title: "Kelola Produk",
      subtitle: "Tambah, ubah, cari, dan hapus produk katalog RamStore"
    },
    users: {
      title: "Users",
      subtitle: "Informasi akun pengguna RamStore"
    },
    testimonials: {
      title: "Testimoni",
      subtitle: "Daftar testimoni pelanggan RamStore"
    }
  };

  function switchView(view) {
    currentView = Object.prototype.hasOwnProperty.call(viewConfig, view) ? view : "dashboard";
    const config = viewConfig[currentView];

    navItems.forEach((item) => {
      item.classList.toggle("active", item.dataset.view === currentView);
    });

    viewSections.forEach((section) => {
      section.classList.toggle("active", section.id === `view-${currentView}`);
    });

    topbarTitle.textContent = config.title;
    topbarSubtitle.textContent = config.subtitle;
    document.getElementById("btnGoToManage").style.display =
      currentView === "dashboard" ? "inline-flex" : "none";
    document.getElementById("btnQuickAdd").style.display =
      currentView === "dashboard" || currentView === "products" ? "inline-flex" : "none";

    if (window.location.hash !== `#${currentView}`) {
      history.replaceState(null, "", `#${currentView}`);
    }

    toggleSidebar(false);
    renderAll();
  }

  // ==================== DASHBOARD RENDER ====================
  function renderDashboard(products) {
    const totalProducts = products.length;
    const categoriesSet = new Set(products.map((p) => p.category).filter(Boolean));
    const totalStock = products.reduce((sum, p) => sum + (Number(p.stock) || 0), 0);
    const totalValue = products.reduce(
      (sum, p) => sum + (Number(p.price) || 0) * (Number(p.stock) || 0),
      0
    );
    const lowStockItems = products
      .filter((p) => (Number(p.stock) || 0) <= 5)
      .sort((a, b) => a.stock - b.stock);

    statTotalProducts.textContent = totalProducts;
    statTotalCategories.textContent = categoriesSet.size;
    statInventoryValue.textContent = formatRupiah(totalValue);
    statTotalStock.textContent = `Total ${totalStock.toLocaleString("id-ID")} unit stok`;
    statLowStock.textContent = lowStockItems.length;
    lowStockBadge.textContent = `${lowStockItems.length} item`;

    const counts = {};
    products.forEach((p) => {
      if (!p.category) return;
      counts[p.category] = (counts[p.category] || 0) + 1;
    });
    const sortedCategories = Object.entries(counts).sort((a, b) => b[1] - a[1]);

    if (sortedCategories.length === 0) {
      categoryBars.innerHTML = `<p class="stat-meta">Belum ada data kategori.</p>`;
    } else {
      categoryBars.innerHTML = sortedCategories
        .map(([cat, count]) => {
          const pct = totalProducts ? Math.round((count / totalProducts) * 100) : 0;
          return `
            <div class="cat-bar-row">
              <div class="cat-bar-top">
                <span>${escapeHtml(cat)}</span>
                <span>${count} produk (${pct}%)</span>
              </div>
              <div class="cat-bar-track">
                <div class="cat-bar-fill" style="width: ${pct}%"></div>
              </div>
            </div>
          `;
        })
        .join("");
    }

    if (lowStockItems.length === 0) {
      lowStockList.innerHTML = `
        <div class="mini-item">
          <div class="mini-item-left">
            <div>
              <strong>Semua stok aman</strong>
              <span>Tidak ada produk dengan stok &le; 5</span>
            </div>
          </div>
          <span class="badge badge-success">Aman</span>
        </div>
      `;
    } else {
      lowStockList.innerHTML = lowStockItems
        .slice(0, 5)
        .map((p) => {
          const st = getStockStatus(p.stock);
          return `
            <div class="mini-item">
              <div class="mini-item-left">
                <img src="${escapeHtml(p.img)}" alt="${escapeHtml(p.name)}" onerror="this.src='img/gambar1.jpeg'" />
                <div>
                  <strong>${escapeHtml(p.name)}</strong>
                  <span>${escapeHtml(p.category)} &bull; ${formatRupiah(p.price)}</span>
                </div>
              </div>
              <div class="action-group">
                <span class="badge ${st.cls}">Stok ${p.stock}</span>
                <button class="icon-btn edit" type="button" title="Update stok" data-action="edit" data-id="${p.id}">
                  <i class='bx bx-edit-alt'></i>
                </button>
              </div>
            </div>
          `;
        })
        .join("");
    }

    const recent = [...products].sort((a, b) => b.id - a.id).slice(0, 5);
    if (recent.length === 0) {
      recentProductsBody.innerHTML = `
        <tr><td colspan="5" style="text-align:center;color:#6b7280;padding:24px;">Belum ada produk di katalog.</td></tr>
      `;
    } else {
      recentProductsBody.innerHTML = recent
        .map((p) => {
          const st = getStockStatus(p.stock);
          return `
            <tr>
              <td>
                <div class="product-cell">
                  <img class="product-thumb" src="${escapeHtml(p.img)}" alt="${escapeHtml(p.name)}" onerror="this.src='img/gambar1.jpeg'" />
                  <div>
                    <span class="product-title-text">${escapeHtml(p.name)}</span>
                    <span class="product-desc-snippet">#${p.id}</span>
                  </div>
                </div>
              </td>
              <td><span class="cat-badge">${escapeHtml(p.category)}</span></td>
              <td class="price-text">${formatRupiah(p.price)}</td>
              <td><span class="badge ${st.cls}">${p.stock} unit</span></td>
              <td>
                <div class="action-group">
                  <button class="icon-btn edit" type="button" title="Edit" data-action="edit" data-id="${p.id}">
                    <i class='bx bx-edit-alt'></i>
                  </button>
                  <button class="icon-btn delete" type="button" title="Hapus" data-action="delete" data-id="${p.id}">
                    <i class='bx bx-trash'></i>
                  </button>
                </div>
              </td>
            </tr>
          `;
        })
        .join("");
    }
  }

  // ==================== KELOLA PRODUK RENDER ====================
  function populateCategoryControls(products) {
    const existingCats = new Set([
      ...CATEGORIES,
      ...products.map((p) => p.category).filter(Boolean)
    ]);
    const categories = Array.from(existingCats).sort();

    const prevSelect = categoryFilter.value;
    categoryFilter.innerHTML =
      `<option value="all">Semua Kategori</option>` +
      categories
        .map(
          (c) =>
            `<option value="${escapeHtml(c)}">${escapeHtml(
              c.charAt(0).toUpperCase() + c.slice(1)
            )}</option>`
        )
        .join("");
    categoryFilter.value =
      categories.includes(prevSelect) || prevSelect === "all" ? prevSelect : "all";

    filterPills.innerHTML =
      `<button class="pill-btn ${
        selectedCategory === "all" ? "active" : ""
      }" data-cat="all" type="button">Semua (${products.length})</button>` +
      categories
        .map((cat) => {
          const count = products.filter((p) => p.category === cat).length;
          return `<button class="pill-btn ${
            selectedCategory === cat ? "active" : ""
          }" data-cat="${escapeHtml(cat)}" type="button">${escapeHtml(cat)} (${count})</button>`;
        })
        .join("");
  }

  function getFilteredAndSortedProducts(products) {
    const q = searchQuery.trim().toLowerCase();
    let list = products.filter((p) => {
      const matchCat = selectedCategory === "all" || p.category === selectedCategory;
      if (!matchCat) return false;
      if (!q) return true;
      return (
        p.name.toLowerCase().includes(q) ||
        p.category.toLowerCase().includes(q) ||
        (p.description && p.description.toLowerCase().includes(q)) ||
        String(p.id).includes(q)
      );
    });

    list = [...list];
    switch (sortBy) {
      case "name-asc":
        list.sort((a, b) => a.name.localeCompare(b.name));
        break;
      case "price-asc":
        list.sort((a, b) => a.price - b.price);
        break;
      case "price-desc":
        list.sort((a, b) => b.price - a.price);
        break;
      case "stock-asc":
        list.sort((a, b) => a.stock - b.stock);
        break;
      case "newest":
      default:
        list.sort((a, b) => b.id - a.id);
        break;
    }
    return list;
  }

  function renderProductsTable(products) {
    populateCategoryControls(products);
    const filtered = getFilteredAndSortedProducts(products);

    tableResultCount.textContent = `Menampilkan ${filtered.length} dari ${products.length} produk`;

    if (filtered.length === 0) {
      crudTableBody.innerHTML = "";
      emptyState.style.display = "block";
      return;
    }

    emptyState.style.display = "none";
    crudTableBody.innerHTML = filtered
      .map((p) => {
        const st = getStockStatus(p.stock);
        return `
          <tr>
            <td><strong>#${p.id}</strong></td>
            <td>
              <div class="product-cell">
                <img class="product-thumb" src="${escapeHtml(p.img)}" alt="${escapeHtml(p.name)}" onerror="this.src='img/gambar1.jpeg'" />
                <div>
                  <span class="product-title-text">${escapeHtml(p.name)}</span>
                  <span class="product-desc-snippet">${escapeHtml(p.description || "Tidak ada deskripsi")}</span>
                </div>
              </div>
            </td>
            <td><span class="cat-badge">${escapeHtml(p.category)}</span></td>
            <td class="price-text">${formatRupiah(p.price)}</td>
            <td><strong>${p.stock}</strong> unit</td>
            <td><span class="badge ${st.cls}">${st.label}</span></td>
            <td class="text-right">
              <div class="action-group">
                <button class="icon-btn view" type="button" title="Detail" data-action="view" data-id="${p.id}">
                  <i class='bx bx-show'></i>
                </button>
                <button class="icon-btn edit" type="button" title="Edit" data-action="edit" data-id="${p.id}">
                  <i class='bx bx-edit-alt'></i>
                </button>
                <button class="icon-btn delete" type="button" title="Hapus" data-action="delete" data-id="${p.id}">
                  <i class='bx bx-trash'></i>
                </button>
              </div>
            </td>
          </tr>
        `;
      })
      .join("");
  }

  function renderAll() {
    sidebarProductCount.textContent = productsCache.length;
    renderDashboard(productsCache);
    renderProductsTable(productsCache);
  }

  // ==================== CRUD MODAL HANDLERS ====================
  function populateImagePresetOptions() {
    prodImgPreset.innerHTML =
      `<option value="">-- Pilih dari folder img/ --</option>` +
      AVAILABLE_IMAGES.map(
        (img) => `<option value="${escapeHtml(img.path)}">${escapeHtml(img.label)}</option>`
      ).join("");
  }

  function updateImagePreview(src, label) {
    const safeSrc = src && src.trim() ? src.trim() : "img/gambar1.jpeg";
    prodImgPreview.src = safeSrc;
    prodImgPreview.onerror = function () {
      this.onerror = null;
      this.src = "img/gambar1.jpeg";
    };
    previewNameText.textContent = label || "Preview Gambar Produk";
    previewPathText.textContent =
      safeSrc.startsWith("data:") || safeSrc.startsWith("blob:")
        ? "File gambar siap diunggah mandiri"
        : safeSrc;
  }

  function openCreateModal() {
    productModalTitle.textContent = "Tambah Produk Baru";
    productForm.reset();
    prodIdInput.value = "";
    prodImgFile.value = "";
    prodCategoryInput.value = "sepatu";
    prodStockInput.value = 10;
    prodImgInput.value = "";
    prodImgPreset.value = "";
    updateImagePreview("img/gambar1.jpeg", "Upload foto produk atau isi path");
    openModal(productModal);
    prodNameInput.focus();
  }

  function openEditModal(id) {
    const product = productsCache.find((p) => Number(p.id) === Number(id));
    if (!product) {
      showToast("Produk tidak ditemukan.", "danger");
      return;
    }
    productModalTitle.textContent = `Edit Produk #${product.id}`;
    prodIdInput.value = product.id;
    prodImgFile.value = "";
    prodNameInput.value = product.name;
    prodCategoryInput.value = product.category;
    prodPriceInput.value = product.price;
    prodStockInput.value = product.stock;
    prodImgInput.value = product.img;
    prodImgPreset.value = AVAILABLE_IMAGES.some((i) => i.path === product.img)
      ? product.img
      : "";
    prodDescInput.value = product.description || "";
    updateImagePreview(product.img, product.name);
    openModal(productModal);
    prodNameInput.focus();
  }

  function openDetailModal(id) {
    const product = productsCache.find((p) => Number(p.id) === Number(id));
    if (!product) return;
    activeDetailId = product.id;
    const st = getStockStatus(product.stock);

    detailModalBody.innerHTML = `
      <div class="detail-card">
        <div class="detail-top">
          <img src="${escapeHtml(product.img)}" alt="${escapeHtml(product.name)}" onerror="this.src='img/gambar1.jpeg'" />
          <div>
            <h3>${escapeHtml(product.name)}</h3>
            <span class="cat-badge">${escapeHtml(product.category)}</span>
            <span class="badge ${st.cls}" style="margin-left:6px;">${st.label}</span>
          </div>
        </div>
        <div class="detail-meta-grid">
          <div class="detail-meta-box">
            <span>ID Produk</span>
            <strong>#${product.id}</strong>
          </div>
          <div class="detail-meta-box">
            <span>Harga Satuan</span>
            <strong style="color:var(--main-color);">${formatRupiah(product.price)}</strong>
          </div>
          <div class="detail-meta-box">
            <span>Stok Tersedia</span>
            <strong>${product.stock} unit</strong>
          </div>
          <div class="detail-meta-box">
            <span>Total Nilai Stok</span>
            <strong>${formatRupiah(product.price * product.stock)}</strong>
          </div>
        </div>
        <div class="detail-desc">
          ${escapeHtml(product.description || "Belum ada deskripsi untuk produk ini.")}
        </div>
      </div>
    `;
    openModal(detailModal);
  }

  function openDeleteModal(id) {
    const product = productsCache.find((p) => Number(p.id) === Number(id));
    if (!product) return;
    pendingDeleteId = product.id;
    deleteConfirmText.textContent = `Hapus produk "${product.name}" (#${product.id})?`;
    openModal(deleteModal);
  }

  function openTestimonialEditModal(button) {
    testimonialEditId.value = button.dataset.id;
    testimonialEditTitle.textContent = `Edit Testimoni #${button.dataset.id}`;
    testimonialEditName.value = button.dataset.name;
    testimonialEditCategory.value = button.dataset.category;
    testimonialEditRating.value = button.dataset.rating;
    testimonialEditMessage.value = button.dataset.message;
    openModal(testimonialEditModal);
    testimonialEditName.focus();
  }

  function openTestimonialDeleteModal(button) {
    testimonialDeleteId.value = button.dataset.id;
    testimonialDeleteText.textContent =
      `Hapus testimoni dari "${button.dataset.name}" (#${button.dataset.id})?`;
    openModal(testimonialDeleteModal);
  }

  function openUserEditModal(button) {
    userEditId.value = button.dataset.id;
    userEditTitle.textContent = `Edit Akun #${button.dataset.id}`;
    userEditUsername.value = button.dataset.username;
    userEditEmail.value = button.dataset.email;
    userEditRole.value = button.dataset.role;
    openModal(userEditModal);
    userEditUsername.focus();
  }

  function openUserDeleteModal(button) {
    userDeleteId.value = button.dataset.id;
    userDeleteText.textContent =
      `Hapus akun "${button.dataset.username}" (#${button.dataset.id})?`;
    openModal(userDeleteModal);
  }

  // ==================== EVENT LISTENERS ====================
  menuToggle.addEventListener("click", () => toggleSidebar(true));
  sidebarClose.addEventListener("click", () => toggleSidebar(false));
  sidebarOverlay.addEventListener("click", () => toggleSidebar(false));

  navItems.forEach((btn) => {
    btn.addEventListener("click", () => switchView(btn.dataset.view));
  });

  document.getElementById("btnGoToManage").addEventListener("click", () => switchView("products"));
  document.getElementById("dashViewProductsBtn").addEventListener("click", () => switchView("products"));

  document.getElementById("btnQuickAdd").addEventListener("click", openCreateModal);
  document.getElementById("dashAddProductBtn").addEventListener("click", openCreateModal);
  document.getElementById("btnAddProduct").addEventListener("click", openCreateModal);
  document.getElementById("emptyAddBtn").addEventListener("click", openCreateModal);

  searchInput.addEventListener("input", (e) => {
    searchQuery = e.target.value;
    clearSearchBtn.style.display = searchQuery ? "block" : "none";
    renderProductsTable(productsCache);
  });

  clearSearchBtn.addEventListener("click", () => {
    searchQuery = "";
    searchInput.value = "";
    clearSearchBtn.style.display = "none";
    renderProductsTable(productsCache);
  });

  categoryFilter.addEventListener("change", (e) => {
    selectedCategory = e.target.value;
    renderProductsTable(productsCache);
  });

  filterPills.addEventListener("click", (e) => {
    const pill = e.target.closest(".pill-btn");
    if (!pill) return;
    selectedCategory = pill.dataset.cat;
    categoryFilter.value = selectedCategory;
    renderProductsTable(productsCache);
  });

  sortSelect.addEventListener("change", (e) => {
    sortBy = e.target.value;
    renderProductsTable(productsCache);
  });

  document.addEventListener("click", (e) => {
    const actionBtn = e.target.closest("[data-action]");
    if (actionBtn) {
      const action = actionBtn.dataset.action;
      const id = actionBtn.dataset.id;
      if (action === "view") openDetailModal(id);
      if (action === "edit") openEditModal(id);
      if (action === "delete") openDeleteModal(id);
      if (action === "edit-testimonial") openTestimonialEditModal(actionBtn);
      if (action === "delete-testimonial") openTestimonialDeleteModal(actionBtn);
      if (action === "edit-user") openUserEditModal(actionBtn);
      if (action === "delete-user") openUserDeleteModal(actionBtn);
      return;
    }

    const closeBtn = e.target.closest("[data-close-modal]");
    if (closeBtn) {
      const modalId = closeBtn.dataset.closeModal;
      const targetModal = document.getElementById(modalId);
      if (targetModal) closeModal(targetModal);
    }
  });

  [
    productModal,
    detailModal,
    deleteModal,
    resetModal,
    userEditModal,
    userDeleteModal,
    testimonialEditModal,
    testimonialDeleteModal
  ].forEach((modal) => {
    modal.addEventListener("click", (e) => {
      if (e.target === modal) closeModal(modal);
    });
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      [
        productModal,
        detailModal,
        deleteModal,
        resetModal,
        userEditModal,
        userDeleteModal,
        testimonialEditModal,
        testimonialDeleteModal
      ].forEach((m) => closeModal(m));
    }
  });

  prodImgPreset.addEventListener("change", (e) => {
    if (e.target.value) {
      prodImgFile.value = "";
      prodImgInput.value = e.target.value;
      updateImagePreview(e.target.value, prodNameInput.value || "Preview Gambar");
    }
  });

  prodImgInput.addEventListener("input", (e) => {
    updateImagePreview(e.target.value, prodNameInput.value || "Preview Gambar");
  });

  prodImgFile.addEventListener("change", (e) => {
    const file = e.target.files && e.target.files[0];
    if (!file) return;

    if (file.size > 2 * 1024 * 1024) {
      showToast("Ukuran gambar maksimal 2MB.", "danger");
      e.target.value = "";
      return;
    }

    const reader = new FileReader();
    reader.onload = function (ev) {
      prodImgPreset.value = "";
      updateImagePreview(ev.target.result, file.name);
    };
    reader.readAsDataURL(file);
  });

  // Submit Create / Update ke produk.php dengan upload file mandiri
  productForm.addEventListener("submit", async (e) => {
    e.preventDefault();

    const id = prodIdInput.value.trim();
    const name = prodNameInput.value.trim();
    const category = prodCategoryInput.value.trim().toLowerCase();
    const price = Number(prodPriceInput.value);
    const stock = Number(prodStockInput.value);
    const hasUploadedFile = Boolean(prodImgFile.files && prodImgFile.files[0]);
    const manualImg = prodImgInput.value.trim();

    if (!name) {
      showToast("Nama produk wajib diisi.", "danger");
      return;
    }
    if (isNaN(price) || price < 0) {
      showToast("Harga produk tidak valid.", "danger");
      return;
    }
    if (isNaN(stock) || stock < 0) {
      showToast("Stok produk tidak valid.", "danger");
      return;
    }
    if (!id && !hasUploadedFile && !manualImg) {
      showToast("Silakan upload foto produk atau isi path/URL gambar.", "danger");
      return;
    }

    const formData = new FormData(productForm);
    formData.set("action", id ? "update" : "create");
    formData.set("name", name);
    formData.set("category", category);
    formData.set("price", String(price));
    formData.set("stock", String(stock));
    formData.set("description", prodDescInput.value.trim());
    if (id) {
      formData.set("id", id);
    }

    const originalBtnText = saveProductBtn.innerHTML;
    saveProductBtn.disabled = true;
    saveProductBtn.innerHTML = `<i class='bx bx-loader-alt bx-spin'></i> Menyimpan...`;

    try {
      await submitProductFormData(formData);
      closeModal(productModal);
      showToast(
        id
          ? `Produk "${name}" berhasil diperbarui di database.`
          : `Produk "${name}" berhasil ditambahkan ke database.`,
        "success"
      );
      await fetchProductsFromServer();
    } catch (err) {
      showToast(err.message, "danger");
    } finally {
      saveProductBtn.disabled = false;
      saveProductBtn.innerHTML = originalBtnText;
    }
  });

  detailEditBtn.addEventListener("click", () => {
    closeModal(detailModal);
    if (activeDetailId) openEditModal(activeDetailId);
  });

  confirmDeleteBtn.addEventListener("click", async () => {
    if (!pendingDeleteId) return;
    const targetId = pendingDeleteId;
    pendingDeleteId = null;

    confirmDeleteBtn.disabled = true;
    try {
      await deleteProductOnServer(targetId);
      closeModal(deleteModal);
      showToast("Produk berhasil dihapus dari database.", "info");
      await fetchProductsFromServer();
    } catch (err) {
      showToast(err.message, "danger");
    } finally {
      confirmDeleteBtn.disabled = false;
    }
  });

  document.getElementById("btnResetProducts").addEventListener("click", () => {
    openModal(resetModal);
  });

  confirmResetBtn.addEventListener("click", async () => {
    closeModal(resetModal);
    searchQuery = "";
    searchInput.value = "";
    clearSearchBtn.style.display = "none";
    selectedCategory = "all";
    sortBy = "newest";
    sortSelect.value = "newest";
    try {
      await fetchProductsFromServer();
      showToast("Data disinkronkan ulang dengan database.", "info");
    } catch (err) {
      showToast(err.message, "danger");
    }
  });

  // ==================== INIT ====================
  populateImagePresetOptions();
  const requestedView = window.location.hash.slice(1);
  const initialView = Object.prototype.hasOwnProperty.call(viewConfig, requestedView)
    ? requestedView
    : "dashboard";
  switchView(initialView);
  fetchProductsFromServer().catch((err) => {
    showToast(`Gagal memuat produk: ${err.message}`, "danger");
  });
})();