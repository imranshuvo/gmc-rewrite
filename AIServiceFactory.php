<?php
/**
 * AI Service Factory
 * 
 * Creates and manages AI service instances based on configuration
 * 
 * @author Senior Software Architect
 * @version 1.0.0
 */

class AIServiceFactory
{
    private static $instances = [];
    
    public static function create($service = null)
    {
        $service = $service ?: Config::getAIService();
        
        if (!isset(self::$instances[$service])) {
            // Only OpenAI is supported now
            self::$instances[$service] = new OpenAIService();
        }
        
        return self::$instances[$service];
    }
    
    public static function getAvailableServices()
    {
        return ['openai'];
    }
    
    public static function getServiceInfo($service = null)
    {
        $service = $service ?: Config::getAIService();
        
        return [
            'name' => 'OpenAI',
            'model' => Config::OPENAI_MODEL,
            'description' => 'Direct OpenAI API access'
        ];
    }
}
