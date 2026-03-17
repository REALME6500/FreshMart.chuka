import { renderProducts } from "./products.js";
import { updateCartCount, renderCart } from "./cart.js";

document.addEventListener("DOMContentLoaded", () => {
    // Basic page setup
    renderProducts();
    updateCartCount();
    renderCart();

    // Always update navbar, with built-in retry logic if elements aren't found
    updateNavbar();
});

/**
 * Updates the navigation bar with user information if logged in.
 */
function updateNavbar() {
    let user = null;
    try {
        const storedUser = localStorage.getItem("user");
        if (storedUser) {
            user = JSON.parse(storedUser);
            if (!user || (!user.first_name && !user.full_name)) {
                user = null;
            }
        }
    } catch (e) {
        user = null;
    }

    const navRight = document.querySelector(".nav-right");
    if (!navRight) return;

    if (user) {
        // Hide existing auth links
        const signInLink = navRight.querySelector(".signin-link");
        const signUpBtn = navRight.querySelector(".signup-btn");
        const signUpBtnOther = navRight.querySelector(".btn-signup") || navRight.querySelector(".btn-outline");

        if (signInLink) signInLink.style.display = "none";
        if (signUpBtn) signUpBtn.style.display = "none";
        if (signUpBtnOther) signUpBtnOther.style.display = "none";

        // Hide hero section signup button
        const heroSignup = document.querySelector('.hero-buttons .btn-outline');
        if (heroSignup) heroSignup.style.display = 'none';

        // Prepare paths
        const isInPages = window.location.pathname.includes('/pages/');
        const profilePath = isInPages ? 'profile.html' : 'pages/profile.html';

        // Cleanup existing added links to prevent duplicates
        const existingGreeting = navRight.querySelector(".user-greeting");
        if (existingGreeting) existingGreeting.remove();
        const existingAdminLink = navRight.querySelector(".admin-link");
        if (existingAdminLink) existingAdminLink.remove();

        // Add Admin Link if user is admin
        if (user.role === 'admin') {
            const adminLink = document.createElement("a");
            adminLink.href = isInPages ? "../admin.html" : "admin.html";
            adminLink.className = "nav-link admin-link";
            adminLink.innerHTML = '<i class="fas fa-user-shield"></i> Admin';
            adminLink.style.color = "#e67e22";
            adminLink.style.marginRight = "10px";
            navRight.prepend(adminLink);
        }

        const displayName = user.first_name || (user.full_name ? user.full_name.split(' ')[0] : "User");
        const profileLink = document.createElement("a");
        profileLink.href = profilePath;
        profileLink.className = "nav-link user-greeting";
        profileLink.textContent = `Hi, ${displayName}`;
        navRight.appendChild(profileLink);
    }
}
