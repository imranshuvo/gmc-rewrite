#!/usr/bin/env php
<?php
/**
 * Test Connection Script
 * 
 * Tests API connections before running the full process
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

// Load configuration and classes
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/WooCommerceAPI.php';
require_once __DIR__ . '/OpenAIService.php';

// Initialize configuration
Config::init();

echo "\n";
echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║                GMC REWRITE SYSTEM - CONNECTION TEST         ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n";
echo "\n";

$logger = Logger::getInstance();
$allTestsPassed = true;

// Test 1: WooCommerce API Connection
echo "🔗 Testing WooCommerce API connection...\n";
try {
    $wooAPI = new WooCommerceAPI();
    if ($wooAPI->testConnection()) {
        echo "✅ WooCommerce API: Connected successfully\n";
    } else {
        echo "❌ WooCommerce API: Connection failed\n";
        $allTestsPassed = false;
    }
} catch (Exception $e) {
    echo "❌ WooCommerce API: Error - " . $e->getMessage() . "\n";
    $allTestsPassed = false;
}

echo "\n";

// Test 2: OpenAI API Connection
echo "🤖 Testing OpenAI API connection...\n";
try {
    $openAI = new OpenAIService();
    if ($openAI->testConnection()) {
        echo "✅ OpenAI API: Connected successfully\n";
    } else {
        echo "❌ OpenAI API: Connection failed\n";
        $allTestsPassed = false;
    }
} catch (Exception $e) {
    echo "❌ OpenAI API: Error - " . $e->getMessage() . "\n";
    $allTestsPassed = false;
}

echo "\n";

// Test 3: Configuration Validation
echo "⚙️  Testing configuration...\n";
$configErrors = [];

if (Config::WOOCOMMERCE_CONSUMER_KEY === 'YOUR_CONSUMER_KEY_HERE') {
    $configErrors[] = 'WooCommerce Consumer Key not configured';
}

if (Config::WOOCOMMERCE_CONSUMER_SECRET === 'YOUR_CONSUMER_SECRET_HERE') {
    $configErrors[] = 'WooCommerce Consumer Secret not configured';
}

if (Config::OPENAI_API_KEY === 'YOUR_OPENAI_API_KEY_HERE') {
    $configErrors[] = 'OpenAI API Key not configured';
}

if (empty($configErrors)) {
    echo "✅ Configuration: All settings configured\n";
} else {
    echo "❌ Configuration: Missing settings\n";
    foreach ($configErrors as $error) {
        echo "   - $error\n";
    }
    $allTestsPassed = false;
}

echo "\n";

// Test 4: Directory Permissions
echo "📁 Testing directory permissions...\n";
$directories = ['logs', 'output', 'temp'];
$dirErrors = [];

foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
    
    if (!is_writable($dir)) {
        $dirErrors[] = "Directory '$dir' is not writable";
    }
}

if (empty($dirErrors)) {
    echo "✅ Directories: All directories writable\n";
} else {
    echo "❌ Directories: Permission issues\n";
    foreach ($dirErrors as $error) {
        echo "   - $error\n";
    }
    $allTestsPassed = false;
}

echo "\n";

// Final Result
if ($allTestsPassed) {
    echo "🎉 ALL TESTS PASSED! System is ready to use.\n";
    echo "\nNext steps:\n";
    echo "1. Prepare your GMC problem CSV file\n";
    echo "2. Run: php gmc-rewrite.php -f your_file.csv -l 20\n";
    echo "3. Check the output in the 'output' directory\n";
} else {
    echo "❌ SOME TESTS FAILED! Please fix the issues above.\n";
    echo "\nCommon fixes:\n";
    echo "1. Update config.php with your API credentials\n";
    echo "2. Check your internet connection\n";
    echo "3. Verify API keys are correct\n";
    echo "4. Run: chmod 755 logs output temp\n";
}

echo "\n";
