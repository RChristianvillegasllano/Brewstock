FROM php:8.2-apache

# Install system dependencies and PHP extensions commonly needed
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    zip \
    unzip \
    git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd pdo pdo_mysql mysqli

# Enable Apache mod_rewrite (essential for routing if using frameworks)
RUN a2enmod rewrite

# Set the working directory inside the container
WORKDIR /var/www/html

# Expose port 80
EXPOSE 80