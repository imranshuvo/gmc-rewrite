<?php
/**
 * WooCommerce REST API Client
 * 
 * Handles communication with WooCommerce REST API using official PHP client
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

// Include the WooCommerce REST API client
require_once __DIR__ . '/vendor/autoload.php';

use Automattic\WooCommerce\Client;

class WooCommerceAPI
{
    private $logger;
    private $woocommerce;
    private $retryCount = 0;
    
    public function __construct()
    {
        $this->logger = Logger::getInstance();
        
        // Initialize WooCommerce client
        $this->woocommerce = new Client(
            Config::WOOCOMMERCE_URL,
            Config::WOOCOMMERCE_CONSUMER_KEY,
            Config::WOOCOMMERCE_CONSUMER_SECRET,
            [
                'version' => 'wc/v3',
                'timeout' => 30,
                'verify_ssl' => true,
                'query_string_auth' => true
            ]
        );
    }
    
    public function getProduct($productId)
    {
        $this->logger->debug("Fetching product from WooCommerce", ['product_id' => $productId]);
        
        $startTime = microtime(true);
        
        try {
            $product = $this->woocommerce->get("products/$productId");
            $responseTime = round((microtime(true) - $startTime) * 1000);
            
            $this->logger->logApiCall('WooCommerce', "products/$productId", 'success', $responseTime);
            
            // Convert object to array if needed
            if (is_object($product)) {
                $product = json_decode(json_encode($product), true);
            }
            
            // Check if this is a variation - if so, get the parent product
            if (isset($product['parent_id']) && !empty($product['parent_id'])) {
                $this->logger->info("Product is a variation, fetching parent product", [
                    'variation_id' => $productId,
                    'parent_id' => $product['parent_id']
                ]);
                
                // Fetch the parent product instead
                $parentProduct = $this->woocommerce->get("products/" . $product['parent_id']);
                return $this->parseProductData($parentProduct, $product['parent_id']);
            }
            
            return $this->parseProductData($product, $productId);
            
        } catch (Exception $e) {
            $responseTime = round((microtime(true) - $startTime) * 1000);
            $this->logger->logApiCall('WooCommerce', "products/$productId", 'error', $responseTime);
            
            if (strpos($e->getMessage(), '404') !== false) {
                throw new Exception("Product not found: $productId");
            }
            
            throw new Exception("Failed to fetch product $productId: " . $e->getMessage());
        }
    }
    
    
    
    private function parseProductData($productData, $productId)
    {
        try {
            // Convert object to array if needed
            if (is_object($productData)) {
                $productData = json_decode(json_encode($productData), true);
            }
            
            // For GMC compliance, we only need the basics
            $parsedData = [
                'id' => $productData['id'],
                'title' => $productData['name'],
                'description' => $this->cleanDescription($productData['description']),
                'url' => $productData['permalink']
            ];
            
            $this->logger->debug("Product data parsed successfully", [
                'product_id' => $productId,
                'title_length' => strlen($parsedData['title']),
                'description_length' => strlen($parsedData['description'])
            ]);
            
            return $parsedData;
            
        } catch (Exception $e) {
            $this->logger->error("Error parsing product data", [
                'product_id' => $productId,
                'error' => $e->getMessage(),
                'raw_data' => substr(json_encode($productData), 0, 500)
            ]);
            throw $e;
        }
    }
    
    
    private function cleanDescription($description)
    {
        if (empty($description)) {
            return '';
        }
        
        // Keep all HTML formatting - don't strip tags
        // Only clean up excessive whitespace
        $cleaned = preg_replace('/\s+/', ' ', $description);
        $cleaned = trim($cleaned);
        
        return $cleaned;
    }
    
    
    public function testConnection()
    {
        $this->logger->info("Testing WooCommerce API connection");
        
        try {
            $products = $this->woocommerce->get("products", ['per_page' => 1]);
            
            if (!empty($products)) {
                $this->logger->info("WooCommerce API connection successful");
                return true;
            } else {
                $this->logger->error("WooCommerce API connection failed - no products returned");
                return false;
            }
        } catch (Exception $e) {
            $this->logger->error("WooCommerce API connection test failed", [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
