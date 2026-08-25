/* script.js - Ctrl Z Store (Database Integrated Version) */

// متغير عام لتخزين المنتجات للفلترة والبحث بدون إعادة تحميل من السيرفر
let allProducts = [];

document.addEventListener('DOMContentLoaded', () => {
    // 1. جلب المنتجات فور تحميل الصفحة
    loadProductsFromDB();
    // 2. تحديث عداد السلة من الداتا بيز
    updateCartCount();
    // 3. ربط زر البحث
    document.querySelector('.search button')?.addEventListener('click', searchProducts);
    // 4. ربط البحث عند الضغط على Enter
    document.querySelector('.search input')?.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') searchProducts();
    });
});

// --- وظائف جلب البيانات من الـ Backend ---
async function loadProductsFromDB() {
    try {
        const response = await fetch('fetch_products.php');
        const data = await response.json();

        if (data.error) {
            console.error("Database Error:", data.error);
            return;
        }

        // تحويل البيانات واستلام الـ stock
        allProducts = data.map(p => ({
            id: Number(p.id),
            name: p.name,
            price: Number(p.price),
            category: p.category,
            img: p.img,
            stock: Number(p.stock) // اتأكد إنها بقت بتوصل هنا
        }));
        
        displayProducts(allProducts);

    } catch (error) {
        console.error("Fetch Error:", error);
    }
}

// --- وظائف العرض والواجهة ---
function displayProducts(products) {
    const productsContainer = document.querySelector('.products');
    if (!productsContainer) return;

    productsContainer.innerHTML = ''; 

    if (products.length === 0) {
        productsContainer.innerHTML = `<p style="text-align: center; width: 100%; color: #8b949e; grid-column: 1/-1; padding: 20px;">No products found.</p>`;
        return;
    }

    products.forEach(p => {
        const productCard = document.createElement('div');
        productCard.className = 'product'; // رجعنا للكلاس القديم اللي الـ CSS فاهمه

        const safeName = p.name ? p.name.replace(/'/g, "\\'") : "";
        
        // هنا حافظنا على منطق الاستوك اللي عملناه سوا
        const btnHTML = p.stock > 0 
            ? `<button onclick="addCart(${p.id}, '${safeName}', ${p.price})">Add To Cart</button>`
            : `<button disabled style="background: #555; cursor: not-allowed; color: #aaa;">Out of Stock</button>`;

        // الهيكل ده "كربون" من النسخة اللي كانت شغالة عادي
        productCard.innerHTML = `
            <img src="${p.img}" alt="${p.name}">
            <h3>${p.name}</h3>
            <p>${p.price} EGP</p>
            ${btnHTML}
        `;
        
        productsContainer.appendChild(productCard);
    });
}
// دالة الفلترة
function filterProducts(category) {
    if (category === 'all') {
        displayProducts(allProducts);
    } else {
        const filtered = allProducts.filter(p => p.category === category);
        displayProducts(filtered);
    }
}

// --- وظائف سلة المشتريات (Database Logic) ---

async function addCart(productId, productName, productPrice) {
    // 1. التأكد من وجود المنتج في البيانات المحملة (اختياري لزيادة الأمان)
    const productData = allProducts.find(p => p.id == productId);
    if (!productData) return;

    try {
        // 2. إرسال طلب الإضافة للسيرفر
        const response = await fetch('add_to_cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: productId })
        });

        const data = await response.json();

        if (data.status === 'success') {
            // تحديث عداد السلة
            updateCartCount();
            
            // تنبيه بالنجاح (SweetAlert)
            Swal.fire({
                title: 'تمت الإضافة!',
                text: `${productName} أضيف إلى السلة بنجاح`,
                icon: 'success',
                timer: 1500,
                showConfirmButton: false,
                background: '#1a1a1a',
                color: '#fff'
            });
        } else {
            // هنا الميزة الجديدة: لو الاستوك خلص، السيرفر هيبعت رسالة والـ JS هيعرضها هنا
            // الرسالة هتكون مثلاً: "عذراً، الكمية المتاحة في المخزن هي 2 فقط"
            Swal.fire({
                title: 'تنبيه',
                text: data.message, // الرسالة اللي جاية من add_to_cart.php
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
        
        if (countElement) {
            countElement.innerText = data.count || 0;
        }
    } catch (error) {
        console.error("Error updating count:", error);
    }
}

// دالة البحث
function searchProducts() {
    const searchInput = document.querySelector('.search input');
    const heroSection = document.querySelector('.hero'); // تحديد جزء الهيرو
    if (!searchInput) return;
    
    const searchTerm = searchInput.value.toLowerCase().trim();
    
    // --- الجزء الجديد لإخفاء الهيرو ---
    if (heroSection) {
        if (searchTerm.length > 0) {
            heroSection.style.display = 'none'; // إخفاء لو فيه كتابة
        } else {
            heroSection.style.display = 'block'; // إظهاره تاني لو السيرش فضا
        }
    }
    // ---------------------------------

    const filtered = allProducts.filter(p => {
        const name = p.name ? p.name.toLowerCase() : "";
        const cat = p.category ? p.category.toLowerCase() : "";
        return name.includes(searchTerm) || cat.includes(searchTerm);
    });
    
    displayProducts(filtered);
}