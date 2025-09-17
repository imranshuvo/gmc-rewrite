<?php
/**
 * GMC CSV Processor
 * 
 * Handles parsing of GMC problem CSV files and extracts unique product IDs
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

class CSVProcessor
{
    private $logger;
    private $csvFile;
    private $uniqueProductIds = [];
    private $productVariations = [];
    
    public function __construct()
    {
        $this->logger = Logger::getInstance();
    }
    
    public function processCSV($csvFilePath)
    {
        $this->logger->info("Starting CSV processing", ['file' => $csvFilePath]);
        
        if (!file_exists($csvFilePath)) {
            throw new Exception("CSV file not found: $csvFilePath");
        }
        
        $this->csvFile = $csvFilePath;
        $this->parseCSV();
        $this->analyzeProductVariations();
        
        $this->logger->info("CSV processing completed", [
            'total_unique_products' => count($this->uniqueProductIds),
            'total_variations' => count($this->productVariations)
        ]);
        
        return [
            'unique_product_ids' => $this->uniqueProductIds,
            'product_variations' => $this->productVariations
        ];
    }
    
    private function parseCSV()
    {
        $handle = fopen($this->csvFile, 'r');
        if (!$handle) {
            throw new Exception("Cannot open CSV file: $this->csvFile");
        }
        
        // Read header row
        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            throw new Exception("Cannot read CSV headers");
        }
        
        $this->logger->debug("CSV headers found", ['headers' => $headers]);
        
        // Validate required columns
        $requiredColumns = ['Vare-id', 'Titel', 'Problemtitel'];
        $missingColumns = array_diff($requiredColumns, $headers);
        
        if (!empty($missingColumns)) {
            fclose($handle);
            throw new Exception("Missing required columns: " . implode(', ', $missingColumns));
        }
        
        // Get column indexes
        $columnIndexes = array_flip($headers);
        $productIdIndex = $columnIndexes['Vare-id'];
        $titleIndex = $columnIndexes['Titel'];
        $problemIndex = $columnIndexes['Problemtitel'];
        
        $rowNumber = 1;
        $processedRows = 0;
        $skippedRows = 0;
        
        // Process data rows
        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            
            // Skip empty rows
            if (empty(array_filter($row))) {
                $skippedRows++;
                continue;
            }
            
            // Ensure we have enough columns
            if (count($row) < count($requiredColumns)) {
                $this->logger->warning("Skipping row $rowNumber - insufficient columns", [
                    'expected' => count($requiredColumns),
                    'actual' => count($row)
                ]);
                $skippedRows++;
                continue;
            }
            
            $productId = trim($row[$productIdIndex]);
            $title = trim($row[$titleIndex]);
            $problem = trim($row[$problemIndex]);
            
            // Skip rows with missing product ID
            if (empty($productId)) {
                $this->logger->warning("Skipping row $rowNumber - missing product ID");
                $skippedRows++;
                continue;
            }
            
            // Only process rows with the specific GMC problem
            if ($problem !== 'Personlig modgang i personligt tilpasset annoncering') {
                $this->logger->debug("Skipping row $rowNumber - different problem type", [
                    'product_id' => $productId,
                    'problem' => $problem
                ]);
                $skippedRows++;
                continue;
            }
            
            // Extract base product ID (remove variation suffix if present)
            $baseProductId = $this->extractBaseProductId($productId);
            
            // Track unique base product IDs (variations count as same product)
            if (!in_array($baseProductId, $this->uniqueProductIds)) {
                $this->uniqueProductIds[] = $baseProductId;
            }
            
            // Track product variations
            if (!isset($this->productVariations[$baseProductId])) {
                $this->productVariations[$baseProductId] = [
                    'id' => $baseProductId,
                    'title' => $title,
                    'variation_count' => 0,
                    'problem_type' => $problem,
                    'variation_ids' => []
                ];
            }
            
            $this->productVariations[$baseProductId]['variation_count']++;
            $this->productVariations[$baseProductId]['variation_ids'][] = $productId;
            $processedRows++;
        }
        
        fclose($handle);
        
        $this->logger->info("CSV parsing completed", [
            'total_rows' => $rowNumber - 1,
            'processed_rows' => $processedRows,
            'skipped_rows' => $skippedRows,
            'unique_products' => count($this->uniqueProductIds)
        ]);
    }
    
    private function analyzeProductVariations()
    {
        $variationStats = [
            'single_variation' => 0,
            'multiple_variations' => 0,
            'max_variations' => 0
        ];
        
        foreach ($this->productVariations as $productId => $data) {
            $variationCount = $data['variation_count'];
            
            if ($variationCount === 1) {
                $variationStats['single_variation']++;
            } else {
                $variationStats['multiple_variations']++;
            }
            
            if ($variationCount > $variationStats['max_variations']) {
                $variationStats['max_variations'] = $variationCount;
            }
        }
        
        $this->logger->info("Product variation analysis", $variationStats);
    }
    
    public function getUniqueProductIds()
    {
        return $this->uniqueProductIds;
    }
    
    public function getProductVariations()
    {
        return $this->productVariations;
    }
    
    public function getProductCount()
    {
        return count($this->uniqueProductIds);
    }
    
    public function validateProductIds()
    {
        $validIds = [];
        $invalidIds = [];
        
        foreach ($this->uniqueProductIds as $productId) {
            if (is_numeric($productId) && $productId > 0) {
                $validIds[] = $productId;
            } else {
                $invalidIds[] = $productId;
                $this->logger->warning("Invalid product ID found", ['id' => $productId]);
            }
        }
        
        if (!empty($invalidIds)) {
            $this->logger->warning("Found invalid product IDs", [
                'invalid_ids' => $invalidIds,
                'count' => count($invalidIds)
            ]);
        }
        
        return [
            'valid' => $validIds,
            'invalid' => $invalidIds
        ];
    }
    
    public function getSummary()
    {
        return [
            'total_products' => count($this->uniqueProductIds),
            'total_variations' => count($this->productVariations),
            'product_ids' => $this->uniqueProductIds,
            'variation_details' => $this->productVariations
        ];
    }
    
    private function extractBaseProductId($productId)
    {
        // For WooCommerce, variations are separate products with different IDs
        // We need to check if this is a variation by looking it up in WooCommerce
        // For now, let's assume the CSV contains the actual product IDs we need
        // and we'll handle variation detection in the WooCommerce API
        
        // If the product ID looks like a variation (has specific patterns), 
        // we should fetch the parent product instead
        // But for now, let's process the product as-is and let WooCommerce handle it
        
        return $productId;
    }
}
