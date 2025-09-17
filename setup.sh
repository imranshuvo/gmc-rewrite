#!/bin/bash

echo "Setting up GMC Rewrite System..."
echo "================================="

# Check if composer is installed
if ! command -v composer &> /dev/null; then
    echo "❌ Composer is not installed. Please install Composer first."
    echo "Visit: https://getcomposer.org/download/"
    exit 1
fi

# Install WooCommerce PHP API client
echo "📦 Installing WooCommerce PHP API client..."
composer install --no-dev --optimize-autoloader

# Create necessary directories
echo "📁 Creating directories..."
mkdir -p logs output temp

# Set permissions
echo "🔐 Setting permissions..."
chmod 755 logs output temp
chmod +x gmc-rewrite.php

echo "✅ Setup completed successfully!"
echo ""
echo "Next steps:"
echo "1. Update config.php with your API credentials"
echo "2. Run: php gmc-rewrite.php -f your_gmc_problem_file.csv"
