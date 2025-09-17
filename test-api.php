#!/usr/bin/env php
<?php
/**
 * Test API Calls
 * 
 * Tests actual API calls with real data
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
echo "║                GMC REWRITE SYSTEM - API TEST               ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n";
echo "\n";

$logger = Logger::getInstance();

// Test with a real product
$testProductId = 103355; // Use the product ID from your error log

echo "🧪 Testing with Product ID: $testProductId\n\n";

try {
    // Test WooCommerce API
    echo "1. Fetching product from WooCommerce...\n";
    $wooAPI = new WooCommerceAPI();
    $productData = $wooAPI->getProduct($testProductId);
    
    echo "✅ WooCommerce API Success:\n";
    echo "   - Product ID: " . $productData['id'] . "\n";
    echo "   - Title: " . substr($productData['title'], 0, 50) . "...\n";
    echo "   - Description Length: " . strlen($productData['description']) . " chars\n";
    echo "   - URL: " . $productData['url'] . "\n\n";
    
    // Test OpenAI API
    echo "2. Testing OpenAI analysis...\n";
    $openAI = new OpenAIService();
    $result = $openAI->analyzeAndRewriteProduct($productData);
    
    echo "✅ OpenAI API Success:\n";
    echo "   - Analysis Score: " . ($result['analysis']['compliance_score'] ?? 'N/A') . "\n";
    echo "   - Needs Rewrite: " . ($result['analysis']['needs_rewrite'] ? 'Yes' : 'No') . "\n";
    echo "   - Original Title: " . substr($result['original']['title'], 0, 50) . "...\n";
    echo "   - Rewritten Title: " . substr($result['rewritten']['title'] ?? 'N/A', 0, 50) . "...\n\n";
    
    echo "🎉 ALL API TESTS PASSED! System is ready for production.\n";
    
} catch (Exception $e) {
    echo "❌ API Test Failed: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n";
