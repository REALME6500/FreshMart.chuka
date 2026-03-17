/**
 * Authentication JS for login and registration pages
 */

// Function to toggle password visibility
window.togglePasswordVisibility = function(inputId) {
    const passwordInput = document.getElementById(inputId);
    const icon = event.currentTarget.querySelector('i');
    
    if (passwordInput.type === "password") {
        passwordInput.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        passwordInput.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
};

document.addEventListener("DOMContentLoaded", () => {
    // Determine the page type from the pathname
    const isLoginPage = window.location.pathname.includes("login.html");
    const isRegisterPage = window.location.pathname.includes("register.html");

    // Select the form based on standard HTML tag (assumes one form per auth page)
    const authForm = document.querySelector("form");

    if (isLoginPage && authForm) {
        setupLogin(authForm);
    } else if (isRegisterPage && authForm) {
        setupRegister(authForm);
    }
});

/**
 * Handles login form submission
 * @param {HTMLFormElement} form 
 */
function setupLogin(form) {
    form.addEventListener("submit", async (e) => {
        e.preventDefault();

        // Get and sanitize values
        const emailInput = form.querySelector('input[type="email"]');
        const passwordInput = form.querySelector('input[type="password"]');
        const statusMsg = document.getElementById('statusMsg');
        const submitBtn = form.querySelector('button[type="submit"]');

        const email = emailInput ? emailInput.value.trim() : "";
        const password = passwordInput ? passwordInput.value : "";

        // Hide any previous messages
        statusMsg.style.display = 'none';

        if (!email || !password) {
            statusMsg.textContent = "Please enter both email and password.";
            statusMsg.style.display = 'block';
            statusMsg.style.backgroundColor = '#fee2e2';
            statusMsg.style.color = '#991b1b';
            statusMsg.style.border = '1px solid #fecaca';
            return;
        }

        // Disable button and show loading
        submitBtn.disabled = true;
        submitBtn.textContent = 'Signing In...';

        try {
            // Fetch relative to current page location (frontend/pages/login.html)
            const response = await fetch('../../backend/api/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ email, password })
            });

            const result = await response.json();

            if (result.success) {
                // Safely store user data
                try {
                    localStorage.setItem("user", JSON.stringify(result.user));
                } catch (lsError) {
                    console.error("Storage Error:", lsError);
                }

                // Check if there's a redirect URL stored (e.g., from checkout)
                const redirectUrl = localStorage.getItem("redirectAfterLogin");
                if (redirectUrl) {
                    localStorage.removeItem("redirectAfterLogin");
                    window.location.href = redirectUrl;
                    return;
                }

                if (result.user && result.user.role === 'admin') {
                    window.location.href = "../admin.html";
                } else {
                    window.location.href = "profile.html";
                }
            } else {
                // If not verified, redirect to verification page
                if (result.message && result.message.includes("verify your email") && result.email) {
                    statusMsg.textContent = result.message;
                    statusMsg.style.display = 'block';
                    statusMsg.style.backgroundColor = '#fef3c7';
                    statusMsg.style.color = '#92400e';
                    statusMsg.style.border = '1px solid #fcd34d';
                    setTimeout(() => {
                        window.location.href = `verify-email.html?email=${encodeURIComponent(result.email)}`;
                    }, 2000);
                } else {
                    statusMsg.textContent = result.message || "Invalid credentials.";
                    statusMsg.style.display = 'block';
                    statusMsg.style.backgroundColor = '#fee2e2';
                    statusMsg.style.color = '#991b1b';
                    statusMsg.style.border = '1px solid #fecaca';
                }
            }
        } catch (error) {
            console.error("Login Failure Details:", error);
            statusMsg.textContent = "An error occurred during login. Please check your connection or try another browser.";
            statusMsg.style.display = 'block';
            statusMsg.style.backgroundColor = '#fee2e2';
            statusMsg.style.color = '#991b1b';
            statusMsg.style.border = '1px solid #fecaca';
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Sign In';
        }
    });
}

/**
 * Handles registration form submission
 * @param {HTMLFormElement} form 
 */
function setupRegister(form) {
    form.addEventListener("submit", async (e) => {
        e.preventDefault();

        // Use name-based selection for clarity and robustness
        const first_name = form.querySelector('[name="first_name"]')?.value.trim();
        const last_name = form.querySelector('[name="last_name"]')?.value.trim();
        const email = form.querySelector('[name="email"]')?.value.trim();
        const password = form.querySelector('[name="password"]')?.value;
        const confirm_password = form.querySelector('[name="confirm_password"]')?.value;
        const statusMsg = document.getElementById('statusMsg');
        const submitBtn = form.querySelector('button[type="submit"]');

        // Hide any previous messages
        statusMsg.style.display = 'none';

        if (!first_name || !last_name || !email || !password) {
            statusMsg.textContent = "All fields are required.";
            statusMsg.style.display = 'block';
            statusMsg.style.backgroundColor = '#fee2e2';
            statusMsg.style.color = '#991b1b';
            statusMsg.style.border = '1px solid #fecaca';
            return;
        }

        if (password !== confirm_password) {
            statusMsg.textContent = "Passwords do not match.";
            statusMsg.style.display = 'block';
            statusMsg.style.backgroundColor = '#fee2e2';
            statusMsg.style.color = '#991b1b';
            statusMsg.style.border = '1px solid #fecaca';
            return;
        }

        // Disable button and show loading
        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating Account...';

        try {
            const response = await fetch('../../backend/api/register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ first_name, last_name, email, password, confirm_password })
            });

            const result = await response.json();

            statusMsg.textContent = result.message;
            statusMsg.style.display = 'block';
            statusMsg.style.backgroundColor = result.success ? '#dcfce7' : '#fee2e2';
            statusMsg.style.color = result.success ? '#166534' : '#991b1b';
            statusMsg.style.border = `1px solid ${result.success ? '#bbf7d0' : '#fecaca'}`;

            if (result.success) {
                // Redirect to verification page with email
                setTimeout(() => {
                    window.location.href = `verify-email.html?email=${encodeURIComponent(email)}`;
                }, 2000);
            }
        } catch (error) {
            console.error("Registration Failure Details:", error);
            statusMsg.textContent = "An error occurred during registration. Please try again.";
            statusMsg.style.display = 'block';
            statusMsg.style.backgroundColor = '#fee2e2';
            statusMsg.style.color = '#991b1b';
            statusMsg.style.border = '1px solid #fecaca';
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create Account';
        }
    });
}
