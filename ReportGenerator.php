<?php
/**
 * Report Generator
 * 
 * Generates CSV reports with before/after product data for manual review
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

class ReportGenerator
{
    private $logger;
    private $outputFile;
    private $processedProducts = [];
    
    public function __construct()
    {
        $this->logger = Logger::getInstance();
        $this->outputFile = Config::OUTPUT_FILE;
    }
    
    public function initializeReport()
    {
        $this->logger->info("Initializing report", ['output_file' => $this->outputFile]);
        
        // Create output directory if it doesn't exist
        $outputDir = dirname($this->outputFile);
        if (!file_exists($outputDir)) {
            mkdir($outputDir, 0755, true);
        }
        
        // Create CSV header - only essentials for GMC
        $headers = [
            'Product ID',
            'Product URL',
            'Rewritten Title',
            'Rewritten Description'
        ];
        
        $this->writeCSVRow($headers);
        $this->logger->info("Report initialized with headers");
    }
    
    public function addProduct($productData)
    {
        $this->processedProducts[] = $productData;
        
        $row = [
            $productData['original']['id'],
            $this->escapeCSV($productData['original']['url'] ?? ''),
            $this->escapeCSV($productData['rewritten']['title'] ?? ''),
            $this->escapeCSV($productData['rewritten']['description'] ?? '')
        ];
        
        $this->writeCSVRow($row);
        
        $this->logger->info("Product added to report", [
            'product_id' => $productData['original']['id'],
            'total_processed' => count($this->processedProducts)
        ]);
    }
    
    public function addErrorProduct($productId, $error, $originalData = null)
    {
        $row = [
            $productId,
            $this->escapeCSV($originalData['url'] ?? ''),
            'ERROR',
            'ERROR'
        ];
        
        $this->writeCSVRow($row);
        
        $this->logger->error("Error product added to report", [
            'product_id' => $productId,
            'error' => $error
        ]);
    }
    
    private function writeCSVRow($row)
    {
        $csvLine = '';
        foreach ($row as $index => $field) {
            if ($index > 0) {
                $csvLine .= ',';
            }
            $csvLine .= '"' . str_replace('"', '""', $field) . '"';
        }
        $csvLine .= "\n";
        
        file_put_contents($this->outputFile, $csvLine, FILE_APPEND | LOCK_EX);
    }
    
    private function escapeCSV($text)
    {
        if (empty($text)) {
            return '';
        }
        
        // For HTML content, we need to preserve formatting but escape CSV properly
        // Replace newlines with spaces but keep HTML tags
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = str_replace("\n", " ", $text);
        
        // Clean up excessive whitespace but preserve HTML structure
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        return $text;
    }
    
    private function formatArray($array)
    {
        if (empty($array) || !is_array($array)) {
            return '';
        }
        
        return implode('; ', $array);
    }
    
    public function generateSummary()
    {
        $summary = [
            'total_processed' => count($this->processedProducts),
            'successful' => 0,
            'errors' => 0,
            'compliance_improvements' => 0,
            'average_before_score' => 0,
            'average_after_score' => 0
        ];
        
        $totalBeforeScore = 0;
        $totalAfterScore = 0;
        $validScores = 0;
        
        foreach ($this->processedProducts as $product) {
            if (isset($product['rewritten']['title'])) {
                $summary['successful']++;
                
                $beforeScore = floatval($product['analysis']['compliance_score'] ?? 0);
                $afterScore = floatval($product['rewritten']['compliance_score'] ?? 0);
                
                if ($beforeScore > 0 && $afterScore > 0) {
                    $totalBeforeScore += $beforeScore;
                    $totalAfterScore += $afterScore;
                    $validScores++;
                    
                    if ($afterScore > $beforeScore) {
                        $summary['compliance_improvements']++;
                    }
                }
            } else {
                $summary['errors']++;
            }
        }
        
        if ($validScores > 0) {
            $summary['average_before_score'] = round($totalBeforeScore / $validScores, 2);
            $summary['average_after_score'] = round($totalAfterScore / $validScores, 2);
        }
        
        $this->logger->info("Report summary generated", $summary);
        
        return $summary;
    }
    
    public function getOutputFile()
    {
        return $this->outputFile;
    }
    
    public function getProcessedCount()
    {
        return count($this->processedProducts);
    }
    
    public function createReadmeFile()
    {
        $readmeFile = dirname($this->outputFile) . '/README.txt';
        $summary = $this->generateSummary();
        
        $content = "GMC Rewrite System - Results Report\n";
        $content .= "=====================================\n\n";
        $content .= "Generated: " . date('Y-m-d H:i:s') . "\n";
        $content .= "Output File: " . basename($this->outputFile) . "\n\n";
        $content .= "Summary:\n";
        $content .= "- Total Products Processed: " . $summary['total_processed'] . "\n";
        $content .= "- Successful: " . $summary['successful'] . "\n";
        $content .= "- Errors: " . $summary['errors'] . "\n";
        $content .= "- Compliance Improvements: " . $summary['compliance_improvements'] . "\n";
        $content .= "- Average Before Score: " . $summary['average_before_score'] . "/10\n";
        $content .= "- Average After Score: " . $summary['average_after_score'] . "/10\n\n";
        $content .= "Column Descriptions:\n";
        $content .= "- Product ID: WooCommerce product ID\n";
        $content .= "- Original Title: Product title before AI processing\n";
        $content .= "- Rewritten Title: AI-generated GMC-compliant title\n";
        $content .= "- Original Description: Product description before AI processing\n";
        $content .= "- Rewritten Description: AI-generated GMC-compliant description\n\n";
        $content .= "Next Steps:\n";
        $content .= "1. Review the rewritten content for quality\n";
        $content .= "2. Update your WooCommerce products with approved changes\n";
        $content .= "3. Test the updated products in Google Merchant Center\n";
        $content .= "4. Monitor for any remaining compliance issues\n";
        
        file_put_contents($readmeFile, $content);
        
        $this->logger->info("README file created", ['file' => $readmeFile]);
        
        return $readmeFile;
    }
}
