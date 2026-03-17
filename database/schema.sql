CREATE DATABASE IF NOT EXISTS Freshmart_db;
USE Freshmart_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    unit VARCHAR(50) DEFAULT 'per unit',
    image VARCHAR(255),
    stock INT DEFAULT 0,
    stock_status ENUM('In Stock', 'Low Stock', 'Out of Stock') DEFAULT 'In Stock',
    badge VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- =========================
-- CATEGORIES
-- =========================

INSERT INTO categories (id, name) VALUES
(1, 'Fruits'),
(2, 'Vegetables'),
(3, 'Dairy'),
(4, 'Bakery'),
(5, 'Beverages'),
(6, 'Snacks'),
(7, 'Meat'),
(8, 'Seafood'),
(9, 'Personal Care'),
(10, 'Household');


-- =========================
-- PRODUCTS (KES Pricing)
-- =========================

INSERT INTO products (name, price, image, category_id, stock, stock_status) VALUES

-- Fruits
('Apples', 250.00, 'fruits/apples.jpg', 1, 120, 'In Stock'),
('Bananas', 180.00, 'fruits/bananas.jpg', 1, 150, 'In Stock'),
('Oranges', 300.00, 'fruits/oranges.jpg', 1, 90, 'In Stock'),
('Mangoes', 220.00, 'fruits/mangoes.jpg', 1, 60, 'In Stock'),
('Pineapple', 180.00, 'fruits/pineapple.jpg', 1, 40, 'In Stock'),
('Grapes', 450.00, 'fruits/grapes.jpg', 1, 70, 'In Stock'),
('Watermelon', 500.00, 'fruits/watermelon.jpg', 1, 35, 'In Stock'),
('Strawberries', 600.00, 'fruits/strawberries.jpg', 1, 55, 'In Stock'),
('Papaya', 280.00, 'fruits/papaya.jpg', 1, 50, 'In Stock'),
('Avocado', 50.00, 'fruits/avocado.jpg', 1, 100, 'In Stock'),

-- Vegetables
('Tomatoes', 120.00, 'vegetables/tomatoes.jpg', 2, 130, 'In Stock'),
('Onions', 100.00, 'vegetables/onions.jpg', 2, 140, 'In Stock'),
('Carrots', 140.00, 'vegetables/carrots.jpg', 2, 110, 'In Stock'),
('Spinach', 80.00, 'vegetables/spinach.jpg', 2, 75, 'In Stock'),
('Cabbage', 90.00, 'vegetables/cabbage.jpg', 2, 65, 'In Stock'),
('Broccoli', 200.00, 'vegetables/broccoli.jpg', 2, 45, 'In Stock'),
('Peppers', 180.00, 'vegetables/peppers.jpg', 2, 80, 'In Stock'),
('Garlic', 150.00, 'vegetables/garlic.jpg', 2, 95, 'In Stock'),
('Green Beans', 160.00, 'vegetables/greenbeans.jpg', 2, 60, 'In Stock'),
('Potatoes', 70.00, 'vegetables/potatoes.jpg', 2, 200, 'In Stock'),

-- Dairy
('Milk', 65.00, 'dairy/milk.jpg', 3, 100, 'In Stock'),
('Cheese', 450.00, 'dairy/cheese.jpg', 3, 70, 'In Stock'),
('Yogurt', 120.00, 'dairy/yogurt.jpg', 3, 90, 'In Stock'),
('Butter', 250.00, 'dairy/butter.jpg', 3, 60, 'In Stock'),
('Cream', 200.00, 'dairy/cream.jpg', 3, 50, 'In Stock'),
('Ice Cream', 550.00, 'dairy/icecream.jpg', 3, 40, 'In Stock'),
('Cottage Cheese', 320.00, 'dairy/cottage.jpg', 3, 45, 'In Stock'),
('Sour Cream', 180.00, 'dairy/sourcream.jpg', 3, 35, 'In Stock'),
('Ghee', 850.00, 'dairy/ghee.jpg', 3, 25, 'In Stock'),
('Condensed Milk', 150.00, 'dairy/condensed.jpg', 3, 55, 'In Stock'),

