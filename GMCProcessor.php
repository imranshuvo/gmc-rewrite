<?php
/**
 * GMC Processor - Main Orchestrator
 * 
 * Coordinates the entire GMC rewrite process
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

class GMCProcessor
{
    private $logger;
    private $csvProcessor;
    private $wooCommerceAPI;
    private $aiService;
    private $reportGenerator;
    private $processedCount = 0;
    private $errorCount = 0;
    private $startTime;
    private $aiServiceName;
    
    public function __construct()
    {
        $this->logger = Logger::getInstance();
        $this->csvProcessor = new CSVProcessor();
        $this->wooCommerceAPI = new WooCommerceAPI();
        
        // Use factory to create AI service
        $this->aiServiceName = Config::getAIService();
        $this->aiService = AIServiceFactory::create();
        
        $this->reportGenerator = new ReportGenerator();
        
        $this->logger->info("GMC Processor initialized", [
            'ai_service' => $this->aiServiceName
        ]);
    }
    
    public function process($csvFilePath, $limit = null, $resume = false)
    {
        $this->startTime = microtime(true);
        $this->logger->info("Starting GMC rewrite process", [
            'csv_file' => $csvFilePath,
            'limit' => $limit,
            'resume' => $resume
        ]);
        
        try {
            // Step 1: Parse CSV and extract unique product IDs
            $this->logger->info("Step 1: Parsing CSV file");
            $csvData = $this->csvProcessor->processCSV($csvFilePath);
            $allProductIds = $csvData['unique_product_ids'];
            $totalProducts = count($allProductIds);
            if ($totalProducts === 0) {
                throw new Exception("No valid product IDs found in CSV file");
            }

            // Determine where to start
            $batchStartIndex = 0;
            if ($resume) {
                $progress = $this->loadProgress();
                if ($progress && isset($progress['batch_start_index'])) {
                    $batchStartIndex = $progress['batch_start_index'];
                    $this->processedCount = $progress['processed_count'] ?? 0;
                    $this->errorCount = $progress['error_count'] ?? 0;
                    $this->logger->info("Resuming from batch", [
                        'batch_start_index' => $batchStartIndex,
                        'previous_success' => $this->processedCount,
                        'previous_errors' => $this->errorCount
                    ]);
                } else {
                    $this->logger->info("No previous progress found, starting from beginning");
                }
            }

            // Always slice from the original product list
            if ($limit !== null && $limit > 0) {
                $productIds = array_slice($allProductIds, $batchStartIndex, $limit);
                $this->logger->info("Applied limit", [
                    'original_count' => $totalProducts,
                    'batch_start_index' => $batchStartIndex,
                    'limited_count' => count($productIds),
                    'limit' => $limit
                ]);
            } else {
                $productIds = array_slice($allProductIds, $batchStartIndex);
                $this->logger->info("Applied batch start", [
                    'original_count' => $totalProducts,
                    'batch_start_index' => $batchStartIndex,
                    'limited_count' => count($productIds)
                ]);
            }

            $this->logger->info("Found products to process", [
                'count' => count($productIds),
                'start_index' => 0,
                'remaining' => count($productIds)
            ]);

            // Step 2: Initialize report (only if not resuming from a nonzero batch)
            if (!$resume || $batchStartIndex === 0) {
                $this->logger->info("Step 2: Initializing report");
                $this->reportGenerator->initializeReport();
            } else {
                $this->logger->info("Step 2: Appending to existing report");
            }

            // Step 3: Test API connections
            $this->logger->info("Step 3: Testing API connections");
            $this->testConnections();

            // Step 4: Process each product
            $this->logger->info("Step 4: Processing products");
            $this->processProducts($productIds, 0, $batchStartIndex, $allProductIds);

            // Step 5: Generate final report
            $this->logger->info("Step 5: Generating final report");
            $this->generateFinalReport();

            // Keep progress file for potential resume
            $this->logger->info("Progress file preserved for potential resume");

            $this->logger->info("GMC rewrite process completed successfully", [
                'total_processed' => $this->processedCount,
                'total_errors' => $this->errorCount,
                'execution_time' => $this->getExecutionTime()
            ]);

        } catch (Exception $e) {
            $this->logger->critical("GMC rewrite process failed", [
                'error' => $e->getMessage(),
                'processed_count' => $this->processedCount,
                'error_count' => $this->errorCount
            ]);
            throw $e;
        }
    }
    
    private function testConnections()
    {
        // Test WooCommerce API
        if (!$this->wooCommerceAPI->testConnection()) {
            throw new Exception("WooCommerce API connection failed");
        }
        
        // Test AI Service
        if (!$this->aiService->testConnection()) {
            throw new Exception("AI service connection failed");
        }
        
        $this->logger->info("All API connections successful");
    }
    
    private function processProducts($productIds, $startIndex = 0, $globalStartIndex = 0, $allProductIds = null)
    {
        $totalProducts = count($productIds);
        $processedThisBatch = 0;
        $errorsThisBatch = 0;
        for ($i = $startIndex; $i < $totalProducts; $i++) {
            $productId = $productIds[$i];
            $current = $i + 1;
            $absoluteIndex = $globalStartIndex + $i;

            // Show progress
            $this->showProgress($current, $totalProducts, $productId);

            $success = false;
            try {
                // Fetch product data from WooCommerce
                $this->logger->debug("Fetching product data", ['product_id' => $productId]);
                $productData = $this->wooCommerceAPI->getProduct($productId);

                // Process with selected AI service
                $this->logger->debug("Processing with AI service", ['product_id' => $productId, 'service' => $this->aiServiceName]);
                $processedData = $this->aiService->analyzeAndRewriteProduct($productData);

                // Combine data for report, including product URL
                $reportData = [
                    'original' => [
                        'id' => $productId,
                        'title' => $productData['title'],
                        'description' => $productData['description'],
                        'url' => $productData['url'] ?? ''
                    ],
                    'rewritten' => [
                        'title' => $processedData['rewritten']['title'] ?? $productData['title'],
                        'description' => $processedData['rewritten']['description'] ?? $productData['description']
                    ]
                ];

                // Add to report
                $this->reportGenerator->addProduct($reportData);

                $this->processedCount++;
                $processedThisBatch++;
                $success = true;
                $this->logger->logProductSuccess(
                    $productId,
                    $productData['title'],
                    $processedData['rewritten']['title'] ?? 'N/A'
                );

            } catch (Exception $e) {
                $this->errorCount++;
                $errorsThisBatch++;
                $this->logger->logProductError($productId, $e->getMessage());

                // Add error to report
                $this->reportGenerator->addErrorProduct($productId, $e->getMessage());
            }

            // Save progress every 5 products or at the end
            if ((($i + 1) % 5 === 0) || ($i + 1 === $totalProducts)) {
                // batch_start_index/global_position should be globalStartIndex + $i + 1
                $this->saveProgress(
                    $allProductIds ?? $productIds,
                    $globalStartIndex + $i + 1,
                    $productId,
                    $processedThisBatch,
                    $errorsThisBatch
                );
            }

            // Add delay between products
            if ($i < $totalProducts - 1) {
                sleep(Config::WOOCOMMERCE_DELAY);
            }
        }
    }
    
    private function showProgress($current, $total, $productId)
    {
        $percentage = round(($current / $total) * 100);
        $barLength = 50;
        $filledLength = round(($current / $total) * $barLength);
        $bar = str_repeat('█', $filledLength) . str_repeat('░', $barLength - $filledLength);
        
        echo "\rProgress: [{$bar}] {$percentage}% ({$current}/{$total}) | Product ID: {$productId}";
        
        if ($current === $total) {
            echo "\n";
        }
    }
    
    private function saveProgress($productIds, $currentIndex, $lastProductId = null, $processedThisBatch = 0, $errorsThisBatch = 0)
    {
        $existingProgress = $this->loadProgress();
        $totalProducts = count($productIds);
        $progress = [
            'timestamp' => time(),
            'total_products' => $totalProducts,
            'processed' => $processedThisBatch, // Number processed in this batch
            'remaining' => $totalProducts - $currentIndex,
            'processed_count' => $this->processedCount, // Total successful
            'error_count' => $this->errorCount, // Total errors
            'session_id' => $existingProgress['session_id'] ?? uniqid('gmc_', true),
            'start_time' => $existingProgress['start_time'] ?? time(),
            'last_updated' => time(),
            'batch_start_index' => $currentIndex, // Next index to process
            'global_position' => $currentIndex,
            'batch_processed_successful' => $processedThisBatch,
            'batch_errors' => $errorsThisBatch
        ];
        if ($lastProductId !== null) {
            $progress['last_processed_product_id'] = $lastProductId;
        }
        file_put_contents(Config::PROGRESS_FILE, json_encode($progress, JSON_PRETTY_PRINT));
        $this->logger->debug("Progress saved", $progress);
    }
    
    private function loadProgress()
    {
        if (!file_exists(Config::PROGRESS_FILE)) {
            return null;
        }
        
        $progress = json_decode(file_get_contents(Config::PROGRESS_FILE), true);
        
        // Accept progress files as long as they contain a batch_start_index
        if (!$progress || !isset($progress['batch_start_index'])) {
            return null;
        }
        
        $this->logger->info("Progress loaded", $progress);
        return $progress;
    }
    
    private function clearProgress()
    {
        if (file_exists(Config::PROGRESS_FILE)) {
            unlink(Config::PROGRESS_FILE);
            $this->logger->info("Progress file cleared");
        }
    }
    
    private function generateFinalReport()
    {
        $summary = $this->reportGenerator->generateSummary();
        $readmeFile = $this->reportGenerator->createReadmeFile();
        
        $this->logger->info("Final report generated", [
            'output_file' => $this->reportGenerator->getOutputFile(),
            'readme_file' => $readmeFile,
            'summary' => $summary
        ]);
        
        // Display summary to console
        $this->displaySummary($summary);
    }
    
    private function displaySummary($summary)
    {
        echo "\n" . str_repeat("=", 60) . "\n";
        echo "GMC REWRITE PROCESS COMPLETED\n";
        echo str_repeat("=", 60) . "\n";
        echo "Total Products Processed: " . $summary['total_processed'] . "\n";
        echo "Successful: " . $summary['successful'] . "\n";
        echo "Errors: " . $summary['errors'] . "\n";
        echo "Compliance Improvements: " . $summary['compliance_improvements'] . "\n";
        echo "Average Before Score: " . $summary['average_before_score'] . "/10\n";
        echo "Average After Score: " . $summary['average_after_score'] . "/10\n";
        echo "Execution Time: " . $this->getExecutionTime() . "\n";
        echo "\nOutput Files:\n";
        echo "- Results: " . $this->reportGenerator->getOutputFile() . "\n";
        echo "- README: " . dirname($this->reportGenerator->getOutputFile()) . "/README.txt\n";
        echo str_repeat("=", 60) . "\n";
    }
    
    private function getExecutionTime()
    {
        $executionTime = microtime(true) - $this->startTime;
        $hours = floor($executionTime / 3600);
        $minutes = floor(($executionTime % 3600) / 60);
        $seconds = round($executionTime % 60, 2);
        
        if ($hours > 0) {
            return sprintf("%dh %dm %ss", $hours, $minutes, $seconds);
        } elseif ($minutes > 0) {
            return sprintf("%dm %ss", $minutes, $seconds);
        } else {
            return sprintf("%ss", $seconds);
        }
    }
    
    public function getStats()
    {
        return [
            'processed_count' => $this->processedCount,
            'error_count' => $this->errorCount,
            'execution_time' => $this->getExecutionTime(),
            'output_file' => $this->reportGenerator->getOutputFile()
        ];
    }
}

