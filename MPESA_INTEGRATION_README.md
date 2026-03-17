# FreshMart M-Pesa Payment Integration

This guide will help you set up real M-Pesa payment integration for your FreshMart e-commerce platform.

## 🚀 Features

- **STK Push Integration**: Automatically send payment requests to customers' phones
- **Real-time Payment Tracking**: Monitor payment status in real-time
- **Automatic Order Processing**: Orders are processed only after successful payment
- **Callback Handling**: Secure payment confirmation from M-Pesa
- **Sandbox & Production Support**: Test in sandbox before going live

## 📋 Prerequisites

1. **M-Pesa Developer Account**: Sign up at [Safaricom Developer Portal](https://developer.safaricom.co.ke/)
2. **Business Shortcode**: Your M-Pesa paybill/tili number
3. **Public Domain**: For callback URLs (required for production)

## ⚙️ Setup Instructions

### Step 1: Run the Setup Script

```bash
# Navigate to your project directory
cd /path/to/freshmart

# Run the setup script
php setup_mpesa.php
```

### Step 2: Configure M-Pesa Credentials

Edit `backend/config/mpesa.php` and add your credentials:

```php
return [
    'environment' => 'sandbox', // Change to 'production' for live payments
    'consumer_key' => 'your_actual_consumer_key',
    'consumer_secret' => 'your_actual_consumer_secret',
    'shortcode' => 'your_shortcode', // e.g., '174379' for sandbox
    'passkey' => 'your_actual_passkey',
    'stk_callback_url' => 'https://yourdomain.com/backend/api/mpesa_callback.php',
    // ... other settings
];
```

### Step 3: Update Database Schema

The setup script will automatically update your database. If you need to run it manually:

```bash
php backend/scripts/update_mpesa_schema.php
```

### Step 4: Configure Callback URL

For production, ensure your callback URL is publicly accessible. You can use services like:
- ngrok for local development
- Your web hosting provider
- Cloudflare Tunnel

## 🧪 Testing

### Sandbox Testing

1. Set `'environment' => 'sandbox'` in `mpesa.php`
2. Use these test credentials:
   - **Shortcode**: `174379`
   - **Passkey**: Get from developer portal
   - **Test Phone**: `254708374149` (for STK push simulation)

### Test Payment Flow

1. Add items to cart
2. Go to checkout
3. Select M-Pesa payment
4. Enter phone number (use test number for sandbox)
5. Click "Pay with M-Pesa"
6. Complete STK push on your phone
7. Order status updates automatically

## 🔧 API Endpoints

### Initiate Payment
```
POST /backend/api/initiate_payment.php
```
Creates order and initiates M-Pesa STK push.

### Check Payment Status
```
GET /backend/api/check_payment_status.php?order_id=123&checkout_request_id=abc
```
Check payment status (used by frontend polling).

### M-Pesa Callback
```
POST /backend/api/mpesa_callback.php
```
Handles payment confirmations from M-Pesa (should be public).

## 📊 Database Changes

New fields added to `orders` table:
- `payment_status` - Payment status (Pending/Completed/Failed)
- `mpesa_phone` - Customer's M-Pesa phone
- `mpesa_checkout_request_id` - M-Pesa transaction ID
- `mpesa_receipt_number` - M-Pesa receipt number

New `payments` table for detailed payment tracking.

## 🚨 Important Notes

### Security
- Never commit M-Pesa credentials to version control
- Use HTTPS for callback URLs in production
- Validate all callback data

### Error Handling
- Payments can fail - handle gracefully
- Network issues may cause delays
- STK push has a timeout (usually 30 seconds)

### User Experience
- Show clear payment instructions
- Provide payment status feedback
- Allow retry for failed payments

## 🐛 Troubleshooting

### Common Issues

1. **STK Push Not Received**
   - Check phone number format
   - Verify M-Pesa balance
   - Check sandbox vs production settings

2. **Callback Not Working**
   - Ensure URL is publicly accessible
   - Check server logs
   - Verify M-Pesa credentials

3. **Payment Status Not Updating**
   - Check database connection
   - Verify callback URL in M-Pesa config
   - Check server error logs

### Debug Mode

Enable debug logging by adding to your PHP files:
```php
error_log("Debug: " . json_encode($variable));
```

## 📞 Support

For M-Pesa API issues:
- [Safaricom Developer Documentation](https://developer.safaricom.co.ke/docs)
- [M-Pesa API Reference](https://developer.safaricom.co.ke/APIs/M-Pesa-STK-Push)

## 🔄 Going Live

1. Change `'environment' => 'production'`
2. Update credentials with production values
3. Set public callback URL
4. Test thoroughly with small amounts
5. Monitor transactions and logs

---

**Note**: This integration follows M-Pesa API best practices and includes proper error handling and security measures.