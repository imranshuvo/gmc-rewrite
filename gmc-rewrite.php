#!/usr/bin/env php
<?php
/**
 * GMC Rewrite System - Command Line Interface
 * 
 * Main entry point for the GMC rewrite system
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

// Display banner
echo "\n";
echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║                GMC REWRITE SYSTEM v1.0.0                    ║\n";
echo "║         Google Merchant Center Compliance Tool              ║\n";
echo "║                                                              ║\n";
echo "║  Author: Senior Software Architect                          ║\n";
echo "║  Purpose: Analyze and rewrite product content for GMC       ║\n";
echo "║           compliance using OpenAI GPT-5                     ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n";
echo "\n";

// Load configuration and classes
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/CSVProcessor.php';
require_once __DIR__ . '/WooCommerceAPI.php';
require_once __DIR__ . '/OpenAIService.php';
require_once __DIR__ . '/AIServiceFactory.php';
require_once __DIR__ . '/ReportGenerator.php';
require_once __DIR__ . '/GMCProcessor.php';

// Initialize configuration
Config::init();

// Get command line arguments
$options = getopt('f:l:rch', ['file:', 'limit:', 'resume', 'clear-progress', 'help']);

// Display help if requested
if (isset($options['h']) || isset($options['help'])) {
    displayHelp();
    exit(0);
}

// Get CSV file path, limit, resume option, and clear progress
$csvFile = $options['f'] ?? $options['file'] ?? null;
$limit = $options['l'] ?? $options['limit'] ?? null;
$resume = isset($options['r']) || isset($options['resume']);
$clearProgress = isset($options['c']) || isset($options['clear-progress']);

if (!$csvFile) {
    echo "❌ Error: CSV file path is required\n";
    echo "Usage: php gmc-rewrite.php -f /path/to/your/file.csv [-l 20]\n";
    echo "Use -h or --help for more information\n";
    exit(1);
}

// Validate limit if provided
if ($limit !== null) {
    $limit = (int)$limit;
    if ($limit <= 0) {
        echo "❌ Error: Limit must be a positive number\n";
        exit(1);
    }
}

// Handle clear progress option
if ($clearProgress) {
    $progressFile = Config::PROGRESS_FILE;
    if (file_exists($progressFile)) {
        unlink($progressFile);
        echo "✅ Progress file cleared: $progressFile\n";
    } else {
        echo "ℹ️  No progress file found to clear\n";
    }
    exit(0);
}

if (!file_exists($csvFile)) {
    echo "❌ Error: CSV file not found: $csvFile\n";
    exit(1);
}

// Validate file extension
if (!preg_match('/\.csv$/i', $csvFile)) {
    echo "❌ Error: File must be a CSV file (.csv extension)\n";
    exit(1);
}

// Show configuration
echo "📋 Configuration:\n";
echo "   CSV File: $csvFile\n";
echo "   Limit: " . ($limit ?: 'No limit') . "\n";
echo "   Resume: " . ($resume ? 'Yes' : 'No') . "\n";

$aiServiceInfo = AIServiceFactory::getServiceInfo();
echo "   AI Service: {$aiServiceInfo['name']} ({$aiServiceInfo['model']})\n\n";

try {
    // Initialize processor
    $processor = new GMCProcessor();
    
    // Process the CSV file with optional limit and resume
    $processor->process($csvFile, $limit, $resume);
    
    // Get final statistics
    $stats = $processor->getStats();
    
    echo "\n✅ Process completed successfully!\n";
    echo "📊 Results saved to: " . $stats['output_file'] . "\n";
    
} catch (Exception $e) {
    echo "\n❌ Process failed: " . $e->getMessage() . "\n";
    echo "📋 Check the log file for detailed error information\n";
    exit(1);
}

/**
 * Display help information
 */
function displayHelp()
{
    echo "GMC Rewrite System - Help\n";
    echo "========================\n\n";
    echo "DESCRIPTION:\n";
    echo "  Analyzes and rewrites product titles and descriptions for Google\n";
    echo "  Merchant Center compliance using OpenAI AI services.\n\n";
    echo "USAGE:\n";
    echo "  php gmc-rewrite.php -f <csv_file> [options]\n\n";
    echo "OPTIONS:\n";
    echo "  -f, --file=FILE        Path to GMC problem CSV file (required)\n";
    echo "  -l, --limit=NUMBER     Limit number of products to process (optional)\n";
    echo "  -r, --resume           Resume from last processed product (optional)\n";
    echo "  -c, --clear-progress   Clear progress file and start fresh (optional)\n";
    echo "  -h, --help             Show this help message\n\n";
    echo "EXAMPLES:\n";
    echo "  php gmc-rewrite.php -f problems.csv -l 20\n";
    echo "  php gmc-rewrite.php -f problems.csv -r\n";
    echo "  php gmc-rewrite.php -f problems.csv -l 50 -r\n";
    echo "  php gmc-rewrite.php -f problems.csv -c  # Clear progress and start fresh\n\n";
    echo "Resume functionality:\n";
    echo "  - Use -r to continue from where you left off\n";
    echo "  - Progress is saved every 5 products\n";
    echo "  - Safe to stop and restart the process\n";
    echo "  - Progress file: logs/progress.json\n\n";
    echo "Batch processing example:\n";
    echo "  # Process first 20 products\n";
    echo "  php gmc-rewrite.php -f problems.csv -l 20\n";
    echo "  # Continue with next 20 products\n";
    echo "  php gmc-rewrite.php -f problems.csv -l 20 -r\n\n";
    echo "REQUIREMENTS:\n";
    echo "  - WooCommerce REST API credentials (Consumer Key & Secret)\n";
    echo "  - OpenAI API key\n";
    echo "  - PHP 7.4 or higher\n";
    echo "  - cURL extension\n";
    echo "  - JSON extension\n\n";
    echo "CONFIGURATION:\n";
    echo "  Edit config.php to set your API credentials:\n";
    echo "  - WOOCOMMERCE_CONSUMER_KEY\n";
    echo "  - WOOCOMMERCE_CONSUMER_SECRET\n";
    echo "  - AI_SERVICE (openai)\n";
    echo "  - OPENAI_API_KEY\n\n";
    echo "OUTPUT:\n";
    echo "  - CSV report with before/after product data\n";
    echo "  - README.txt with summary and instructions\n";
    echo "  - Detailed log file for troubleshooting\n\n";
    echo "For more information, check the README.md file.\n";
}

