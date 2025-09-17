#!/usr/bin/env php
<?php
/**
 * Retry errors script
 *
 * Finds rows in the report CSV where rewrite failed and re-runs the full
 * pipeline (fetch WooCommerce product -> OpenAI rewrite) and updates the CSV.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/WooCommerceAPI.php';
require_once __DIR__ . '/OpenAIService.php';
require_once __DIR__ . '/AIServiceFactory.php';

Config::init();
$logger = Logger::getInstance();

$options = getopt('f:o:n', ['file:', 'output:', 'dry-run']);
$inputFile = $options['f'] ?? $options['file'] ?? 'output/gmc_rewrite_results.csv';
$outputFile = $options['o'] ?? $options['output'] ?? $inputFile; // default overwrite
$dryRun = isset($options['n']) || isset($options['dry-run']);

if (!file_exists($inputFile)) {
    echo "Input CSV not found: $inputFile\n";
    exit(1);
}

$logger->info("Retry Errors: starting", ['input' => $inputFile, 'output' => $outputFile, 'dry_run' => $dryRun]);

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
$ai = AIServiceFactory::create();

$updatedCount = 0;
foreach ($rows as $idx => $row) {
    $rewrittenTitle = $row['Rewritten Title'] ?? $row['Rewritten Title'];
    $rewrittenDesc = $row['Rewritten Description'] ?? $row['Rewritten Description'];

    $isError = false;
    if (isset($rewrittenTitle) && strtoupper(trim($rewrittenTitle)) === 'ERROR') {
        $isError = true;
    }
    if (isset($rewrittenDesc) && strtoupper(trim($rewrittenDesc)) === 'ERROR') {
        $isError = true;
    }

    if (!$isError) {
        continue;
    }

    $productId = $row['Product ID'] ?? $row['Product ID'];
    echo "Retrying product: $productId\n";

    try {
        $productData = $woo->getProduct($productId);

        if ($dryRun) {
            echo "Dry-run: would call AI for $productId\n";
            continue;
        }

        $result = $ai->analyzeAndRewriteProduct($productData);

        // Update row fields
        $rows[$idx]['Product URL'] = $productData['url'] ?? ($rows[$idx]['Product URL'] ?? '');
        $rows[$idx]['Rewritten Title'] = $result['rewritten']['title'] ?? $rows[$idx]['Rewritten Title'];
        $rows[$idx]['Rewritten Description'] = $result['rewritten']['description'] ?? $rows[$idx]['Rewritten Description'];

        $updatedCount++;
        $logger->info("Retry succeeded", ['product_id' => $productId]);
    } catch (Exception $e) {
        $logger->error("Retry failed for product $productId: " . $e->getMessage());
    }
}

// Write output CSV (atomic)
$tmp = $outputFile . '.tmp';
$h = fopen($tmp, 'w');
fputcsv($h, $headers);
foreach ($rows as $row) {
    $out = [];
    foreach ($headers as $col) {
        $out[] = $row[$col] ?? '';
    }
    fputcsv($h, $out);
}
fclose($h);

if (!$dryRun) {
    rename($tmp, $outputFile);
    echo "Updated $updatedCount rows and wrote to $outputFile\n";
    $logger->info("Retry Errors completed", ['updated' => $updatedCount, 'output' => $outputFile]);
} else {
    unlink($tmp);
    echo "Dry-run completed. $updatedCount rows would be updated.\n";
}

exit(0);
