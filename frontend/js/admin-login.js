document.addEventListener("DOMContentLoaded", () => {
    const loginForm = document.getElementById("adminLoginForm");
    const loginAlert = document.getElementById("loginAlert");

    if (!loginForm) return;

    loginForm.addEventListener("submit", async (e) => {
        e.preventDefault();

        const email = document.getElementById("email").value;
        const password = document.getElementById("password").value;

        // Reset Alert
        loginAlert.style.display = "none";
        loginAlert.textContent = "";

        try {
            const response = await fetch("../backend/api/login.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({ email, password })
            });

            const data = await response.json();

            if (data.success) {
                const user = data.user;

                // CRITICAL: Check if user is an admin
                if (user.role === 'admin') {
                    // Save admin user info
                    localStorage.setItem("user", JSON.stringify(user));

                    // Redirect to Admin Dashboard
                    window.location.href = "admin.html";
                } else {
                    // Log out user for security if they were logged in as a normal user
                    localStorage.removeItem("user");
                    loginAlert.textContent = "Access Denied: Your account (" + user.email + ") does not have administrative privileges.";
                    loginAlert.style.display = "block";
                }
            } else {
                loginAlert.textContent = data.message || "Invalid credentials.";
                loginAlert.style.display = "block";
            }
        } catch (error) {
            console.error("Login error:", error);
            loginAlert.textContent = "An error occurred during login. Please try again.";
            loginAlert.style.display = "block";
        }
    });

    // Proactive check: If already logged in as admin, redirect to admin.html
    const user = JSON.parse(localStorage.getItem("user"));
    if (user && user.role === 'admin') {
        window.location.href = "admin.html";
    }
});

window.toggleAdminPasswordVisibility = function(id) {
    const input = document.getElementById(id);
    const icon = event.currentTarget.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
};
