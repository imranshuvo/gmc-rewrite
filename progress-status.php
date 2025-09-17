<?php
/**
 * Progress Status Script
 * 
 * Shows current processing progress and status
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

require_once 'config.php';
require_once 'Logger.php';

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║                GMC REWRITE PROGRESS STATUS                  ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

$progressFile = Config::PROGRESS_FILE;

if (!file_exists($progressFile)) {
    echo "❌ No active processing session found\n";
    echo "   Progress file: $progressFile\n";
    exit(0);
}

$progress = json_decode(file_get_contents($progressFile), true);

if (!$progress) {
    echo "❌ Invalid progress file\n";
    exit(1);
}

echo "📊 Current Progress Status:\n";
echo "   Total Products: " . $progress['total_products'] . "\n";
echo "   Processed: " . $progress['processed'] . "\n";
echo "   Remaining: " . $progress['remaining'] . "\n";
echo "   Success Count: " . ($progress['processed_count'] ?? 0) . "\n";
echo "   Error Count: " . ($progress['error_count'] ?? 0) . "\n";
echo "   Last Updated: " . date('Y-m-d H:i:s', $progress['timestamp']) . "\n\n";

$percentage = round(($progress['processed'] / $progress['total_products']) * 100);
$barLength = 50;
$filledLength = round(($progress['processed'] / $progress['total_products']) * $barLength);
$bar = str_repeat('█', $filledLength) . str_repeat('░', $barLength - $filledLength);

echo "Progress: [{$bar}] {$percentage}%\n\n";

if ($progress['remaining'] > 0) {
    echo "✅ To resume processing:\n";
    echo "   php gmc-rewrite.php -f your_file.csv -r\n\n";
} else {
    echo "🎉 Processing completed!\n";
    echo "   Progress file will be cleared on next run\n";
}
