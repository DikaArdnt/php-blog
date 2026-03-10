<?php

// Redirect to installer if app.json does not exist
if (!file_exists(__DIR__ . '/app.json')) {
    header('Location: /install.php');
    exit();
}

// Redirect to installer if .env does not exist
if (!file_exists(__DIR__ . '/.env')) {
    header('Location: /install.php');
    exit();
}

// Autoload dependencies
include __DIR__ . '/vendor/autoload.php';

$root = __DIR__;

use SparkPHP\App;
use App\Users;
use App\Views;
use App\Blog;
use App\Process;
use App\Captcha;

// Load environment variables
$dotenv = \Dotenv\Dotenv::createImmutable($root);
$dotenv->load();

$app = new App();
$app->set_errors_handler(display: true);

$app->load_config("$root/app.json");
$app->views("$root/views");
$app->database($_ENV['DB_HOST'], $_ENV['DB_USER'], $_ENV['DB_PASS'], $_ENV['DB_NAME'], $_ENV['DB_PORT']);
$app->set_jwt_secret($_ENV['JWT_SECRET_KEY']);

$users = new Users($app);
$views = new Views($app);
$blog = new Blog($app);
$process = new Process($app);

$app->use($users->authenticate());

// GET Requests
$app->add('GET', '/phpinfo', function () {
    phpinfo();
}, [$users->authorization(['admin'])]);

/**
 * Optimize SEO Routes
 */
$app->add('GET', '/manifest.webmanifest', [$views, 'manifest']);
$app->add('GET', '/sitemap', [$views, 'sitemap']);
$app->add('GET', '/rss', [$views, 'rss']);

/**
 * Home and Public Routes
 */
$app->add('GET', '/', [$views, 'home']);

$app->add('GET', '/categories', [$views, 'categories']);
$app->add('GET', '/list/:page', [$views, 'list']);

$app->add('GET', '/posts/:slug', [$views, 'read']);
$app->add('GET', '/page/:page', [$views, 'page']);

$app->add('GET', '/contact', [$views, 'contact']);
$app->add('GET', '/newsletter', [$views, 'newsletter']);

/**
 * Anti Bot Routes
 */
$app->add('GET', '/captcha/generate', [new Captcha(), 'generate']);

/**
 * Authentication Routes
 */
$app->add('GET', '/login', [$views, 'signin']);
$app->add('GET', '/register', [$views, 'signup']);
$app->add('GET', '/logout', [$users, 'signout']);
$app->add('POST', '/login', [$users, 'signin']);
$app->add('POST', '/register', [$users, 'signup']);

/**
 * Admin Routes
 */
$app->add('GET', '/admin/dashboard/', [$views, 'dashboard'], [$users->authorization(['admin'])]);
$app->add('GET', '/admin/subscribers', [$views, 'subscribers'], [$users->authorization(['admin'])]);
$app->add('GET', '/admin/articles', [$views, 'articles'], [$users->authorization(['admin'])]);
$app->add('GET', '/admin/articles/:page', [$views, 'articles'], [$users->authorization(['admin'])]);
$app->add('GET', '/admin/settings', [$views, 'settings'], [$users->authorization(['admin'])]);
$app->add('GET', '/admin/categories', [$views, 'categories'], [$users->authorization(['admin'])]);
$app->add('GET', '/admin/editor', [$views, 'editor'], [$users->authorization(['admin'])]);
$app->add('GET', '/admin/editor/:slug', [$views, 'editor'], [$users->authorization(['admin'])]);
$app->add('GET', '/admin/mails', [$views, 'mails'], [$users->authorization(['admin'])]);

/**
 * CRON Jobs
 */
$app->add('GET', '/auto/titles/:key', [$blog, 'generate_titles']);
$app->add('GET', '/auto/articles/:key', [$blog, 'generate_articles']);
$app->add('GET', '/auto/newsletter/:key', [$process, 'send_newsletter']);

/**
 * Processer
 */
$app->add('POST', '/process/contact', [$process, 'contact']);
$app->add('POST', '/process/newsletter', [$process, 'newsletter']);
$app->add('GET', '/process/newsletter/delete', [$process, 'delete_newsletter'], [$users->authorization(['admin'])]);
$app->add('GET', '/process/delete/mail/:id', [$process, 'delete_mail'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/generate', [$blog, 'generate_articles'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/categories', [$process, 'categories'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/settings', [$process, 'settings'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/delete/newsletter/:id', [$process, 'delete_subscriber'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/delete/article/:id', [$process, 'delete_article'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/delete/category/:slug', [$process, 'delete_category'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/edit/:slug', [$process, 'save'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/newsletter/publish', [$process, 'publish_newsletter'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/create', [$process, 'save'], [$users->authorization(['admin'])]);
$app->add('POST', '/process/update', [$process, 'update'], [$users->authorization(['admin'])]);

// Error Pages
$app->add('GET', '/404', [$views, 'page404']);
$app->add('GET', '/error', [$views, 'pageError']);

$app->run();
