/* script.js - Ctrl Z Store
 * الصفحة الرئيسية: تحميل المنتجات، الكروت، الهيرو (الأكثر مبيعاً)، الفلترة، البحث، السلة.
 * المنتجات بتيجي من fetch_products.php، وكل الكروت بتتعمل من مكان واحد (productCardHTML).
 */

// الفئات الموجودة في الـ nav. أي منتج فئته مش هنا (أو من غير فئة) بيظهر تحت "Other".
const NAV_CATEGORIES = ['Laptops', 'Keyboards', 'Mouse', 'Headsets', 'Monitors', 'Storage'];

// كل المنتجات في الذاكرة عشان الفلترة والبحث من غير ما نرجع للسيرفر
let allProducts = [];

document.addEventListener('DOMContentLoaded', () => {
    loadProductsFromDB();
    updateCartCount();
    document.querySelector('.search button')?.addEventListener('click', searchProducts);
    document.querySelector('.search input')?.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') searchProducts();
    });
});

// ---------------------------------------------------------
// تحميل المنتجات
// ---------------------------------------------------------
async function loadProductsFromDB() {
    try {
        const response = await fetch('fetch_products.php');
        const data = await response.json();

        if (data.error) {
            console.error("Database Error:", data.error);
            return;
        }

        allProducts = data.map(p => ({
            id: Number(p.id),
            name: p.name,
            price: Number(p.price),
            category: p.category || '',
            img: p.img,
            stock: Number(p.stock),
            bestSeller: p.bestSeller == 1 || p.bestSeller === true
        }));

        displayProducts(allProducts);
        renderHero(allProducts);

    } catch (error) {
        console.error("Fetch Error:", error);
    }
}

// ---------------------------------------------------------
// عرض المنتجات
// ---------------------------------------------------------
function escapeHtml(text) {
    return String(text ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function formatPrice(price) {
    return price.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function stockText(stock) {
    return stock > 0 ? `${stock} in stock` : 'Out of stock';
}

// كارد المنتج (مكان واحد بس)
function productCardHTML(p) {
    const button = p.stock > 0
        ? `<button onclick="addCart(${p.id})">Add To Cart</button>`
        : `<button disabled style="background: #555; cursor: not-allowed; color: #aaa;">Out of Stock</button>`;

    return `
        <div class="product">
            <img src="${escapeHtml(p.img)}" alt="${escapeHtml(p.name)}">
            <h3>${escapeHtml(p.name)}</h3>
            <div class="price-row">
                <p>${formatPrice(p.price)} EGP</p>
                <span class="stock-info">${stockText(p.stock)}</span>
            </div>
            ${button}
        </div>`;
}

function displayProducts(products) {
    const container = document.querySelector('.products');
    if (!container) return;

    if (products.length === 0) {
        container.innerHTML = `<p style="text-align: center; width: 100%; color: #8b949e; grid-column: 1/-1; padding: 20px;">No products found.</p>`;
        return;
    }
    container.innerHTML = products.map(productCardHTML).join('');
}

// ---------------------------------------------------------
// الهيرو: كروت الأكثر مبيعاً (بتتحرك لتحت بالـ CSS)
// ---------------------------------------------------------
function heroCardHTML(p) {
    return `
        <div class="hero-card">
            <img src="${escapeHtml(p.img)}" alt="${escapeHtml(p.name)}">
            <div>
                <h4>${escapeHtml(p.name)}</h4>
                <span class="hero-price">${formatPrice(p.price)} EGP</span>
                <span class="stock-info"> · ${stockText(p.stock)}</span>
            </div>
        </div>`;
}

function renderHero(products) {
    const box = document.getElementById('hero-best');
    const track = document.getElementById('hero-track');
    if (!box || !track) return;

    const best = products.filter(p => p.bestSeller);
    box.classList.toggle('empty', best.length === 0);
    if (best.length === 0) return;

    // نكرر الكروت لحد ما تملا المساحة، وبعدين نضاعف القايمة عشان الحركة تلف من غير فجوة
    let list = best;
    while (list.length < 4) list = list.concat(best);
    const html = list.map(heroCardHTML).join('');
    track.innerHTML = html + html;
    track.style.setProperty('--hero-duration', (list.length * 4) + 's');
}

// ---------------------------------------------------------
// الفلترة والبحث
// ---------------------------------------------------------
function filterProducts(category) {
    let list = allProducts;
    if (category === 'Other') {
        list = allProducts.filter(p => !NAV_CATEGORIES.includes(p.category));
    } else if (category !== 'all') {
        list = allProducts.filter(p => p.category === category);
    }
    displayProducts(list);
}

function searchProducts() {
    const searchInput = document.querySelector('.search input');
    const heroSection = document.querySelector('.hero');
    if (!searchInput) return;

    const term = searchInput.value.toLowerCase().trim();

    // إخفاء الهيرو وقت البحث
    if (heroSection) heroSection.style.display = term.length > 0 ? 'none' : 'block';

    displayProducts(allProducts.filter(p =>
        p.name.toLowerCase().includes(term) || p.category.toLowerCase().includes(term)
    ));
}

// ---------------------------------------------------------
// السلة
// ---------------------------------------------------------
async function addCart(productId) {
    const product = allProducts.find(p => p.id == productId);
    if (!product) return;

    try {
        const response = await fetch('add_to_cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: productId })
        });
        const data = await response.json();

        if (data.status === 'success') {
            updateCartCount();
            Swal.fire({
                title: 'تمت الإضافة!',
                text: `${product.name} أضيف إلى السلة بنجاح`,
                icon: 'success',
                timer: 1500,
                showConfirmButton: false,
                background: '#1a1a1a',
                color: '#fff'
            });
        } else {
            // مثلاً: الكمية المتاحة في المخزن أقل من المطلوب
            Swal.fire({
                title: 'تنبيه',
                text: data.message,
                icon: 'warning',
                background: '#1a1a1a',
                color: '#fff',
                confirmButtonColor: '#00a8ff'
            });
        }
    } catch (error) {
        console.error("Cart Error:", error);
        Swal.fire({
            title: 'خطأ',
            text: 'حدثت مشكلة أثناء الإضافة للسلة',
            icon: 'error',
            background: '#1a1a1a',
            color: '#fff'
        });
    }
}

async function updateCartCount() {
    try {
        const response = await fetch('get_cart_count.php');
        const data = await response.json();
        const countElement = document.getElementById("cart-count");
        if (countElement) countElement.innerText = data.count || 0;
    } catch (error) {
        console.error("Error updating count:", error);
    }
}
