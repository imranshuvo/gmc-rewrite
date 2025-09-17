# GMC Rewrite System

A powerful command-line tool that analyzes and rewrites product titles and descriptions for Google Merchant Center compliance using OpenAI GPT-5.

## 🎯 Purpose

This system specifically addresses the "Personlig modgang i personligt tilpasset annoncering" (Personalized advertising restrictions) warnings in Google Merchant Center by:

- Analyzing product content for compliance issues
- Rewriting titles and descriptions to be GMC compliant
- Maintaining SEO value and product appeal
- Generating detailed reports for manual review

## 🚀 Features

- **Smart CSV Processing**: Extracts unique product IDs from GMC problem reports
- **WooCommerce Integration**: Fetches product data via REST API
- **AI-Powered Analysis**: Uses OpenAI GPT-5 for content analysis and rewriting
- **Comprehensive Logging**: Detailed progress tracking and error handling
- **Batch Processing**: Handles large product catalogs efficiently
- **Resume Capability**: Can restart from where it left off
- **Detailed Reports**: CSV output with before/after comparisons

## 📋 Requirements

- PHP 7.4 or higher
- cURL extension
- JSON extension
- WooCommerce REST API credentials
- OpenAI API key

## ⚙️ Installation

1. **Clone or download** the system to your local machine
2. **Configure API credentials** in `config.php`:
   ```php
   const WOOCOMMERCE_CONSUMER_KEY = 'your_consumer_key_here';
   const WOOCOMMERCE_CONSUMER_SECRET = 'your_consumer_secret_here';
   const OPENAI_API_KEY = 'your_openai_api_key_here';
   ```
3. **Make the script executable**:
   ```bash
   chmod +x gmc-rewrite.php
   ```

## 🔧 Configuration

Edit `config.php` to customize the system:

### WooCommerce Settings
- `WOOCOMMERCE_URL`: Your WooCommerce site URL
- `WOOCOMMERCE_CONSUMER_KEY`: REST API consumer key
- `WOOCOMMERCE_CONSUMER_SECRET`: REST API consumer secret

### OpenAI Settings
- `OPENAI_API_KEY`: Your OpenAI API key
- `OPENAI_MODEL`: Model to use (gpt-5)
- `OPENAI_MAX_TOKENS`: Maximum tokens per request
- `OPENAI_TEMPERATURE`: Response creativity (0.0-2.0)

### Processing Settings
- `WOOCOMMERCE_DELAY`: Delay between WooCommerce API calls (seconds)
- `OPENAI_DELAY`: Delay between OpenAI API calls (seconds)
- `MAX_RETRIES`: Number of retry attempts for failed requests

## 📖 Usage

### Basic Usage
```bash
php gmc-rewrite.php -f /path/to/your/gmc-problem-file.csv
```

### Example
```bash
php gmc-rewrite.php -f /home/user/Downloads/produktproblemer_2025-09-17_12_07_56.csv
```

### Help
```bash
php gmc-rewrite.php --help
```

## 📊 Input Format

The system expects a CSV file from Google Merchant Center with these columns:
- `Vare-id`: Product ID
- `Titel`: Product title
- `Problemtitel`: Problem type (must be "Personlig modgang i personligt tilpasset annoncering")

## 📈 Output

The system generates:

### 1. CSV Report (`output/gmc_rewrite_results.csv`)
Contains before/after data for each product:
- Product ID and URL
- Original and rewritten titles/descriptions
- Compliance scores
- Issues found and changes made
- Processing status

### 2. README File (`output/README.txt`)
Summary and instructions for using the results

### 3. Log Files (`logs/`)
- `gmc_rewrite.log`: Detailed processing log
- `progress.json`: Real-time progress tracking

## 🔄 Process Flow

1. **CSV Parsing**: Extracts unique product IDs from GMC problem report
2. **API Testing**: Validates WooCommerce and OpenAI connections
3. **Product Processing**: For each product:
   - Fetches data from WooCommerce
   - Analyzes content with OpenAI
   - Rewrites content for compliance
   - Saves results to report
4. **Report Generation**: Creates final CSV and summary files

## 🛠️ Error Handling

The system includes robust error handling:
- **API Failures**: Retries with exponential backoff
- **Missing Products**: Logs errors and continues processing
- **Rate Limiting**: Automatic delays between API calls
- **Data Validation**: Validates all inputs and outputs
- **Resume Capability**: Can restart from last processed product

## 📝 Logging

Comprehensive logging system with multiple levels:
- **DEBUG**: Detailed API calls and data processing
- **INFO**: General progress and status updates
- **WARNING**: Non-critical issues and fallbacks
- **ERROR**: Processing errors and API failures
- **CRITICAL**: System failures and fatal errors

## 🔒 Security

- API credentials stored in configuration file
- No sensitive data logged
- Secure API communication with SSL
- Input validation and sanitization

## 📊 Performance

- **Sequential Processing**: One product at a time for data integrity
- **Rate Limiting**: Configurable delays to prevent API limits
- **Memory Management**: Efficient memory usage for large datasets
- **Progress Tracking**: Real-time progress display

## 🚨 Troubleshooting

### Common Issues

1. **"Configuration Errors"**
   - Check API credentials in `config.php`
   - Verify WooCommerce REST API is enabled

2. **"WooCommerce API connection failed"**
   - Verify site URL and credentials
   - Check if REST API is accessible

3. **"OpenAI API connection failed"**
   - Verify API key is valid
   - Check account has sufficient credits

4. **"No valid product IDs found"**
   - Ensure CSV has correct format
   - Check for "Personlig modgang i personligt tilpasset annoncering" problem type

### Debug Mode

Enable debug logging by changing in `config.php`:
```php
const CURRENT_LOG_LEVEL = 'DEBUG';
```

## 📞 Support

For issues and questions:
1. Check the log files for detailed error information
2. Verify all configuration settings
3. Test API connections individually
4. Review the troubleshooting section

## 📄 License

This system is proprietary software. All rights reserved.

## 🔄 Version History

### v1.0.0
- Initial release
- WooCommerce REST API integration
- OpenAI GPT-5 integration
- CSV processing and report generation
- Comprehensive logging and error handling