-- Bakery
('White Bread', 70.00, 'bakery/bread.jpg', 4, 100, 'In Stock'),
('Whole Wheat Bread', 85.00, 'bakery/wheatbread.jpg', 4, 80, 'In Stock'),
('Croissants', 150.00, 'bakery/croissants.jpg', 4, 60, 'In Stock'),
('Muffins', 120.00, 'bakery/muffins.jpg', 4, 75, 'In Stock'),
('Donuts', 100.00, 'bakery/donuts.jpg', 4, 85, 'In Stock'),
('Baguette', 95.00, 'bakery/baguette.jpg', 4, 50, 'In Stock'),
('Cupcakes', 180.00, 'bakery/cupcakes.jpg', 4, 65, 'In Stock'),
('Cookies', 200.00, 'bakery/cookies.jpg', 4, 120, 'In Stock'),
('Brownies', 220.00, 'bakery/brownies.jpg', 4, 40, 'In Stock'),
('Cake', 1200.00, 'bakery/cake.jpg', 4, 30, 'In Stock'),

-- Beverages
('Orange Juice', 180.00, 'beverages/orangejuice.jpg', 5, 70, 'In Stock'),
('Apple Juice', 180.00, 'beverages/applejuice.jpg', 5, 65, 'In Stock'),
('Cola', 60.00, 'beverages/cola.jpg', 5, 150, 'In Stock'),
('Mineral Water', 50.00, 'beverages/water.jpg', 5, 200, 'In Stock'),
('Energy Drink', 220.00, 'beverages/energydrink.jpg', 5, 90, 'In Stock'),
('Tea', 300.00, 'beverages/tea.jpg', 5, 80, 'In Stock'),
('Coffee', 650.00, 'beverages/coffee.jpg', 5, 60, 'In Stock'),
('Milkshake', 250.00, 'beverages/milkshake.jpg', 5, 40, 'In Stock'),
('Lemonade', 120.00, 'beverages/lemonade.jpg', 5, 75, 'In Stock'),
('Smoothie', 300.00, 'beverages/smoothie.jpg', 5, 35, 'In Stock'),

-- Snacks
('Potato Chips', 150.00, 'snacks/chips.jpg', 6, 140, 'In Stock'),
('Chocolate Bar', 120.00, 'snacks/chocolate.jpg', 6, 150, 'In Stock'),
('Biscuits', 140.00, 'snacks/biscuits.jpg', 6, 120, 'In Stock'),
('Popcorn', 100.00, 'snacks/popcorn.jpg', 6, 100, 'In Stock'),
('Peanuts', 130.00, 'snacks/peanuts.jpg', 6, 90, 'In Stock'),
('Nachos', 160.00, 'snacks/nachos.jpg', 6, 80, 'In Stock'),
('Granola Bar', 90.00, 'snacks/granola.jpg', 6, 110, 'In Stock'),
('Trail Mix', 250.00, 'snacks/trailmix.jpg', 6, 60, 'In Stock'),
('Pretzels', 120.00, 'snacks/pretzels.jpg', 6, 95, 'In Stock'),
('Crackers', 110.00, 'snacks/crackers.jpg', 6, 105, 'In Stock'),

-- Meat
('Chicken Breast', 650.00, 'meat/chicken.jpg', 7, 60, 'In Stock'),
('Beef Steak', 1200.00, 'meat/beef.jpg', 7, 40, 'In Stock'),
('Pork Chops', 850.00, 'meat/pork.jpg', 7, 45, 'In Stock'),
('Ground Beef', 900.00, 'meat/groundbeef.jpg', 7, 50, 'In Stock'),
('Turkey', 1500.00, 'meat/turkey.jpg', 7, 30, 'In Stock'),
('Sausages', 550.00, 'meat/sausages.jpg', 7, 70, 'In Stock'),
('Bacon', 600.00, 'meat/bacon.jpg', 7, 55, 'In Stock'),
('Lamb Chops', 1400.00, 'meat/lamb.jpg', 7, 25, 'In Stock'),
('Ham', 800.00, 'meat/ham.jpg', 7, 35, 'In Stock'),
('Meatballs', 650.00, 'meat/meatballs.jpg', 7, 45, 'In Stock'),

