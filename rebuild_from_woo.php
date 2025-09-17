#!/usr/bin/env php
<?php
/**
 * Rebuild CSV from WooCommerce data only (no OpenAI).
 *
 * Reads an existing report CSV (or product id list) and fetches the
 * original product title & description from Woo, then writes a new CSV with
 * product id, url, original title, rewritten title (keeps existing), original description, rewritten description (keeps existing).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/WooCommerceAPI.php';

Config::init();
$logger = Logger::getInstance();

$options = getopt('f:o', ['file:', 'output:']);
$inputFile = $options['f'] ?? $options['file'] ?? 'output/gmc_rewrite_results.csv';
$outputFile = $options['o'] ?? $options['output'] ?? 'output/gmc_rewrite_results_rebuilt.csv';

if (!file_exists($inputFile)) {
    echo "Input CSV not found: $inputFile\n";
    exit(1);
}

$logger->info("Rebuild from Woo: starting", ['input' => $inputFile, 'output' => $outputFile]);

// Read CSV
$rows = [];
if (($h = fopen($inputFile, 'r')) !== false) {
    $headers = fgetcsv($h);
    while (($data = fgetcsv($h)) !== false) {
        $rows[] = array_combine($headers, $data);
    }
    fclose($h);
} else {
    echo "Failed to open input CSV\n";
    exit(1);
}

$woo = new WooCommerceAPI();

$outHeaders = ['Product ID', 'Product URL', 'Original Title', 'Rewritten Title', 'Original Description', 'Rewritten Description'];

$outDir = dirname($outputFile) ?: '.';
if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

// Create a temp file in the same directory to ensure atomic rename works
$tmp = tempnam($outDir, basename($outputFile) . '.tmp.');
if ($tmp === false) {
    echo "Failed to create temporary file in $outDir\n";
    exit(1);
}

$hout = fopen($tmp, 'w');
fputcsv($hout, $outHeaders);

$count = 0;
foreach ($rows as $row) {
    $productId = $row['Product ID'] ?? null;
    if (!$productId) continue;

    try {
        $productData = $woo->getProduct($productId);
        $originalTitle = $productData['title'] ?? '';
        $originalDesc = $productData['description'] ?? '';
        $productUrl = $productData['url'] ?? ($row['Product URL'] ?? '');

        $rewrittenTitle = $row['Rewritten Title'] ?? '';
        $rewrittenDesc = $row['Rewritten Description'] ?? '';

        $out = [$productId, $productUrl, $originalTitle, $rewrittenTitle, $originalDesc, $rewrittenDesc];
        fputcsv($hout, $out);
        $count++;
    } catch (Exception $e) {
        $logger->error("Failed fetching product $productId: " . $e->getMessage());
    }
}

fclose($hout);
rename($tmp, $outputFile);
echo "Rebuilt $count rows to $outputFile\n";
$logger->info("Rebuild from Woo completed", ['count' => $count, 'output' => $outputFile]);

exit(0);
