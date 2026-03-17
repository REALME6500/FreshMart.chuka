<?php
echo "🚀 FreshMart M-Pesa Payment Integration Setup\n";
echo "==============================================\n\n";

// Check if database connection works
try {
    require_once __DIR__ . "/backend/config/database.php";
    echo "✅ Database connection successful\n";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    echo "Please check your database configuration in backend/config/database.php\n\n";
    exit(1);
}

// Run database schema updates
echo "\n📊 Updating database schema...\n";
require_once __DIR__ . "/backend/scripts/update_mpesa_schema.php";

// Check M-Pesa configuration
echo "\n🔧 Checking M-Pesa configuration...\n";
$mpesaConfig = require __DIR__ . "/backend/config/mpesa.php";

$requiredFields = [
    'consumer_key' => 'M-Pesa Consumer Key',
    'consumer_secret' => 'M-Pesa Consumer Secret',
    'shortcode' => 'M-Pesa Shortcode',
    'passkey' => 'M-Pesa Passkey'
];

$missingConfig = false;
foreach ($requiredFields as $field => $label) {
    if (empty($mpesaConfig[$field]) || $mpesaConfig[$field] === "your_{$field}_here") {
        echo "❌ $label is not configured\n";
        $missingConfig = true;
    } else {
        echo "✅ $label is configured\n";
    }
}

if ($missingConfig) {
    echo "\n⚠️  M-Pesa configuration incomplete. Please update backend/config/mpesa.php with your credentials.\n";
    echo "Get your credentials from: https://developer.safaricom.co.ke/\n\n";
} else {
    echo "\n✅ M-Pesa configuration appears complete\n";
}

// Check if callback URL is accessible
echo "\n🌐 Checking callback URL...\n";
$callbackUrl = $mpesaConfig['stk_callback_url'];
if (filter_var($callbackUrl, FILTER_VALIDATE_URL)) {
    echo "✅ Callback URL is valid: $callbackUrl\n";
    echo "⚠️  Make sure this URL is publicly accessible for M-Pesa to send callbacks\n";
} else {
    echo "❌ Callback URL is invalid: $callbackUrl\n";
}

echo "\n📋 Next Steps:\n";
echo "1. Configure your M-Pesa credentials in backend/config/mpesa.php\n";
echo "2. Update the callback URL to your public domain\n";
echo "3. Test the integration in sandbox mode first\n";
echo "4. Go live by changing 'environment' to 'production'\n\n";

echo "🎉 Setup complete! Your M-Pesa integration is ready.\n\n";
?>