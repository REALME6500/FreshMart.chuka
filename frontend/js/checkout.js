import { getCart, clearCart } from "./cart.js";
import { showNotification } from "./notifications.js";

document.addEventListener("DOMContentLoaded", () => {
    // Check if user is logged in immediately
    const user = JSON.parse(localStorage.getItem("user")) || null;
    if (!user) {
        // Store current URL for redirect after login
        const currentUrl = window.location.href;
        localStorage.setItem("redirectAfterLogin", currentUrl);
        showNotification("Please sign in to complete your order.", "warning");
        setTimeout(() => { window.location.href = "login.html"; }, 1500);
        return;
    }

    updateSummary();
    setupCheckoutButtons();
    setupLocationListener();
});

function updateSummary() {
    const cart = getCart();
    const subtotalEl = document.getElementById("checkoutSubtotal");
    const totalEl = document.getElementById("checkoutTotal");
    const deliveryEl = document.getElementById("checkoutDelivery");
    const estimateEl = document.getElementById("deliveryEstimate");

    if (!subtotalEl || !totalEl) return;

    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const deliveryFee = totalItems === 1 ? 50 : 100;

    subtotalEl.textContent = `KES ${subtotal}`;
    if (deliveryEl) {
        deliveryEl.textContent = `KES ${deliveryFee}`;
    }
    if (estimateEl) {
        estimateEl.textContent = getDeliveryEstimate();
    }
    totalEl.textContent = `KES ${subtotal + deliveryFee}`;
}

function getDeliveryEstimate() {
    const locationSelect = document.getElementById("deliveryLocation");
    const selectedLocation = locationSelect ? locationSelect.value : "";

    if (!selectedLocation) {
        return "Select location";
    }

    // Define delivery estimates for each location
    const estimates = {
        "Ndagani": "2-4 hours",
        "Mungonii": "2-4 hours",
        "Low Lands": "3-5 hours",
        "Slaughter": "3-5 hours",
        "Marine": "4-6 hours",
        "Chuka Town": "1-2 hours",
        "Chuka General": "2-3 hours"
    };

    return estimates[selectedLocation] || "2-4 hours";
}

function setupCheckoutButtons() {
    const mpesaBtn = document.querySelector("#mpesa-box button");
    const bankBtn = document.querySelector("#bank-box button");

    if (mpesaBtn) {
        mpesaBtn.addEventListener("click", () => handleOrder("M-Pesa"));
    }
    if (bankBtn) {
        bankBtn.addEventListener("click", () => handleOrder("Bank Card"));
    }
}

function setupLocationListener() {
    const locationSelect = document.getElementById("deliveryLocation");
    if (locationSelect) {
        locationSelect.addEventListener("change", updateSummary);
    }
}

