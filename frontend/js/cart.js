import { showNotification } from './notifications.js';

let cart = [];
try {
    const storedCart = localStorage.getItem("cart");
    if (storedCart) {
        cart = JSON.parse(storedCart);
    }
} catch (e) {
    console.error("Error reading cart from localStorage:", e);
    cart = [];
}

export function addToCart(product) {
    const existingItem = cart.find(item => String(item.id) === String(product.id));

    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ ...product, quantity: 1 });
    }

    saveCart();
    updateCartCount();
    showNotification(`🛒 ${product.name} added to cart!`, 'success');
}

export function getCart() {
    return cart;
}

function saveCart() {
    localStorage.setItem("cart", JSON.stringify(cart));
}

export function updateCartCount() {
    const cartCount = document.querySelector(".cart-count") || document.getElementById("cartCount");
    if (!cartCount) return;

    const total = cart.reduce((sum, item) => sum + item.quantity, 0);
    cartCount.textContent = total;
}

export function renderCart() {
    const cartItemsContainer = document.getElementById("cartItems");
    const subtotalEl = document.getElementById("subtotal");
    const totalEl = document.getElementById("total");

    if (!cartItemsContainer) return;

    if (cart.length === 0) {
        cartItemsContainer.innerHTML = `
            <div class="empty-cart" style="text-align: center; padding: 50px;">
                <p>Your cart is empty.</p>
                <a href="shop.html" class="btn-primary">Start Shopping</a>
            </div>
        `;
        if (subtotalEl) subtotalEl.textContent = "KES 0";
        if (totalEl) totalEl.textContent = "KES 0";
        return;
    }

    cartItemsContainer.innerHTML = "";
    let subtotal = 0;

    const imageBasePath = window.location.pathname.includes('/pages/') ? '../assets/images/' : 'assets/images/';

    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        subtotal += itemTotal;

        const itemDiv = document.createElement("div");
        itemDiv.className = "cart-item";
        itemDiv.style.display = "flex";
        itemDiv.style.justifyContent = "space-between";
        itemDiv.style.alignItems = "center";
        itemDiv.style.padding = "15px";
        itemDiv.style.borderBottom = "1px solid #eee";
        itemDiv.style.marginBottom = "10px";

        itemDiv.innerHTML = `
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="${imageBasePath}${item.image}" alt="${item.name}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;" loading="lazy">
                <div>
                    <h4 style="margin: 0;">${item.name}</h4>
                    <p style="margin: 5px 0; color: #666;">KES ${item.price}</p>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 15px;">
                <div style="display: flex; align-items: center; gap: 10px; background: #f9f9f9; padding: 5px 10px; border-radius: 20px;">
                    <button class="qty-btn minus" data-id="${item.id}" ${item.quantity <= 1 ? 'disabled' : ''} style="border: none; background: none; cursor: pointer; font-weight: bold;">-</button>
                    <span>${item.quantity}</span>
                    <button class="qty-btn plus" data-id="${item.id}" style="border: none; background: none; cursor: pointer; font-weight: bold;">+</button>
                </div>
                <span style="font-weight: bold; min-width: 80px; text-align: right;">KES ${itemTotal}</span>
                <button class="remove-btn" data-id="${item.id}" style="border: none; background: none; color: #e74c3c; cursor: pointer; font-size: 1.2rem;">×</button>
            </div>
        `;

        cartItemsContainer.appendChild(itemDiv);
    });

    // Add event listeners for buttons
    cartItemsContainer.querySelectorAll('.plus').forEach(btn => {
        btn.addEventListener('click', () => updateQuantity(btn.dataset.id, 1));
    });

    cartItemsContainer.querySelectorAll('.minus').forEach(btn => {
        btn.addEventListener('click', () => updateQuantity(btn.dataset.id, -1));
    });

    cartItemsContainer.querySelectorAll('.remove-btn').forEach(btn => {
        btn.addEventListener('click', () => removeFromCart(btn.dataset.id));
    });

    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const deliveryFee = totalItems === 1 ? 50 : 100;
    if (subtotalEl) subtotalEl.textContent = `KES ${subtotal}`;
    if (totalEl) totalEl.textContent = `KES ${subtotal + deliveryFee}`;

    // Handle guest vs logged-in user checkout options
    updateCheckoutOptions();
}

function updateQuantity(productId, change) {
    const id = productId;
    const item = cart.find(i => String(i.id) === String(id));
    if (!item) return;

    // if decrementing and at minimum, do nothing (removal requires explicit button)
    if (change < 0 && item.quantity <= 1) {
        return;
    }

    item.quantity += change;

    saveCart();
    renderCart();
    updateCartCount();
}

function removeFromCart(productId) {
    // Find item before filtering to get its name
    const item = cart.find(i => String(i.id) === String(productId));
    const itemName = item ? item.name : "Product";

    // Show notification BEFORE filtering
    showNotification(`🗑️ ${itemName} removed from cart.`, 'warning');

    cart = cart.filter(item => String(item.id) !== String(productId));
    saveCart();
    renderCart();
    updateCartCount();
}

export function clearCart(silent = false) {
    cart = [];
    saveCart();
    updateCartCount();
    if (!silent) {
        showNotification('Cart cleared.', 'info');
    }
}

function updateCheckoutOptions() {
    const checkoutSection = document.getElementById("checkoutSection");
    const guestMessage = document.getElementById("guestMessage");
    const checkoutBtn = document.getElementById("checkoutBtn");

    if (!checkoutSection) return;

    // Check if user is logged in
    const user = JSON.parse(localStorage.getItem("user")) || null;

    if (user) {
        // User is logged in - show checkout button normally
        checkoutSection.style.display = "block";
        if (guestMessage) guestMessage.style.display = "none";

        // Remove any guest-specific listeners if they were added (optional, but good for consistency)
        if (checkoutBtn) {
            checkoutBtn.onclick = null;
        }
    } else {
        // Guest user - still show checkout button but intercept click
        checkoutSection.style.display = "block";
        if (guestMessage) guestMessage.style.display = "block";

        if (checkoutBtn) {
            checkoutBtn.onclick = (e) => {
                e.preventDefault();
                // Store the checkout URL for redirect after login
                const isInPages = window.location.pathname.includes('/pages/');
                const checkoutUrl = isInPages ? "checkout.html" : "pages/checkout.html";
                const absoluteCheckoutUrl = new URL(checkoutUrl, window.location.href).href;

                localStorage.setItem("redirectAfterLogin", absoluteCheckoutUrl);
                showNotification('Please sign in to complete your order.', 'warning');
                window.location.href = "login.html";
            };
        }

        // Also update the sign in link in guest message
        if (guestMessage) {
            const signInLink = guestMessage.querySelector("a");
            if (signInLink) {
                signInLink.onclick = (e) => {
                    const isInPages = window.location.pathname.includes('/pages/');
                    const checkoutUrl = isInPages ? "checkout.html" : "pages/checkout.html";
                    const absoluteCheckoutUrl = new URL(checkoutUrl, window.location.href).href;
                    localStorage.setItem("redirectAfterLogin", absoluteCheckoutUrl);
                };
            }
        }
    }
}
