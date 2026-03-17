-- Add M-Pesa payment tracking fields to orders table
ALTER TABLE orders
ADD COLUMN payment_status ENUM('Pending', 'Processing', 'Completed', 'Failed', 'Cancelled') DEFAULT 'Pending',
ADD COLUMN mpesa_phone VARCHAR(15) NULL,
ADD COLUMN mpesa_checkout_request_id VARCHAR(100) NULL,
ADD COLUMN mpesa_merchant_request_id VARCHAR(100) NULL,
ADD COLUMN mpesa_receipt_number VARCHAR(20) NULL,
ADD COLUMN mpesa_transaction_date TIMESTAMP NULL,
ADD COLUMN payment_attempts INT DEFAULT 0,
ADD COLUMN last_payment_attempt TIMESTAMP NULL;

-- Create payments table for detailed payment tracking
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    phone_number VARCHAR(15) NOT NULL,
    checkout_request_id VARCHAR(100) UNIQUE,
    merchant_request_id VARCHAR(100),
    result_code VARCHAR(10),
    result_desc TEXT,
    receipt_number VARCHAR(20),
    transaction_date TIMESTAMP NULL,
    status ENUM('Pending', 'Processing', 'Completed', 'Failed', 'Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    INDEX idx_checkout_request (checkout_request_id),
    INDEX idx_order_id (order_id)
);