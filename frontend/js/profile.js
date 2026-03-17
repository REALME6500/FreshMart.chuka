import { updateCartCount } from "./cart.js";
import { showNotification } from "./notifications.js";

document.addEventListener("DOMContentLoaded", () => {
    const user = JSON.parse(localStorage.getItem("user"));

    if (!user) {
        window.location.href = "login.html";
        return;
    }

    // Initialize sidebar and profile info
    document.getElementById("sidebarUserName").textContent = user.full_name;
    document.getElementById("sidebarUserEmail").textContent = user.email;
    document.getElementById("profileFirstName").value = user.first_name;
    document.getElementById("profileLastName").value = user.last_name;
    document.getElementById("profileEmail").value = user.email;

    // Admin Access Check
    const adminTab = document.getElementById("adminTab");
    if (user.role === 'admin' && adminTab) {
        adminTab.style.display = "flex";
        adminTab.addEventListener("click", () => {
            window.location.href = "../admin.html";
        });
    }

    // Tab Navigation Logic
    const profileTabs = document.querySelectorAll(".profile-nav li[data-tab]");
    const tabPanels = document.querySelectorAll(".tab-panel");

    profileTabs.forEach(tab => {
        tab.addEventListener("click", () => {
            const targetTab = tab.getAttribute("data-tab");
            switchTab(targetTab);
        });
    });

    function switchTab(targetTab) {
        profileTabs.forEach(t => {
            t.classList.remove("active");
            if (t.getAttribute("data-tab") === targetTab) t.classList.add("active");
        });

        tabPanels.forEach(panel => {
            panel.classList.remove("active");
            if (panel.id === targetTab) panel.classList.add("active");
        });

        if (targetTab === "order-history") {
            loadOrderHistory(user.id);
        } else if (targetTab === "notifications") {
            loadNotifications(user.id);
            markNotificationsRead(user.id);
        }
    }

    // Initial load for notifications badge
    checkNotifications(user.id);

    // Check URL parameters for initial tab
    const urlParams = new URLSearchParams(window.location.search);
    const initialTab = urlParams.get('tab');
    if (initialTab) {
        switchTab(initialTab);
    }
    
    async function checkNotifications(userId) {
        try {
            const response = await fetch(`../../backend/api/get_notifications.php?user_id=${userId}`);
            const result = await response.json();
            if (result.success) {
                const unreadCount = result.notifications.filter(n => n.is_read == 0).length;
                const badge = document.getElementById("notifCount");
                if (unreadCount > 0) {
                    badge.textContent = unreadCount;
                    badge.style.display = "inline-block";
                } else {
                    badge.style.display = "none";
                }
            }
        } catch (e) { console.error(e); }
    }

    async function loadNotifications(userId) {
        const notifList = document.getElementById("notifList");
        try {
            const response = await fetch(`../../backend/api/get_notifications.php?user_id=${userId}`);
            const result = await response.json();
            if (result.success) {
                if (result.notifications.length === 0) {
                    notifList.innerHTML = "<p>You have no notifications yet.</p>";
                    return;
                }

                notifList.innerHTML = result.notifications.map(n => `
                    <div class="notification-card ${n.is_read == 0 ? 'unread' : ''}">
                        <div class="notif-header">
                            <i class="fas ${n.title.toLowerCase().includes('reply') ? 'fa-reply' : 'fa-bell'}"></i>
                            <span class="notif-title">${n.title}</span>
                            <span class="notif-date">${new Date(n.created_at).toLocaleDateString()}</span>
                        </div>
                        <div class="notif-body">
                            <p>${n.message}</p>
                        </div>
                    </div>
                `).join('');
            }
        } catch (error) {
            console.error("Load Notifications Error:", error);
        }
    }

    async function markNotificationsRead(userId) {
        try {
            await fetch(`../../backend/api/mark_notifications_read.php?user_id=${userId}`);
            setTimeout(() => {
                const badge = document.getElementById("notifCount");
                if (badge) badge.style.display = "none";
            }, 3000);
        } catch (e) { console.error(e); }
    }

    // Handle Edit Profile Form
    const editProfileForm = document.getElementById("editProfileForm");
    editProfileForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        const updatedData = {
            id: user.id,
            first_name: document.getElementById("profileFirstName").value,
            last_name: document.getElementById("profileLastName").value,
            email: document.getElementById("profileEmail").value
        };

        try {
            const response = await fetch("../../backend/api/update_profile.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(updatedData)
            });
            const result = await response.json();
            if (result.success) {
                showNotification("Profile updated successfully!", "success");
                localStorage.setItem("user", JSON.stringify(result.user));
                window.location.reload();
            } else {
                showNotification(result.message, "error");
            }
        } catch (error) {
            console.error("Update Profile Error:", error);
            showNotification("Error updating profile. Please try again.", "error");
        }
    });

    // Logout Logic
    document.getElementById("logoutBtnTab").addEventListener("click", () => {
        localStorage.removeItem("user");
        window.location.href = "../index.html";
    });

    updateCartCount();
});

