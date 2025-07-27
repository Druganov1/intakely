#!/bin/bash

echo "Fixing PDF permissions in container..."

# Find all PDF files in the reports directory and fix permissions
find /app/storage/app/private/reports -name "*.pdf" -type f -exec chmod 644 {} \;

# Also fix any PDFs in public directory
find /app/storage/app/public -name "*.pdf" -type f -exec chmod 644 {} \;

# Set directory permissions
chmod 755 /app/storage/app/private/reports
chmod 755 /app/storage/app/public

# Ensure www-data owns the files
chown -R www-data:www-data /app/storage

echo "Permissions fixed!"

# List current permissions
echo "Current PDF permissions:"
ls -la /app/storage/app/private/reports/*.pdf 2>/dev/null || echo "No PDFs found in private/reports"
ls -la /app/storage/app/public/*.pdf 2>/dev/null || echo "No PDFs found in public" 