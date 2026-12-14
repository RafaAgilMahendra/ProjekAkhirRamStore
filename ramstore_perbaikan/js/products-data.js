/**
 * Shared Product Store for RamStore (localStorage backed)
 * Digunakan oleh admin.html (CRUD) dan produk.html (katalog publik).
 */
(function (global) {
    const STORAGE_KEY = 'ramstore_products_v1';

    const DEFAULT_PRODUCTS = [
        { id: 1, name: "Nike AirMax", category: "sepatu", price: 1500000, stock: 18, img: "img/gambar5.jpeg", description: "Sepatu lari dan lifestyle Nike AirMax dengan bantalan udara nyaman." },
        { id: 2, name: "Crewneck", category: "pakaian", price: 500000, stock: 24, img: "img/gambar10.jpeg", description: "Crewneck fleece premium yang hangat dan cocok untuk gaya kasual." },
        { id: 3, name: "Eiger", category: "tas", price: 750000, stock: 12, img: "img/gambar1.jpeg", description: "Tas outdoor Eiger tahan air dengan kompartemen luas." },
        { id: 4, name: "Casio G-Shock", category: "aksesoris", price: 1200000, stock: 9, img: "img/gambar7.jpeg", description: "Jam tangan tangguh tahan benturan dan tahan air." },
        { id: 5, name: "Topi Nike", category: "topi", price: 150000, stock: 30, img: "img/topinikeRemovebg.png", description: "Topi baseball Nike klasik dengan bahan breathable." },
        { id: 6, name: "Kacamata", category: "aksesoris", price: 850000, stock: 15, img: "img/gambar12.jpeg", description: "Kacamata hitam stylish dengan perlindungan UV400." },
        { id: 7, name: "Sabuk Kulit", category: "sabuk", price: 600000, stock: 20, img: "img/gambar9.jpeg", description: "Ikat pinggang kulit asli dengan buckle metal elegan." },
        { id: 8, name: "Celana Pendek", category: "celana", price: 150000, stock: 4, img: "img/gambar6.jpeg", description: "Celana pendek santai berbahan katun ringan." },
        { id: 9, name: "The Nort Face Jacket", category: "pakaian", price: 5000000, stock: 5, img: "img/tnfwomenRemovebg.png", description: "Jaket outdoor windproof dan waterproof untuk cuaca ekstrem." },
        { id: 10, name: "Adidas Samba", category: "sepatu", price: 2000000, stock: 11, img: "img/sepatu1Removebg.png", description: "Sneakers klasik Adidas Samba dengan sol gum ikonik." },
        { id: 11, name: "Polo t-shirt", category: "pakaian", price: 1200000, stock: 16, img: "img/gambar11.jpeg", description: "Kaos polo berkerah dengan bahan pique berkualitas tinggi." },
        { id: 12, name: "Sandal ellesse", category: "sepatu", price: 1500000, stock: 7, img: "img/gambar8.jpeg", description: "Sandal slip-on Ellesse nyaman untuk penggunaan harian." },
        { id: 13, name: "Topi Yankess", category: "topi", price: 950000, stock: 14, img: "img/gambar2.jpeg", description: "Topi New Era NY Yankees original dengan bordir presisi." },
        { id: 14, name: "Jam Eksklusif", category: "aksesoris", price: 1900000, stock: 3, img: "img/jamtangan1Removebg.png", description: "Jam tangan chronograph eksklusif dengan desain modern." }
    ];

    const AVAILABLE_IMAGES = [
        { label: "Nike AirMax (gambar5.jpeg)", path: "img/gambar5.jpeg" },
        { label: "Crewneck (gambar10.jpeg)", path: "img/gambar10.jpeg" },
        { label: "Tas Eiger (gambar1.jpeg)", path: "img/gambar1.jpeg" },
        { label: "Casio G-Shock (gambar7.jpeg)", path: "img/gambar7.jpeg" },
        { label: "Topi Nike (topinikeRemovebg.png)", path: "img/topinikeRemovebg.png" },
        { label: "Kacamata (gambar12.jpeg)", path: "img/gambar12.jpeg" },
        { label: "Sabuk Kulit (gambar9.jpeg)", path: "img/gambar9.jpeg" },
        { label: "Celana Pendek (gambar6.jpeg)", path: "img/gambar6.jpeg" },
        { label: "TNF Jacket (tnfwomenRemovebg.png)", path: "img/tnfwomenRemovebg.png" },
        { label: "Adidas Samba (sepatu1Removebg.png)", path: "img/sepatu1Removebg.png" },
        { label: "Polo T-Shirt (gambar11.jpeg)", path: "img/gambar11.jpeg" },
        { label: "Sandal Ellesse (gambar8.jpeg)", path: "img/gambar8.jpeg" },
        { label: "Topi Yankees (gambar2.jpeg)", path: "img/gambar2.jpeg" },
        { label: "Jam Eksklusif (jamtangan1Removebg.png)", path: "img/jamtangan1Removebg.png" },
        { label: "Hoodie Stussy (hoddiestussyRemovebg.png)", path: "img/hoddiestussyRemovebg.png" },
        { label: "Polo Hush Puppies (polo_t-shirtHushPuppinsRemovebg.png)", path: "img/polo_t-shirtHushPuppinsRemovebg.png" },
        { label: "Sepatu 4 (sepatu4Removebg.png)", path: "img/sepatu4Removebg.png" },
        { label: "Sepatu 8 (sepatu8Removebg.png)", path: "img/sepatu8Removebg.png" },
        { label: "Sepatu 9 (sepatu9Removebg.png)", path: "img/sepatu9Removebg.png" },
        { label: "Sepatu 10 (sepatu10Removebg.png)", path: "img/sepatu10Removebg.png" },
        { label: "Sepatu 11 (sepatu11Removebg.png)", path: "img/sepatu11Removebg.png" },
        { label: "Sabuk 1 (sabuk1Removebg.png)", path: "img/sabuk1Removebg.png" },
        { label: "Sabuk 2 (sabuk2Removebg.png)", path: "img/sabuk2Removebg.png" },
        { label: "Celana Jeans Pendek (celanajeanspendekRemovebg.png)", path: "img/celanajeanspendekRemovebg.png" }
    ];

    const CATEGORIES = ["sepatu", "pakaian", "tas", "aksesoris", "topi", "sabuk", "celana"];

    function cloneDefaults() {
        return DEFAULT_PRODUCTS.map(item => ({ ...item }));
    }

    function normalizeProduct(item, fallbackId) {
        return {
            id: Number(item.id) || fallbackId,
            name: String(item.name || "Produk Tanpa Nama").trim(),
            category: String(item.category || "aksesoris").toLowerCase().trim(),
            price: Math.max(0, Number(item.price) || 0),
            stock: item.stock !== undefined && item.stock !== null ? Math.max(0, Number(item.stock) || 0) : 10,
            img: String(item.img || "img/gambar1.jpeg").trim(),
            description: String(item.description || "").trim()
        };
    }

    function getAll() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) {
                const seed = cloneDefaults();
                saveAll(seed);
                return seed;
            }
            const parsed = JSON.parse(raw);
            if (!Array.isArray(parsed)) {
                const seed = cloneDefaults();
                saveAll(seed);
                return seed;
            }
            return parsed.map((item, idx) => normalizeProduct(item, idx + 1));
        } catch (err) {
            return cloneDefaults();
        }
    }

    function saveAll(products) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(products));
        } catch (err) {
            console.error("Gagal menyimpan ke localStorage:", err);
            throw err;
        }
        return products;
    }

    function add(data) {
        const products = getAll();
        const maxId = products.reduce((max, p) => Math.max(max, Number(p.id) || 0), 0);
        const newProduct = normalizeProduct({ ...data, id: maxId + 1 }, maxId + 1);
        products.unshift(newProduct);
        saveAll(products);
        return newProduct;
    }

    function update(id, data) {
        const products = getAll();
        const targetId = Number(id);
        const index = products.findIndex(p => Number(p.id) === targetId);
        if (index === -1) return null;
        const updated = normalizeProduct({ ...products[index], ...data, id: targetId }, targetId);
        products[index] = updated;
        saveAll(products);
        return updated;
    }

    function remove(id) {
        const products = getAll();
        const targetId = Number(id);
        const next = products.filter(p => Number(p.id) !== targetId);
        saveAll(next);
        return next.length !== products.length;
    }

    function reset() {
        const seed = cloneDefaults();
        saveAll(seed);
        return seed;
    }

    global.RamStoreProducts = {
        STORAGE_KEY,
        CATEGORIES,
        AVAILABLE_IMAGES,
        getAll,
        saveAll,
        add,
        update,
        remove,
        reset
    };
})(window);