async function loadOrderHistory(userId) {
    const ordersList = document.getElementById("ordersList");
    try {
        const response = await fetch(`../../backend/api/get_user_orders.php?user_id=${userId}`);
        const result = await response.json();
        if (result.success) {
            if (result.orders.length === 0) {
                ordersList.innerHTML = "<p>No orders found yet. Start shopping!</p>";
                return;
            }

            ordersList.innerHTML = result.orders.map(order => {
                const createdAt = new Date(order.created_at).getTime();
                const now = new Date().getTime();
                const diffInMinutes = (now - createdAt) / (1000 * 60);
                const canCancel = diffInMinutes <= 15 && order.status === 'Pending';

                return `
                <div class="order-item-card">
                    <div>
                        <p class="order-id">Code: ${order.order_code}</p>
                        <p class="order-date">${new Date(order.created_at).toLocaleDateString()}</p>
                    </div>
                    <div>
                        <p class="order-total">Ksh ${order.total_amount}</p>
                        <p class="order-method">${order.payment_method}</p>
                    </div>
                    <div>
                        <span class="status-pill ${order.status.toLowerCase()}">${order.status}</span>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 5px;">
                        <button class="btn-link" onclick="window.viewOrderDetails('${order.order_code}')">View Details</button>
                        ${canCancel ? `<button class="btn-cancel" onclick="window.cancelOrder(${order.id})" style="color: #e74c3c; border: 1px solid #e74c3c; background: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 0.8rem; transition: background 0.3s; width: 100%;">Cancel Order</button>` : ''}
                    </div>
                </div>
            `;
            }).join('');
        }
    } catch (error) {
        console.error("Load Orders Error:", error);
    }
}



// Global function for modal
window.viewOrderDetails = async (code) => {
    try {
        const response = await fetch(`../../backend/api/track_order.php?order_code=${code}`);
        const result = await response.json();
        if (result.success) {
            const modal = document.getElementById("orderDetailModal");
            const modalBody = document.getElementById("modalBody");

            let itemsHtml = result.order.items.map(item => `
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #eee; padding: 10px 0;">
                    <span>${item.product_name} x ${item.quantity}</span>
                    <span>Ksh ${item.price * item.quantity}</span>
                </div>
            `).join('');

            modalBody.innerHTML = `
                <h2>Order Details</h2>
                <hr>
                <p><strong>Order Code:</strong> ${result.order.order_code}</p>
                <p><strong>Status:</strong> ${result.order.status}</p>
                <p><strong>Date:</strong> ${new Date(result.order.created_at).toLocaleString()}</p>
                <p><strong>Payment:</strong> ${result.order.payment_method}</p>
                <div style="margin: 20px 0;">
                    ${itemsHtml}
                </div>
                <div style="text-align: right; font-size: 1.2rem; font-weight: bold;">
                    Total: Ksh ${result.order.total_amount}
                </div>
            `;

            modal.style.display = "block";

            const closeBtn = document.querySelector(".close-modal");
            closeBtn.onclick = () => { modal.style.display = "none"; };
            window.onclick = (event) => {
                if (event.target == modal) { modal.style.display = "none"; }
            };
        }
    } catch (e) {
        console.error(e);
    }
};

// Global function to cancel order
window.cancelOrder = async (orderId) => {
    if (!confirm("Are you sure you want to cancel this order?")) return;

    const user = JSON.parse(localStorage.getItem("user"));
    if (!user) return;

    try {
        const response = await fetch("../../backend/api/cancel_order.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ order_id: orderId, user_id: user.id })
        });
        const result = await response.json();

        if (result.success) {
            showNotification(result.message, "success");
            loadOrderHistory(user.id);
        } else {
            showNotification(result.message, "error");
        }
    } catch (error) {
        console.error("Cancel Order Error:", error);
        showNotification("Error cancelling order. Please try again.", "error");
    }
};
