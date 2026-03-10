# Requirements

- PHP 8.0 or higher
- MySQL 5.7 or higher
- Web server (Nginx or Apache)
- Composer (for dependency management)

# Required PHP Extensions

- curl
- openssl
- mbstring
- json
- mysqli
- zip

# API Keys Required

- Google Gemini API Key (for AI content generation)
- Pexels API Key (for image sourcing)

# Installation Guide

## 1. Clone the Repository

```bash
git clone https://github.com/DikaArdnt/php-blog
```

## 2. Install Dependencies

Navigate to the project directory and install dependencies using Composer:

```bash
cd php-blog
composer install --no-dev --optimize-autoloader
```

## 2.5. Initial Configuration

> **Note:** While you can configure your web application via `/install.php`, it is **recommended** to set up the environment variables and web server configuration manually for better security and performance.


## 3. Configure Environment Variables

Copy the example environment file and edit it with your configuration:

```bash
cp .env.example .env
nano .env
```

Set your database credentials, API keys, and other necessary configurations in the `.env` file.

## 4. Configure app.json

Edit the `app.json` file to set the application name, version, and other metadata:

```json
{
  "site_title": "PHP Blog",
  "site_name": "PHP Blog",
  "site_description": "A simple blog platform built with PHP",
  "site_tags": "PHP, Blog, AI, Content Generation",
  ...
}
```

## 5. Configure Database
Create a new MySQL database and user for your blog:

```sql
CREATE DATABASE php_blog;
CREATE USER 'php_blog_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON php_blog.* TO 'php_blog_user'@'localhost';
FLUSH PRIVILEGES;
```

Import the initial database schema:

```bash
mysql -u php_blog_user -p php_blog < storage/database.sql
```

## 6. Nginx Configuration

If you are using Nginx, create a new configuration file for your site:

```bash
sudo nano /etc/nginx/sites-available/php-blog.conf
```

```bash
server {
   # Listen IPV4
   listen 80 default_server;

   # Listen IPV6
   listen [::]:80 default_server;

   server_name blog.test;

   root /www/wwwroot/php-blog/public;

   index index.php;

    # Main Location
   location / {
      try_files $uri $uri/ /index.php?$query_string;
   }

   # PHP-FPM Configuration
   location ~ \.php$ {
      include snippets/fastcgi-php.conf;
      fastcgi_pass unix:/run/php/php8.3-fpm.sock;
      # or: fastcgi_pass unix:/run/php/php-fpm.sock;
   }

   # Deny Access to dotfiles except .well-known
   location ~ /\.(?!well-known).* {
      deny all;
   }

   # Prohibit putting sensitive files in certificate verification directory
   if ($uri ~ "^/\.well-known/.*\.(php|jsp|py|js|css|lua|ts|go|zip|tar\.gz|rar|7z|sql|bak)$" ) {
      return 403;
   }

   # Logging
   access_log /www/wwwlogs/php-blog.log;
   error_log /www/wwwlogs/php-blog.error.log;
}
```

Activate the Nginx configuration:

```bash
sudo nginx -t
sudo nginx -s reload
```

## 7. Apache Configuration

If you are using Apache, create a new virtual host configuration file:

```bash
sudo nano /etc/apache2/sites-available/php-blog.conf
```

```bash
<VirtualHost *:80>
    ServerName blog.test
    DocumentRoot /www/wwwroot/php-blog/public

    <Directory /www/wwwroot/php-blog/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/php-blog.error.log
    CustomLog ${APACHE_LOG_DIR}/php-blog.access.log combined
</VirtualHost>
```

Activate the Apache configuration:

```bash
sudo a2ensite php-blog.conf
sudo systemctl reload apache2
```

## Final Steps
You should now be able to access your blog at `http://blog.test`. Follow the on-screen instructions to complete the
setup and start creating content!
