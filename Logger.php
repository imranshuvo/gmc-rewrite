<?php
/**
 * GMC Rewrite System Logger
 * 
 * Comprehensive logging system for tracking progress, errors, and statistics
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

class Logger
{
    private static $instance = null;
    private $logFile;
    private $progressFile;
    private $logLevel;
    
    private function __construct()
    {
        $this->logFile = 'logs/gmc_rewrite.log';
        $this->progressFile = 'logs/progress.json';
        $this->logLevel = Config::CURRENT_LOG_LEVEL;
        
        // Create logs directory if it doesn't exist
        if (!file_exists('logs')) {
            mkdir('logs', 0755, true);
        }
    }
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function log($level, $message, $context = [])
    {
        $levelValue = Config::LOG_LEVELS[$level] ?? 1;
        $currentLevelValue = Config::LOG_LEVELS[$this->logLevel] ?? 1;
        
        if ($levelValue < $currentLevelValue) {
            return;
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' | Context: ' . json_encode($context) : '';
        $logEntry = "[$timestamp] [$level] $message$contextStr" . PHP_EOL;
        
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Also output to console for real-time monitoring
        $this->consoleOutput($level, $message, $context);
    }
    
    private function consoleOutput($level, $message, $context = [])
    {
        $colors = [
            'DEBUG' => "\033[37m",    // White
            'INFO' => "\033[32m",     // Green
            'WARNING' => "\033[33m",  // Yellow
            'ERROR' => "\033[31m",    // Red
            'CRITICAL' => "\033[35m"  // Magenta
        ];
        
        $reset = "\033[0m";
        $color = $colors[$level] ?? $colors['INFO'];
        
        echo $color . "[$level] " . $message . $reset . PHP_EOL;
        
        if (!empty($context)) {
            echo "    Context: " . json_encode($context, JSON_PRETTY_PRINT) . PHP_EOL;
        }
    }
    
    public function debug($message, $context = [])
    {
        $this->log('DEBUG', $message, $context);
    }
    
    public function info($message, $context = [])
    {
        $this->log('INFO', $message, $context);
    }
    
    public function warning($message, $context = [])
    {
        $this->log('WARNING', $message, $context);
    }
    
    public function error($message, $context = [])
    {
        $this->log('ERROR', $message, $context);
    }
    
    public function critical($message, $context = [])
    {
        $this->log('CRITICAL', $message, $context);
    }
    
    public function updateProgress($current, $total, $productId = null, $status = 'processing')
    {
        // Load existing progress to preserve global tracking
        $existingProgress = [];
        if (file_exists($this->progressFile)) {
            $existingProgress = json_decode(file_get_contents($this->progressFile), true) ?? [];
        }
        
        // Calculate correct global position
        $batchStart = $existingProgress['batch_start_index'] ?? 0;
        $globalPosition = $batchStart + $current;
        $totalProducts = $existingProgress['total_products'] ?? 144;
        
        // Use the same format as GMCProcessor for consistency
        $progress = [
            'timestamp' => time(),
            'total_products' => $totalProducts, // Always 144
            'processed' => $current, // Current batch progress
            'remaining' => $totalProducts - $globalPosition, // Simple math: 144 - current position
            'processed_count' => $existingProgress['processed_count'] ?? 0, // Preserve global count
            'error_count' => $existingProgress['error_count'] ?? 0, // Preserve global count
            'current_product_id' => $productId,
            'status' => $status,
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'batch_start_index' => $batchStart,
            'global_position' => $globalPosition
        ];
        
        file_put_contents($this->progressFile, json_encode($progress, JSON_PRETTY_PRINT), LOCK_EX);
        
        // Display progress bar
        $this->displayProgressBar($current, $total, $productId);
    }
    
    private function displayProgressBar($current, $total, $productId = null)
    {
        $percentage = round(($current / $total) * 100, 1);
        $barLength = 50;
        $filledLength = round(($barLength * $current) / $total);
        
        $bar = str_repeat('█', $filledLength) . str_repeat('░', $barLength - $filledLength);
        
        $productInfo = $productId ? " | Product ID: $productId" : "";
        
        echo "\r\033[KProgress: [$bar] $percentage% ($current/$total)$productInfo";
        
        if ($current >= $total) {
            echo PHP_EOL;
        }
    }
    
    public function logProductError($productId, $error, $context = [])
    {
        $this->error("Product ID $productId failed", array_merge($context, ['error' => $error]));
    }
    
    public function logProductSuccess($productId, $originalTitle, $rewrittenTitle)
    {
        $this->info("Product ID $productId processed successfully", [
            'original_title' => substr($originalTitle, 0, 50) . '...',
            'rewritten_title' => substr($rewrittenTitle, 0, 50) . '...'
        ]);
    }
    
    public function logApiCall($service, $endpoint, $status, $responseTime = null)
    {
        $context = [
            'service' => $service,
            'endpoint' => $endpoint,
            'status' => $status
        ];
        
        if ($responseTime !== null) {
            $context['response_time'] = $responseTime . 'ms';
        }
        
        $this->debug("API Call: $service", $context);
    }
    
    public function getProgress()
    {
        if (file_exists($this->progressFile)) {
            return json_decode(file_get_contents($this->progressFile), true);
        }
        return null;
    }
    
    public function resetProgress()
    {
        if (file_exists($this->progressFile)) {
            unlink($this->progressFile);
        }
    }
    
    public function getLogStats()
    {
        if (!file_exists($this->logFile)) {
            return [];
        }
        
        $logContent = file_get_contents($this->logFile);
        $lines = explode("\n", $logContent);
        
        $stats = [
            'total_lines' => count($lines),
            'debug' => 0,
            'info' => 0,
            'warning' => 0,
            'error' => 0,
            'critical' => 0
        ];
        
        foreach ($lines as $line) {
            if (strpos($line, '[DEBUG]') !== false) $stats['debug']++;
            if (strpos($line, '[INFO]') !== false) $stats['info']++;
            if (strpos($line, '[WARNING]') !== false) $stats['warning']++;
            if (strpos($line, '[ERROR]') !== false) $stats['error']++;
            if (strpos($line, '[CRITICAL]') !== false) $stats['critical']++;
        }
        
        return $stats;
    }
}