-- Seafood
('Salmon', 1600.00, 'seafood/salmon.jpg', 8, 30, 'In Stock'),
('Tuna', 1100.00, 'seafood/tuna.jpg', 8, 40, 'In Stock'),
('Shrimp', 1300.00, 'seafood/shrimp.jpg', 8, 50, 'In Stock'),
('Crab', 1800.00, 'seafood/crab.jpg', 8, 20, 'In Stock'),
('Lobster', 2500.00, 'seafood/lobster.jpg', 8, 15, 'In Stock'),
('Tilapia', 750.00, 'seafood/tilapia.jpg', 8, 60, 'In Stock'),
('Sardines', 200.00, 'seafood/sardines.jpg', 8, 80, 'In Stock'),
('Octopus', 1700.00, 'seafood/octopus.jpg', 8, 18, 'In Stock'),
('Clams', 900.00, 'seafood/clams.jpg', 8, 35, 'In Stock'),
('Oysters', 2000.00, 'seafood/oysters.jpg', 8, 22, 'In Stock'),

-- Personal Care
('Shampoo', 450.00, 'personalcare/shampoo.jpg', 9, 70, 'In Stock'),
('Toothpaste', 180.00, 'personalcare/toothpaste.jpg', 9, 100, 'In Stock'),
('Soap', 80.00, 'personalcare/soap.jpg', 9, 150, 'In Stock'),
('Body Lotion', 600.00, 'personalcare/lotion.jpg', 9, 60, 'In Stock'),
('Deodorant', 350.00, 'personalcare/deodorant.jpg', 9, 75, 'In Stock'),
('Face Wash', 500.00, 'personalcare/facewash.jpg', 9, 50, 'In Stock'),
('Hand Sanitizer', 120.00, 'personalcare/sanitizer.jpg', 9, 120, 'In Stock'),
('Shaving Cream', 300.00, 'personalcare/shavingcream.jpg', 9, 45, 'In Stock'),
('Toothbrush', 100.00, 'personalcare/toothbrush.jpg', 9, 130, 'In Stock'),
('Hair Oil', 400.00, 'personalcare/hairoil.jpg', 9, 55, 'In Stock'),

-- Household
('Laundry Detergent', 750.00, 'household/detergent.jpg', 10, 80, 'In Stock'),
('Dish Soap', 250.00, 'household/dishsoap.jpg', 10, 95, 'In Stock'),
('Toilet Paper', 600.00, 'household/toiletpaper.jpg', 10, 110, 'In Stock'),
('Paper Towels', 450.00, 'household/papertowels.jpg', 10, 90, 'In Stock'),
('Trash Bags', 300.00, 'household/trashbags.jpg', 10, 85, 'In Stock'),
('Bleach', 220.00, 'household/bleach.jpg', 10, 60, 'In Stock'),
('Floor Cleaner', 500.00, 'household/floorcleaner.jpg', 10, 50, 'In Stock'),
('Air Freshener', 280.00, 'household/airfreshener.jpg', 10, 75, 'In Stock'),
('Sponges', 90.00, 'household/sponges.jpg', 10, 120, 'In Stock'),
('Glass Cleaner', 350.00, 'household/glasscleaner.jpg', 10, 65, 'In Stock');

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    delivery_name VARCHAR(255) NOT NULL,
    delivery_phone VARCHAR(50) NOT NULL,
    delivery_address TEXT NOT NULL,
    status ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255),
    price DECIMAL(10,2),
    quantity INT,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    subject VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('New', 'Read', 'Replied') DEFAULT 'New',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE user_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);