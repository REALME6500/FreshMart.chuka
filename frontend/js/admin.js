import { showNotification } from './notifications.js';

document.addEventListener("DOMContentLoaded", () => {
    // 1. Auth Guard - Only admins allowed
    const user = JSON.parse(localStorage.getItem("user"));

    if (!user) {
        window.location.href = "admin-login.html";
        return;
    }

    if (user.role !== 'admin') {
        showNotification(`Access Denied: ${user.email} does not have admin privileges. If recently promoted, please logout and login again.`, 'error', 6000);
        setTimeout(() => { window.location.href = "admin-login.html"; }, 2000);
        return;
    }

    // Initialize Admin Info
    document.getElementById("adminNameDisplay").textContent = `${user.first_name} ${user.last_name}`;
    const avatar = document.querySelector(".admin-avatar");
    if (avatar) avatar.textContent = user.first_name.charAt(0) + user.last_name.charAt(0);

    // 2. Navigation Logic
    const navItems = document.querySelectorAll(".sidebar-nav li");
    const sections = document.querySelectorAll(".content-section");
    const sectionTitle = document.getElementById("sectionTitle");

    function switchSection(targetId) {
        // Update Sidebar
        navItems.forEach(item => {
            item.classList.remove("active");
            if (item.getAttribute("data-section") === targetId) {
                item.classList.add("active");
            }
        });

        // Update Content
        sections.forEach(section => {
            section.classList.remove("active");
            if (section.id === `section-${targetId}`) {
                section.classList.add("active");
            }
        });

        // Update Title
        const capitalized = targetId.charAt(0).toUpperCase() + targetId.slice(1);
        sectionTitle.textContent = targetId === 'dashboard' ? 'Dashboard Overview' : `${capitalized} Management`;

        // Load targeted data
        loadSectionData(targetId);
    }

    navItems.forEach(item => {
        item.addEventListener("click", (e) => {
            const targetId = item.getAttribute("data-section");
            if (targetId) {
                e.preventDefault();
                switchSection(targetId);
            }
        });
    });

    // Make switchSection globally accessible for "View All" buttons
    window.app = { switchSection };

    // 3. Data Loading Hub
    async function loadSectionData(section) {
        switch (section) {
            case 'dashboard':
                loadDashboardStats();
                break;
            case 'products':
                loadAdminProducts();
                break;
            case 'orders':
                loadAllOrders();
                break;
            case 'users':
                loadAllUsers();
                break;
            case 'categories':
                loadAdminCategories();
                break;
            case 'messages':
                loadAllMessages();
                break;
        }
    }

    // Initial Load
    loadSectionData('dashboard');

    // 4. API Fetch Functions
    let categoriesList = [];

    async function loadDashboardStats() {
        try {
            const response = await fetch('../backend/api/admin_stats.php');
            const result = await response.json();
            if (result.success) {
                document.getElementById("statSales").textContent = `KES ${result.stats.total_sales || 0}`;
                document.getElementById("statOrders").textContent = result.stats.total_orders;
                document.getElementById("statProducts").textContent = result.stats.total_products;
                document.getElementById("statUsers").textContent = result.stats.total_users;
                if (document.getElementById("statCategories")) {
                    document.getElementById("statCategories").textContent = result.stats.total_categories;
                }
                if (document.getElementById("statLowStock")) {
                    document.getElementById("statLowStock").textContent = result.stats.low_stock;
                }
                if (document.getElementById("statMessages")) {
                    document.getElementById("statMessages").textContent = result.stats.total_messages;
                    const msgCard = document.getElementById("msgStatCard");
                    if (msgCard) {
                        if (result.stats.total_messages > 0) {
                            msgCard.classList.add("pulse-alert");
                            msgCard.style.borderLeft = "4px solid #e74c3c";
                        } else {
                            msgCard.classList.remove("pulse-alert");
                            msgCard.style.borderLeft = "4px solid #f39c12";
                        }
                    }
                }

                // Initialize or Update Charts
                updateCharts(result.analytics);
            }
        } catch (e) {
            console.error("Error loading stats:", e);
        }
    }

    let charts = {};

    function updateCharts(data) {
        if (!window.Chart) return;

        // 1. Sales Chart (Line)
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        if (charts.sales) charts.sales.destroy();
        charts.sales = new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: data.weekly_sales.map(s => s.date),
                datasets: [{
                    label: 'Revenue (KES)',
                    data: data.weekly_sales.map(s => s.total),
                    borderColor: '#2ecc71',
                    backgroundColor: 'rgba(46, 204, 113, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });

        // 2. Status Chart (Doughnut)
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        if (charts.status) charts.status.destroy();
        charts.status = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: data.status_dist.map(s => s.status),
                datasets: [{
                    data: data.status_dist.map(s => s.count),
                    backgroundColor: ['#f1c40f', '#3498db', '#9b59b6', '#2ecc71', '#e74c3c'],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        // 3. Products Chart (Horizontal Bar)
        const prodCtx = document.getElementById('productsChart').getContext('2d');
        if (charts.products) charts.products.destroy();
        charts.products = new Chart(prodCtx, {
            type: 'bar',
            data: {
                labels: data.top_products.map(p => p.product_name),
                datasets: [{
                    label: 'Units Sold',
                    data: data.top_products.map(p => p.total_qty),
                    backgroundColor: '#34495e',
                    borderRadius: 8
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true } }
            }
        });

        // 4. Low Stock List Table
        const lowStockTableBody = document.getElementById('lowStockItemsDetail');
        if (lowStockTableBody && data.low_stock_list) {
            if (data.low_stock_list.length === 0) {
                lowStockTableBody.innerHTML = `<tr><td colspan="3" style="text-align: center; padding: 20px; color: var(--admin-text-sub);">All stock levels are healthy!</td></tr>`;
            } else {
                lowStockTableBody.innerHTML = data.low_stock_list.map(p => `
                    <tr>
                        <td><strong>${p.name}</strong></td>
                        <td><span class="stock-remaining">${p.stock} units left</span></td>
                        <td><span class="status-badge badge-danger">${p.stock === 0 ? 'OUT OF STOCK' : 'LOW STOCK'}</span></td>
                    </tr>
                `).join('');
            }
        }
    }

    async function loadAdminCategories() {
        const list = document.getElementById("adminCategoriesList");
        try {
            const response = await fetch('../backend/api/get_products.php'); // Re-using this as it returns categories
            const result = await response.json();
            if (result.success) {
                categoriesList = result.categories;
                if (list) {
                    list.innerHTML = categoriesList.map(c => `
                        <tr>
                            <td>#${c.id}</td>
                            <td><strong>${c.name}</strong></td>
                            <td>
                                <button class="btn-link" style="color: var(--primary)" onclick="editCategory(${c.id}, '${c.name.replace(/'/g, "\\'")}')">Edit</button>
                                <button class="btn-link" style="color: #ef4444; margin-left: 10px;" onclick="deleteCategory(${c.id})">Delete</button>
                            </td>
                        </tr>
                    `).join('');
                }

                // Populate category dropdown in modal
                const dropdown = document.getElementById("prodCategory");
                if (dropdown) {
                    dropdown.innerHTML = '<option value="">Select Category</option>' +
                        categoriesList.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
                }
            }
        } catch (e) {
            console.error("Error loading categories:", e);
        }
    }

    let productsData = []; // Store products for easy editing

    async function loadAdminProducts() {
        try {
            const response = await fetch('../backend/api/get_products.php');
            const result = await response.json();
            if (result.success) {
                productsData = result.products;
                if (result.categories) categoriesList = result.categories;
                renderAdminProducts(productsData);
            }
        } catch (e) {
            console.error(e);
        }
    }

    function renderAdminProducts(data) {
        const list = document.getElementById("adminProductsList");
        if (!list) return;

        // Map category IDs to names
        const categoryMap = {};
        categoriesList.forEach(c => {
            categoryMap[c.id] = c.name;
        });

        if (data.length === 0) {
            list.innerHTML = `<tr><td colspan="6" style="text-align: center; padding: 30px; color: var(--admin-text-sub);">No products found matching your search.</td></tr>`;
            return;
        }

        list.innerHTML = data.map(p => `
            <tr>
                <td><img src="assets/images/${p.image}" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;" loading="lazy" onerror="this.src='https://via.placeholder.com/40'"></td>
                <td><strong>${p.name}</strong></td>
                <td><span class="status-badge badge-info">${categoryMap[p.category_id] || p.category_id}</span></td>
                <td>KES ${p.price}</td>
                <td>${p.stock}</td>
                <td><span class="status-badge" style="background: #f1f5f9; color: #475569;">${p.badge || '-'}</span></td>
                <td>
                    <button class="btn-link" style="color: var(--primary)" onclick="editProduct(${p.id})">Edit</button>
                    <button class="btn-link" style="color: #ef4444; margin-left: 10px;" onclick="deleteProduct(${p.id})">Delete</button>
                </td>
            </tr>
        `).join('');
    }

    // Add search listener
    const productSearchInput = document.getElementById("adminProductSearch");
    if (productSearchInput) {
        productSearchInput.addEventListener("input", (e) => {
            const query = e.target.value.toLowerCase().trim();
            const filtered = productsData.filter(p =>
                p.name.toLowerCase().includes(query) ||
                (p.description && p.description.toLowerCase().includes(query))
            );
            renderAdminProducts(filtered);
        });
    }

    // 5. Product Management Logic
    const productModal = document.getElementById("productModal");
    const btnAddProduct = document.getElementById("btnAddProduct");
    const btnCloseModal = document.getElementById("btnCloseModal");
    const btnCancelModal = document.getElementById("btnCancelModal");
    const productForm = document.getElementById("productForm");
    const prodImage = document.getElementById("prodImage");
    const imagePreview = document.getElementById("imagePreview");
    const modalTitle = document.getElementById("modalTitle");

    if (btnAddProduct) {
        btnAddProduct.addEventListener("click", () => {
            productForm.reset();
            document.getElementById("prodId").value = "";
            modalTitle.textContent = "Add New Product";
            prodImage.required = true;
            imagePreview.innerHTML = '';
            imagePreview.classList.add('empty');
            productModal.classList.add("active");
            loadAdminCategories();
        });
    }

    window.editProduct = function (id) {
        const p = productsData.find(item => item.id == id);
        if (!p) return;

        productForm.reset();
        document.getElementById("prodId").value = p.id;
        document.getElementById("prodName").value = p.name;
        document.getElementById("prodCategory").value = p.category_id;
        document.getElementById("prodPrice").value = p.price;
        document.getElementById("prodUnit").value = p.unit;
        document.getElementById("prodStock").value = p.stock;
        document.getElementById("prodDescription").value = p.description;
        document.getElementById("prodBadge").value = p.badge;

        modalTitle.textContent = "Edit Product";
        prodImage.required = false; // Not required for edit
        imagePreview.innerHTML = `<img src="assets/images/${p.image}" alt="Preview">`;
        imagePreview.classList.remove('empty');

        productModal.classList.add("active");
    };

    window.deleteProduct = async function (id) {
        if (!confirm("Are you sure you want to delete this product?")) return;

        try {
            const response = await fetch('../backend/api/admin_delete_product.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            });
            const result = await response.json();
            if (result.success) {
                showNotification('Product deleted successfully.', 'success');
                loadAdminProducts();
                loadDashboardStats();
            } else {
                showNotification('Error: ' + result.message, 'error');
            }
        } catch (e) {
            console.error(e);
        }
    };

    function closeModal() {
        productModal.classList.remove("active");
    }

    if (btnCloseModal) btnCloseModal.addEventListener("click", closeModal);
    if (btnCancelModal) btnCancelModal.addEventListener("click", closeModal);

    if (prodImage) {
        prodImage.addEventListener("change", (e) => {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (re) => {
                    imagePreview.innerHTML = `<img src="${re.target.result}" alt="Preview">`;
                    imagePreview.classList.remove('empty');
                };
                reader.readAsDataURL(file);
            }
        });
    }

    if (productForm) {
        productForm.addEventListener("submit", async (e) => {
            e.preventDefault();
            const formData = new FormData(productForm);

            try {
                const response = await fetch('../backend/api/admin_save_product.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    showNotification(result.message, 'success');
                    closeModal();
                    loadAdminProducts();
                    loadDashboardStats();
                } else {
                    showNotification('Error: ' + result.message, 'error');
                }
            } catch (err) {
                console.error("Error saving product:", err);
                showNotification('An error occurred. Please try again.', 'error');
            }
        });
    }

    // 6. Category Management Logic
    const categoryModal = document.getElementById("categoryModal");
    const btnAddCategory = document.getElementById("btnAddCategory");
    const btnCloseCatModal = document.getElementById("btnCloseCatModal");
    const btnCancelCatModal = document.getElementById("btnCancelCatModal");
    const categoryForm = document.getElementById("categoryForm");
    const catModalTitle = document.getElementById("catModalTitle");

    if (btnAddCategory) {
        btnAddCategory.addEventListener("click", () => {
            categoryForm.reset();
            document.getElementById("catId").value = "";
            catModalTitle.textContent = "Add New Category";
            categoryModal.classList.add("active");
        });
    }

    window.editCategory = function (id, name) {
        categoryForm.reset();
        document.getElementById("catId").value = id;
        document.getElementById("catName").value = name;
        catModalTitle.textContent = "Edit Category";
        categoryModal.classList.add("active");
    };

    window.deleteCategory = async function (id) {
        if (!confirm("Are you sure? Deleting a category might affect products in it.")) return;

        try {
            const response = await fetch('../backend/api/admin_delete_category.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            });
            const result = await response.json();
            if (result.success) {
                showNotification('Category deleted successfully.', 'success');
                loadAdminCategories();
                loadDashboardStats();
            } else {
                showNotification('Error: ' + result.message, 'error');
            }
        } catch (e) {
            console.error(e);
        }
    };

    function closeCatModal() {
        categoryModal.classList.remove("active");
    }

    if (btnCloseCatModal) btnCloseCatModal.addEventListener("click", closeCatModal);
    if (btnCancelCatModal) btnCancelCatModal.addEventListener("click", closeCatModal);

    if (categoryForm) {
        categoryForm.addEventListener("submit", async (e) => {
            e.preventDefault();
            const id = document.getElementById("catId").value;
            const name = document.getElementById("catName").value;

            try {
                const response = await fetch('../backend/api/admin_save_category.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, name })
                });
                const result = await response.json();
                if (result.success) {
                    showNotification(result.message, 'success');
                    closeCatModal();
                    loadAdminCategories();
                    loadDashboardStats();
                } else {
                    showNotification('Error: ' + result.message, 'error');
                }
            } catch (e) {
                console.error(e);
            }
        });
    }

    async function loadAllOrders() {
        const list = document.getElementById("adminAllOrdersList");
        try {
            const response = await fetch('../backend/api/admin_orders.php');
            const result = await response.json();
            if (result.success) {
                list.innerHTML = result.orders.map(order => `
                    <tr>
                        <td><strong>${order.order_code}</strong></td>
                        <td>${order.delivery_name}</td>
                        <td><span style="font-size: 0.8rem; color: var(--admin-text-sub);">${order.delivery_address}</span></td>
                        <td>KES ${order.total_amount}</td>
                        <td>
                            <select class="status-selector" data-code="${order.order_code}">
                                <option value="Pending" ${order.status === 'Pending' ? 'selected' : ''}>Pending</option>
                                <option value="Processing" ${order.status === 'Processing' ? 'selected' : ''}>Processing</option>
                                <option value="Shipped" ${order.status === 'Shipped' ? 'selected' : ''}>Shipped</option>
                                <option value="Delivered" ${order.status === 'Delivered' ? 'selected' : ''}>Delivered</option>
                                <option value="Cancelled" ${order.status === 'Cancelled' ? 'selected' : ''}>Cancelled</option>
                            </select>
                        </td>
                        <td><button class="btn-link" onclick="viewOrderDetails('${order.order_code}')">Details</button></td>
                    </tr>
                `).join('');

                // Add event listeners for status changes
                list.querySelectorAll('.status-selector').forEach(select => {
                    select.addEventListener('change', async () => {
                        const code = select.getAttribute('data-code');
                        const status = select.value;
                        await updateOrderStatus(code, status);
                    });
                });
            }
        } catch (e) {
            console.error(e);
        }
    }

    const orderDetailsModal = document.getElementById("orderDetailsModal");

    window.viewOrderDetails = async function (orderCode) {
        try {
            const response = await fetch(`../backend/api/admin_order_details.php?order_code=${orderCode}`);
            const result = await response.json();

            if (result.success) {
                const { order, items } = result;

                document.getElementById("detOrderCode").textContent = `#${order.order_code}`;
                document.getElementById("detCustName").textContent = order.delivery_name;
                document.getElementById("detCustPhone").textContent = order.delivery_phone;
                document.getElementById("detPayMethod").textContent = order.payment_method;
                document.getElementById("detCustAddress").textContent = order.delivery_address;
                document.getElementById("detGrandTotal").textContent = `KES ${order.total_amount}`;

                const itemsBody = document.getElementById("detOrderItems");
                itemsBody.innerHTML = items.map(item => `
                    <tr>
                        <td>${item.product_name}</td>
                        <td><span class="status-badge badge-info">${item.category_name || 'N/A'}</span></td>
                        <td>KES ${item.price}</td>
                        <td>${item.quantity}</td>
                        <td>KES ${(item.price * item.quantity).toFixed(2)}</td>
                    </tr>
                `).join('');

                orderDetailsModal.classList.add("active");
            } else {
                showNotification('Error: ' + result.message, 'error');
            }
        } catch (e) {
            console.error(e);
            showNotification('Failed to load order details. Please try again.', 'error');
        }
    };

    const btnCloseOrderModal = document.getElementById("btnCloseOrderModal");
    const btnExitOrderModal = document.getElementById("btnExitOrderModal");

    if (btnCloseOrderModal) btnCloseOrderModal.onclick = () => orderDetailsModal.classList.remove("active");
    if (btnExitOrderModal) btnExitOrderModal.onclick = () => orderDetailsModal.classList.remove("active");

    async function updateOrderStatus(code, status) {
        try {
            const response = await fetch('../backend/api/update_order_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_code: code, status: status })
            });
            const result = await response.json();
            if (result.success) {
                showNotification('Order status updated successfully!', 'success');
            } else {
                showNotification('Error: ' + result.message, 'error');
            }
        } catch (e) {
            console.error("Status update error", e);
        }
    }

    async function loadAllUsers() {
        const list = document.getElementById("adminUsersList");
        try {
            const response = await fetch('../backend/api/admin_users.php');
            const result = await response.json();
            if (result.success) {
                list.innerHTML = result.users.map(u => `
                    <tr>
                        <td>#${u.id}</td>
                        <td><strong>${u.first_name} ${u.last_name}</strong></td>
                        <td>${u.email}</td>
                        <td>${new Date(u.created_at).toLocaleDateString()}</td>
                    </tr>
                `).join('');
            }
        } catch (e) {
            console.error(e);
        }
    }

    async function loadAllMessages() {
        const list = document.getElementById("adminMessagesList");
        if (!list) return;
        try {
            const response = await fetch('../backend/api/admin_messages.php');
            const result = await response.json();
            if (result.success) {
                if (result.messages.length === 0) {
                    list.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 30px; color: var(--admin-text-sub);">No messages from customers yet.</td></tr>`;
                    return;
                }
                list.innerHTML = result.messages.map(msg => `
                    <tr class="${msg.status === 'New' ? 'row-new' : ''}">
                        <td>${new Date(msg.created_at).toLocaleDateString()}</td>
                        <td>
                            <strong>${msg.name}</strong><br>
                            <span style="font-size: 0.8rem; color: var(--admin-text-sub);">${msg.email}</span>
                        </td>
                        <td>${msg.subject}</td>
                        <td>
                            <select class="status-selector-msg" data-id="${msg.id}">
                                <option value="New" ${msg.status === 'New' ? 'selected' : ''}>New</option>
                                <option value="Read" ${msg.status === 'Read' ? 'selected' : ''}>Read</option>
                                <option value="Replied" ${msg.status === 'Replied' ? 'selected' : ''}>Replied</option>
                            </select>
                        </td>
                        <td><button class="btn-link" onclick="viewMessageDetails(${msg.id})">View Content</button></td>
                    </tr>
                `).join('');

                // Add event listeners for status changes
                list.querySelectorAll('.status-selector-msg').forEach(select => {
                    select.addEventListener('change', async (e) => {
                        e.stopPropagation();
                        const id = select.getAttribute('data-id');
                        const status = select.value;
                        await updateMessageStatus(id, status);
                    });
                });
            }
        } catch (e) {
            console.error("Error loading messages:", e);
        }
    }

    const messageModal = document.getElementById("messageModal");
    const btnCloseMsgModal = document.getElementById("btnCloseMsgModal");
    const btnExitMsgModal = document.getElementById("btnExitMsgModal");

    if (btnCloseMsgModal) btnCloseMsgModal.onclick = () => messageModal.classList.remove("active");
    if (btnExitMsgModal) btnExitMsgModal.onclick = () => messageModal.classList.remove("active");

    window.viewMessageDetails = async function (id) {
        try {
            const response = await fetch(`../backend/api/admin_message_details.php?id=${id}`);
            const result = await response.json();

            if (result.success) {
                const msg = result.message;
                document.getElementById("msgFrom").textContent = msg.name;
                document.getElementById("msgEmail").textContent = msg.email;
                document.getElementById("msgPhone").textContent = msg.phone || 'N/A';
                document.getElementById("msgDate").textContent = new Date(msg.created_at).toLocaleString();
                document.getElementById("msgSubject").textContent = msg.subject;
                document.getElementById("msgText").textContent = msg.message;
                
                // Set the current message ID on the send button
                const sendBtn = document.getElementById("btnSendReply");
                if (sendBtn) sendBtn.setAttribute("data-msg-id", id);
                
                // Clear previous reply text
                const replyTextarea = document.getElementById("replyText");
                if (replyTextarea) replyTextarea.value = "";

                messageModal.classList.add("active");
                
                // If it was new, reload stats/list to reflect read status
                if (result.message.status === 'Read') {
                    loadDashboardStats();
                    if (document.getElementById("section-messages").classList.contains("active")) {
                        loadAllMessages();
                    }
                }
            } else {
                showNotification('Error: ' + result.message, 'error');
            }
        } catch (e) {
            console.error(e);
            showNotification('Failed to load message details.', 'error');
        }
    };

    const btnSendReply = document.getElementById("btnSendReply");
    if (btnSendReply) {
        btnSendReply.addEventListener("click", async () => {
            const messageId = btnSendReply.getAttribute("data-msg-id");
            const replyText = document.getElementById("replyText").value.trim();

            if (!replyText) {
                showNotification("Please type a reply message first.", "warning");
                return;
            }

            btnSendReply.disabled = true;
            btnSendReply.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';

            try {
                const response = await fetch('../backend/api/admin_reply_message.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message_id: messageId, reply_text: replyText })
                });
                const result = await response.json();

                if (result.success) {
                    showNotification(result.message, 'success');
                    messageModal.classList.remove("active");
                    loadAllMessages();
                } else {
                    showNotification(result.message, 'error');
                }
            } catch (err) {
                console.error("Reply error:", err);
                showNotification("Failed to send reply. Check console.", "error");
            } finally {
                btnSendReply.disabled = false;
                btnSendReply.innerHTML = '<i class="fas fa-paper-plane"></i> Send Reply';
            }
        });
    }

    async function updateMessageStatus(id, status) {
        try {
            const response = await fetch('../backend/api/update_message_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, status })
            });
            const result = await response.json();
            if (result.success) {
                showNotification('Message status updated.', 'success');
                loadDashboardStats();
                loadAllMessages();
            } else {
                showNotification('Error: ' + result.message, 'error');
            }
        } catch (e) {
            console.error("Status update error", e);
        }
    }

    function getStatusClass(status) {
        switch (status.toLowerCase()) {
            case 'pending': return 'warning';
            case 'delivered': return 'success';
            case 'cancelled': return 'danger';
            case 'shipped':
            case 'processing': return 'info';
            default: return 'warning';
        }
    }

    // Logout
    document.getElementById("adminLogout").addEventListener("click", (e) => {
        e.preventDefault();
        localStorage.removeItem("user");
        window.location.href = "admin-login.html";
    });
});
