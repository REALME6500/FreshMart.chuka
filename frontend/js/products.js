// import { products, categories } from "./data.js";
import { addToCart } from "./cart.js";

let products = [];
let categories = [];

const container = document.getElementById("productsContainer");
const categoryList = document.getElementById("categoryList");
const pageTitle = document.getElementById("pageTitle");
const searchBar = document.querySelector(".search-bar");

export async function fetchAllData() {
    try {
        // If we are in /frontend/pages/, we need to go up two levels to reach /backend/
        // If we are in /frontend/, we need to go up one level
        const isInPages = window.location.pathname.includes('/pages/');
        const apiPath = isInPages ? '../../backend/api/get_products.php' : '../backend/api/get_products.php';

        const response = await fetch(apiPath);
        const data = await response.json();
        if (data.success) {
            products = data.products.map(p => ({
                ...p,
                stockStatus: p.stock_status // Map snake_case to camelCase
            }));
            categories = data.categories;
        }
    } catch (error) {
        console.error("Error fetching data:", error);
    }
}

export async function renderProducts(filterCategory = null, searchQuery = "") {
    if (products.length === 0) {
        await fetchAllData();
    }
    const urlParams = new URLSearchParams(window.location.search);

    // Determine the search query to use
    let activeSearchQuery = searchQuery;
    if (!activeSearchQuery && searchBar) {
        activeSearchQuery = searchBar.value;
    }

    // If there's a search param in URL and no manual search was provided, prioritize URL but update bar
    if (!searchQuery && urlParams.has('search')) {
        activeSearchQuery = urlParams.get('search');
        if (searchBar) searchBar.value = activeSearchQuery;
    }

    if (!container) return;

    container.innerHTML = "";

    // Determine which category to use
    const categoryFromUrl = urlParams.get('category');
    const activeCategory = filterCategory || categoryFromUrl || "all";

    // Update Page Title
    if (activeCategory === "all") {
        pageTitle.textContent = activeSearchQuery ? `Search Results for "${activeSearchQuery}"` : "All Products";
    } else {
        pageTitle.textContent = activeSearchQuery ? `${activeCategory} - Search: "${activeSearchQuery}"` : activeCategory;
    }

    // Filter products by category AND search query
    const filteredProducts = products.filter(p => {
        const category = categories.find(c => c.id === p.category_id);
        const matchesCategory = (activeCategory === "all" || (category && category.name === activeCategory));
        const matchesSearch = p.name.toLowerCase().includes(activeSearchQuery.toLowerCase());
        return matchesCategory && matchesSearch;
    });

    if (filteredProducts.length === 0) {
        container.innerHTML = "<p style='grid-column: 1/-1; text-align: center; padding: 20px;'>No products found.</p>";
        return;
    }

    const imageBasePath = window.location.pathname.includes('/pages/') ? '../assets/images/' : 'assets/images/';

    filteredProducts.forEach(product => {
        const card = document.createElement("div");
        card.classList.add("product-card");

        // Badge Logic
        let badgeHtml = "";
        if (product.badge) {
            const badgeClass = `badge-${product.badge.toLowerCase().replace(/\s+/g, '')}`;
            badgeHtml = `<span class="badge ${badgeClass}">${product.badge}</span>`;
        }

        // Price Logic
        const currentPriceHtml = `<span class="current-price">Ksh ${product.price}</span>`;

        // Stock Logic
        let stockClass = "stock-in";
        if (product.stockStatus === "Low Stock") stockClass = "stock-low";
        if (product.stockStatus === "Out of Stock") stockClass = "stock-out";
        const isOutOfStock = product.stockStatus === "Out of Stock";

        card.innerHTML = `
            ${badgeHtml}
            <div class="product-image-wrapper">
                <img src="${imageBasePath}${product.image}" alt="${product.name}" loading="lazy" onerror="this.src='https://via.placeholder.com/150'">
            </div>
            <h3>${product.name}</h3>
            <p class="product-unit">${product.unit || "per unit"}</p>
            <p class="product-description">${product.description || "No description available."}</p>
            <div class="product-price-row">
                ${currentPriceHtml}
            </div>
            <div class="stock-status ${stockClass}">${product.stockStatus}</div>
            <div class="add-btn-wrapper">
                <button class="btn-add" ${isOutOfStock ? "disabled" : ""}>
                    <span class="plus-icon">+</span>
                    <span>${isOutOfStock ? "Out of Stock" : "Add to Cart"}</span>
                </button>
            </div>
        `;

        const btn = card.querySelector("button");
        if (!isOutOfStock) {
            btn.addEventListener("click", () => addToCart(product));
        }

        container.appendChild(card);
    });

    renderCategories(activeCategory);
}

// Add Search Listener
if (searchBar) {
    searchBar.addEventListener("input", (e) => {
        const urlParams = new URLSearchParams(window.location.search);
        const currentCategory = urlParams.get('category') || "all";

        // If on products page, filter live
        if (container) {
            renderProducts(currentCategory, e.target.value);
        }
    });

    searchBar.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
            const query = searchBar.value.trim();
            const isProductsPage = window.location.pathname.includes("shop.html");

            if (isProductsPage) {
                // Update URL search param on Enter
                const urlParams = new URLSearchParams(window.location.search);
                if (query) {
                    urlParams.set('search', query);
                } else {
                    urlParams.delete('search');
                }
                const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?' + urlParams.toString();
                window.history.pushState({ path: newUrl }, '', newUrl);

                const currentCategory = urlParams.get('category') || "all";
                renderProducts(currentCategory, query);
            } else {
                // Redirect to shop page
                const targetPage = window.location.pathname.includes('/pages/') ? 'shop.html' : 'pages/shop.html';
                window.location.href = `${targetPage}?search=${encodeURIComponent(query)}`;
            }
        }
    });
}

function renderCategories(activeCategory) {
    if (!categoryList) return;

    categoryList.innerHTML = `
        <li data-category="all" style="padding: 8px 12px; cursor: pointer; border-radius: 4px; background: ${activeCategory === 'all' ? '#27ae60' : '#f4f4f4'}; color: ${activeCategory === 'all' ? '#fff' : '#333'}; margin-bottom: 5px;">All Products</li>
    `;

    categories.forEach(cat => {
        const isActive = cat.name === activeCategory;
        const li = document.createElement("li");
        li.textContent = cat.name;
        li.dataset.category = cat.name;
        li.style.padding = "8px 12px";
        li.style.cursor = "pointer";
        li.style.borderRadius = "4px";
        li.style.background = isActive ? "#27ae60" : "#f4f4f4";
        li.style.color = isActive ? "#fff" : "#333";
        li.style.marginBottom = "5px";

        li.addEventListener("click", () => {
            // Update URL without refreshing
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('category', cat.name);
            const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?' + urlParams.toString();
            window.history.pushState({ path: newUrl }, '', newUrl);
            renderProducts(cat.name);
        });

        categoryList.appendChild(li);
    });

    // Add click listener for 'All Products'
    categoryList.querySelector('[data-category="all"]').addEventListener("click", () => {
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.delete('category');
        const searchPart = urlParams.toString() ? '?' + urlParams.toString() : '';
        const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + searchPart;
        window.history.pushState({ path: newUrl }, '', newUrl);
        renderProducts("all");
    });
}
