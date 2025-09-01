#!/bin/bash

# Create storage directories
mkdir -p storage/app
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p storage/framework/cache

# Copy database to storage if exists
if [ -f "database/database.sqlite" ]; then
    cp database/database.sqlite storage/app/database.sqlite
fi

# Set permissions
chmod -R 775 storage
chmod -R 775 bootstrap/cache

# Install dependencies
composer install --optimize-autoloader --no-dev

# Run migrations
php artisan migrate --force

# Cache config for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Build completed successfully!"