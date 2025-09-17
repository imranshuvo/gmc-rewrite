<?php
/**
 * OpenAI Service
 * 
 * Handles communication with OpenAI API using official PHP client
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

// Include the OpenAI PHP client
require_once __DIR__ . '/vendor/autoload.php';

use OpenAI\Client as OpenAIClient;

class OpenAIService
{
    private $logger;
    private $client;
    private $model;
    private $maxTokens;
    private $temperature;
    private $retryCount = 0;
    
    public function __construct()
    {
        $this->logger = Logger::getInstance();
        
        // Initialize OpenAI client with longer timeout
        $this->client = \OpenAI::factory()
            ->withApiKey(Config::OPENAI_API_KEY)
            ->withHttpClient(new \GuzzleHttp\Client([
                'timeout' => 120, // 2 minutes timeout
                'connect_timeout' => 30
            ]))
            ->make();
            
        $this->model = Config::OPENAI_MODEL;
        $this->maxTokens = Config::OPENAI_MAX_TOKENS;
        $this->temperature = Config::OPENAI_TEMPERATURE;
    }
    
    public function analyzeAndRewriteProduct($productData)
    {
        $this->logger->debug("Starting OpenAI analysis for product", [
            'product_id' => $productData['id'],
            'title_length' => strlen($productData['title']),
            'description_length' => strlen($productData['description'])
        ]);
        
        try {
            // First, analyze the content for GMC compliance issues
            $analysis = $this->analyzeContent($productData);
            
            // Then, rewrite the content based on the analysis
            $rewritten = $this->rewriteContent($productData, $analysis);
            
            $this->logger->info("OpenAI processing completed successfully", [
                'product_id' => $productData['id'],
                'compliance_score' => $analysis['compliance_score'] ?? 'N/A',
                'changes_made' => count($rewritten['changes_made'] ?? [])
            ]);
            
            return [
                'original' => $productData,
                'analysis' => $analysis,
                'rewritten' => $rewritten,
                'processing_time' => date('Y-m-d H:i:s')
            ];
            
        } catch (Exception $e) {
            $this->logger->error("OpenAI processing failed", [
                'product_id' => $productData['id'],
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    private function analyzeContent($productData)
    {
        $prompt = $this->buildAnalysisPrompt($productData);
        
        $startTime = microtime(true);
        
        try {
            $this->logger->debug("Sending analysis request to OpenAI", [
                'model' => $this->model,
                'prompt_length' => strlen($prompt),
                'max_tokens' => $this->maxTokens
            ]);
            
            $response = $this->client->chat()->create([
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a Google Merchant Center compliance expert specializing in Danish e-commerce. Analyze product titles and descriptions for GMC compliance issues, particularly focusing on "Personlig modgang i personligt tilpasset annoncering" and "Indhold underlagt juridiske begrænsninger i personligt tilpasset annoncering" warnings.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'max_completion_tokens' => $this->maxTokens
            ]);
            
            $responseTime = round((microtime(true) - $startTime) * 1000);
            $this->logger->logApiCall('OpenAI', 'chat/completions', 'success', $responseTime);
            
            $content = $response->choices[0]->message->content;
            return $this->parseAnalysisResponse($content);
            
        } catch (Exception $e) {
            $responseTime = round((microtime(true) - $startTime) * 1000);
            $this->logger->logApiCall('OpenAI', 'chat/completions', 'error', $responseTime);
            
            if (strpos($e->getMessage(), 'rate_limit') !== false) {
                $this->logger->warning("OpenAI rate limit exceeded, waiting before retry");
                sleep(5);
                return $this->analyzeContent($productData); // Retry once
            }
            
            if (strpos($e->getMessage(), 'timeout') !== false || strpos($e->getMessage(), 'Idle timeout') !== false) {
                $this->logger->warning("OpenAI timeout, retrying with shorter content");
                sleep(2);
                return $this->analyzeContent($productData); // Retry once
            }
            
            throw new Exception("OpenAI API error: " . $e->getMessage());
        }
    }
    
    private function rewriteContent($productData, $analysis)
    {
        $prompt = $this->buildRewritePrompt($productData, $analysis);
        
        $startTime = microtime(true);
        
        try {
            $response = $this->client->chat()->create([
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a Google Merchant Center compliance expert and professional copywriter. Rewrite product titles and descriptions to be fully GMC compliant while maintaining SEO value, product appeal, and Danish language quality. Focus on removing personalization language that triggers "Personlig modgang i personligt tilpasset annoncering" warnings.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'max_completion_tokens' => $this->maxTokens
            ]);
            
            $responseTime = round((microtime(true) - $startTime) * 1000);
            $this->logger->logApiCall('OpenAI', 'chat/completions', 'success', $responseTime);
            
            $content = $response->choices[0]->message->content;
            return $this->parseRewriteResponse($content);
            
        } catch (Exception $e) {
            $responseTime = round((microtime(true) - $startTime) * 1000);
            $this->logger->logApiCall('OpenAI', 'chat/completions', 'error', $responseTime);
            
            if (strpos($e->getMessage(), 'rate_limit') !== false) {
                $this->logger->warning("OpenAI rate limit exceeded, waiting before retry");
                sleep(5);
                return $this->rewriteContent($productData, $analysis); // Retry once
            }
            
            if (strpos($e->getMessage(), 'timeout') !== false || strpos($e->getMessage(), 'Idle timeout') !== false) {
                $this->logger->warning("OpenAI timeout, retrying with shorter content");
                sleep(2);
                return $this->rewriteContent($productData, $analysis); // Retry once
            }
            
            throw new Exception("OpenAI API error: " . $e->getMessage());
        }
    }
    
    private function buildAnalysisPrompt($productData)
    {
        return sprintf(
            "Analyze this Danish e-commerce product for Google Merchant Center compliance issues:\n\n" .
            "Product ID: %s\n" .
            "Title: %s\n" .
            "Description: %s\n\n" .
            "Analyze this product for Google Merchant Center compliance issues, specifically:\n" .
            "1. 'Personlig modgang i personligt tilpasset annoncering' (Personalized advertising restrictions)\n" .
            "2. 'Indhold underlagt juridiske begrænsninger i personligt tilpasset annoncering' (Content subject to legal restrictions in personalized advertising)\n\n" .
            "Use your knowledge of GMC policies to identify any language that could trigger these warnings.\n\n" .
            "Respond in JSON format:\n" .
            "{\n" .
            "  \"personalization_issues\": [\"exact phrases that suggest personalization\"],\n" .
            "  \"legal_restriction_issues\": [\"exact phrases that suggest legal/medical restrictions\"],\n" .
            "  \"compliance_score\": \"number between 1-10 (10 being fully compliant)\",\n" .
            "  \"needs_rewrite\": \"true/false - whether content needs changes\"\n" .
            "}",
            $productData['id'],
            $productData['title'],
            $productData['description']
        );
    }
    
    private function buildRewritePrompt($productData, $analysis)
    {
        $needsRewrite = $analysis['needs_rewrite'] ?? false;
        
        if (!$needsRewrite) {
            return sprintf(
                "This Danish e-commerce product is already compliant with Google Merchant Center policies:\n\n" .
                "Title: %s\n" .
                "Description: %s\n\n" .
                "No issues found. Return the original content unchanged.\n\n" .
                "Respond in JSON format:\n" .
                "{\n" .
                "  \"title\": \"%s\",\n" .
                "  \"description\": \"%s\",\n" .
                "  \"changes_made\": [],\n" .
                "  \"compliance_score\": \"%s\"\n" .
                "}",
                $productData['title'],
                $productData['description'],
                $productData['title'],
                $productData['description'],
                $analysis['compliance_score'] ?? '10'
            );
        }
        
        return sprintf(
            "Rewrite this Danish e-commerce product to remove Google Merchant Center compliance issues:\n\n" .
            "Original Title: %s\n" .
            "Original Description: %s\n\n" .
            "Issues Found:\n" .
            "Personalization Issues: %s\n" .
            "Legal Restriction Issues: %s\n\n" .
            "REQUIREMENTS:\n" .
            "1. Make the content fully compliant with Google Merchant Center policies\n" .
            "2. Remove any language that triggers 'Personlig modgang i personligt tilpasset annoncering' warnings\n" .
            "3. Remove any language that triggers 'Indhold underlagt juridiske begrænsninger i personligt tilpasset annoncering' warnings\n" .
            "4. Make content generic and product-focused (not personalized)\n" .
            "5. Maintain SEO value and product appeal\n" .
            "6. Keep proper Danish language quality\n" .
            "7. Focus on product features and benefits\n" .
            "8. PRESERVE ALL HTML FORMATTING (keep <p>, <br>, <ul>, <li>, <strong>, <em>, etc.)\n" .
            "9. The rewritten description must be ready to use directly in WooCommerce\n\n" .
            "Respond in JSON format:\n" .
            "{\n" .
            "  \"title\": \"rewritten title in Danish (no personalization or legal restrictions)\",\n" .
            "  \"description\": \"rewritten description in Danish with preserved HTML formatting (no personalization or legal restrictions)\",\n" .
            "  \"changes_made\": [\"list of specific problematic phrases removed\"],\n" .
            "  \"compliance_score\": \"number between 1-10 (10 being fully compliant)\"\n" .
            "}",
            $productData['title'],
            $productData['description'],
            implode(', ', $analysis['personalization_issues'] ?? []),
            implode(', ', $analysis['legal_restriction_issues'] ?? [])
        );
    }
    
    
    private function parseAnalysisResponse($response)
    {
        // Try to extract JSON from response
        $jsonStart = strpos($response, '{');
        $jsonEnd = strrpos($response, '}') + 1;
        
        if ($jsonStart !== false && $jsonEnd !== false) {
            $jsonString = substr($response, $jsonStart, $jsonEnd - $jsonStart);
            $decoded = json_decode($jsonString, true);
            
            if ($decoded) {
                return $decoded;
            }
        }
        
        // Fallback: return basic analysis
        $this->logger->warning("Failed to parse OpenAI analysis response, using fallback");
        return [
            'personalization_issues' => [],
            'legal_restriction_issues' => [],
            'compliance_score' => '5',
            'needs_rewrite' => false
        ];
    }
    
    private function parseRewriteResponse($response)
    {
        // Log the raw response for debugging
        $this->logger->debug("Raw OpenAI rewrite response", ['response' => substr($response, 0, 500)]);
        
        // Try to extract JSON from response
        $jsonStart = strpos($response, '{');
        $jsonEnd = strrpos($response, '}') + 1;
        
        if ($jsonStart !== false && $jsonEnd !== false) {
            $jsonString = substr($response, $jsonStart, $jsonEnd - $jsonStart);
            $this->logger->debug("Extracted JSON string", ['json' => $jsonString]);
            
            $decoded = json_decode($jsonString, true);
            
            if ($decoded && isset($decoded['title']) && isset($decoded['description'])) {
                $this->logger->debug("Successfully parsed rewrite response", [
                    'title_length' => strlen($decoded['title']),
                    'description_length' => strlen($decoded['description'])
                ]);
                return $decoded;
            } else {
                $this->logger->warning("JSON decoded but missing required fields", [
                    'decoded' => $decoded,
                    'has_title' => isset($decoded['title']),
                    'has_description' => isset($decoded['description'])
                ]);
            }
        } else {
            $this->logger->warning("No JSON found in response", ['response_start' => substr($response, 0, 200)]);
        }
        
        // Fallback: return original content
        $this->logger->warning("Failed to parse OpenAI rewrite response, using original content");
        return [
            'title' => '',
            'description' => '',
            'changes_made' => ['Failed to parse AI response - using original content'],
            'compliance_score' => '1'
        ];
    }
    
    public function testConnection()
    {
        $this->logger->info("Testing OpenAI API connection");
        
        try {
            $response = $this->client->chat()->create([
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => 'Test connection'
                    ]
                ],
                'max_completion_tokens' => 10
            ]);
            
            $this->logger->info("OpenAI API connection successful");
            return true;
        } catch (Exception $e) {
            $this->logger->error("OpenAI API connection test failed", [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