async function handleOrder(method) {
    const cart = getCart();
    if (cart.length === 0) {
        showNotification("Your cart is empty! Add some products first.", "warning");
        setTimeout(() => { window.location.href = "shop.html"; }, 1800);
        return;
    }

    // Check if user is logged in
    const user = JSON.parse(localStorage.getItem("user")) || null;
    if (!user) {
        // Store current URL for redirect after login
        const currentUrl = window.location.href;
        localStorage.setItem("redirectAfterLogin", currentUrl);
        showNotification("Please sign in to complete your order.", "warning");
        setTimeout(() => { window.location.href = "login.html"; }, 1500);
        return;
    }

    // collect delivery information and validate
    const fullNameEl = document.getElementById("deliveryName");
    const phoneEl = document.getElementById("deliveryPhone");
    const addressEl = document.getElementById("deliveryAddress");
    const locationEl = document.getElementById("deliveryLocation");
    const mpesaPhoneEl = document.getElementById("mpesaPhone");

    const fullName = fullNameEl ? fullNameEl.value.trim() : "";
    const phone = phoneEl ? phoneEl.value.trim() : "";
    const address = addressEl ? addressEl.value.trim() : "";
    const location = locationEl ? locationEl.value.trim() : "";
    const mpesaPhone = mpesaPhoneEl ? mpesaPhoneEl.value.trim() : "";

    if (!fullName || !phone || !address) {
        showNotification("Please fill in all delivery details before proceeding.", "warning");
        return;
    }

    // Validate M-Pesa phone if M-Pesa payment is selected
    if (method === 'M-Pesa' && !mpesaPhone) {
        showNotification("Please enter your M-Pesa phone number for payment.", "warning");
        mpesaPhoneEl.focus();
        return;
    }

    // Validate M-Pesa phone format
    if (method === 'M-Pesa' && mpesaPhone) {
        const phoneRegex = /^07\d{8}$|^01\d{8}$/;
        if (!phoneRegex.test(mpesaPhone.replace(/\s/g, ''))) {
            showNotification("Please enter a valid M-Pesa phone number (07XXXXXXXX or 01XXXXXXXX).", "warning");
            mpesaPhoneEl.focus();
            return;
        }
    }

    // --- LOADING STATE ---
    const btn = event?.target || document.activeElement;
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const deliveryFee = totalItems === 1 ? 50 : 100;
    const totalAmount = subtotal + deliveryFee;

    const orderData = {
        user_id: user.id,
        total_amount: totalAmount,
        payment_method: method,
        items: cart,
        delivery_name: fullName,
        delivery_phone: phone,
        delivery_address: address,
        delivery_location: location,
        mpesa_phone: mpesaPhone
    };

    try {
        const response = await fetch('../../backend/api/initiate_payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(orderData)
        });

        const text = await response.text();
        let result;
        try {
            result = JSON.parse(text);
        } catch (e) {
            console.error('Non-JSON response:', text);
            showNotification("Server error. Please try again.", "error");
            btn.disabled = false;
            btn.innerHTML = originalText;
            return;
        }

        if (result.success) {
            if (method === 'M-Pesa') {
                // Handle M-Pesa payment flow
                if (result.data.payment_status === 'pending') {
                    showNotification(`🎉 Order placed! Code: ${result.data.order_code}. ${result.data.payment_message}`, 'success', 10000);
                    btn.innerHTML = '<i class="fas fa-check"></i> STK Push Sent';

                    // Start polling for payment status
                    pollPaymentStatus(result.data.order_id, result.data.checkout_request_id);

                } else if (result.data.payment_status === 'failed') {
                    showNotification(`Order placed but payment failed: ${result.data.payment_message}`, "warning", 8000);
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            } else {
                // Handle other payment methods (bank card, etc.)
                showNotification(`🎉 Order placed! Code: ${result.data.order_code}. Check your email for confirmation.`, 'success', 8000);
                clearCart(true);
                setTimeout(() => {
                    const isInPages = window.location.pathname.includes('/pages/');
                    const redirectPath = isInPages ? "profile.html" : "pages/profile.html";
                    window.location.href = `${redirectPath}?tab=order-history`;
                }, 3000);
            }
        } else {
            showNotification("Order failed: " + result.message, "error");
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (error) {
        console.error("Checkout error:", error);
        showNotification("Connection error. Please try again.", "error");
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

/**
 * Poll payment status for M-Pesa transactions
 */
async function pollPaymentStatus(orderId, checkoutRequestId) {
    let attempts = 0;
    const maxAttempts = 30; // 5 minutes (30 * 10 seconds)
    const pollInterval = 10000; // 10 seconds

    const poll = async () => {
        attempts++;

        try {
            const response = await fetch(`../../backend/api/check_payment_status.php?order_id=${orderId}&checkout_request_id=${checkoutRequestId}`);
            const result = await response.json();

            if (result.success) {
                const status = result.data.status;

                if (status === 'Completed') {
                    showNotification("✅ Payment successful! Your order is being processed.", "success", 5000);
                    clearCart(true);
                    setTimeout(() => {
                        const isInPages = window.location.pathname.includes('/pages/');
                        const redirectPath = isInPages ? "profile.html" : "pages/profile.html";
                        window.location.href = `${redirectPath}?tab=order-history`;
                    }, 2000);
                    return;
                } else if (status === 'Failed') {
                    showNotification("❌ Payment failed. Please try again or contact support.", "error", 8000);
                    // Re-enable the payment button
                    const btn = document.querySelector("#mpesa-box button");
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = "Pay with M-Pesa";
                    }
                    return;
                }
            }

            // Continue polling if not completed and attempts remaining
            if (attempts < maxAttempts) {
                setTimeout(poll, pollInterval);
            } else {
                showNotification("Payment status check timed out. Please check your order status in profile.", "warning", 8000);
                // Re-enable the payment button
                const btn = document.querySelector("#mpesa-box button");
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = "Pay with M-Pesa";
                }
            }

        } catch (error) {
            console.error("Payment status check error:", error);
            if (attempts < maxAttempts) {
                setTimeout(poll, pollInterval);
            }
        }
    };

    // Start polling
    setTimeout(poll, pollInterval);
}
