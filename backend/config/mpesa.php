<?php
// M-Pesa API Configuration
// Get these credentials from your M-Pesa Developer account at https://developer.safaricom.co.ke/

return [
    // M-Pesa API Environment (sandbox or production)
    'environment' => 'sandbox', // Change to 'production' for live payments

    // API Credentials
    'consumer_key' => 'your_consumer_key_here',
    'consumer_secret' => 'your_consumer_secret_here',

    // Business Shortcode (Paybill/Till number)
    'shortcode' => '174379', // Use your actual shortcode

    // STK Push Passkey (get from M-Pesa portal)
    'passkey' => 'your_passkey_here',

    // Callback URLs
    'stk_callback_url' => 'https://yourdomain.com/backend/api/mpesa_callback.php',

    // Transaction Type
    'transaction_type' => 'CustomerPayBillOnline', // or 'CustomerBuyGoodsOnline'

    // Account Reference (appears on customer's M-Pesa statement)
    'account_reference' => 'FreshMart',

    // Transaction Description
    'transaction_desc' => 'FreshMart Online Purchase'
];