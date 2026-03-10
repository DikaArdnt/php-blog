<?php

include __DIR__ . '/vendor/autoload.php';

use SparkPHP\App;

session_start();

$app = new App();

// Load existing config if available
if (file_exists(__DIR__ . '/app.json')) {
    $app->load_config(__DIR__ . '/app.json');
}

// If .env doesn't exist, copy from example
if (!file_exists(__DIR__ . '/.env')) {
    copy(__DIR__ . '/.env.example', __DIR__ . '/.env');
}

$dotenv = \Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

$currentStep = $_GET['step'] ?? 1;

function goToStep($step)
{
    header("Location: ?step=$step");
    exit;
}

function writeEnv($data)
{
    $content = file_get_contents(__DIR__ . '/.env');

    $content = preg_replace("/DB_HOST=.*/", "DB_HOST={$data['db_host']}", $content);
    $content = preg_replace("/DB_PORT=.*/", "DB_PORT={$data['db_port']}", $content);
    $content = preg_replace("/DB_USER=.*/", "DB_USER={$data['db_user']}", $content);
    $content = preg_replace("/DB_PASS=.*/", "DB_PASS={$data['db_pass']}", $content);
    $content = preg_replace("/DB_NAME=.*/", "DB_NAME={$data['db_name']}", $content);
    $content = preg_replace("/JWT_SECRET_KEY=.*/", "JWT_SECRET_KEY={$data['jwt_key']}", $content);
    $content = preg_replace("/PEXELS_API_KEY=.*/", "PEXELS_API_KEY={$data['pexels_key']}", $content);
    $content = preg_replace("/GEMINI_API_KEY=.*/", "GEMINI_API_KEY={$data['gemini_key']}", $content);
    $content = preg_replace("/CRON_JOB_KEY=.*/", "CRON_JOB_KEY={$data['cron_key']}", $content);

    file_put_contents(".env", $content);
}

function importSQL($mysqli, $file)
{
    $sql = file_get_contents($file);
    return $mysqli->multi_query($sql);
}

function createAdmin($mysqli, $name, $email, $pass)
{
    $password = password_hash($pass, PASSWORD_BCRYPT);
    $stmt = $mysqli->prepare("INSERT INTO users (name, email, password, role, email_verified) VALUES (?, ?, ?, 'admin', 1)");
    $stmt->bind_param("sss", $name, $email, $password);
    return $stmt->execute();
}

function existsAdmin($mysqli, $email)
{
    $stmt = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}

// Step handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ((int) $currentStep) {
        case 1:
            goToStep(2);
            break;
        case 2:
            $_SESSION['config'] = $_POST;
            writeEnv($_POST);
            goToStep(3);
            break;
        case 4:
            $conf = $_SESSION['config'];
            $mysqli = new mysqli($conf['db_host'], $conf['db_user'], $conf['db_pass'], $conf['db_name'], (int) $conf['db_port']);

            // Check if admin already exists
            if (!existsAdmin($mysqli, $_POST['admin_email'])) {
                // If fail ro create admin, go back to step 4 with error
                if (!createAdmin($mysqli, $_POST['admin_name'], $_POST['admin_email'], $_POST['admin_pass'])) {
                    $_SESSION['error'] = "Failed to create admin.";
                    goToStep(2);
                    exit;
                }
            }

            goToStep(5);
            break;
        case 5:
            $json = [
                "site_title" => $_POST['site_title'],
                "site_name" => $_POST['site_name'],
                "site_description" => $_POST['site_description'],
                "site_tags" => $_POST['site_tags'],
                "site_url" => $_POST['site_url'],
                "site_contact_email" => $_POST['site_contact_email'],
                "site_theme" => strtolower($_POST['site_theme']),
                "head_script" => trim($_POST['head_script']) !== '' ? $_POST['head_script'] : '<!-- head -->',
                "body_script" => trim($_POST['body_script']) !== '' ? $_POST['body_script'] : '<!-- body -->',
                "ads_script" => trim($_POST['ads_script']) !== '' ? $_POST['ads_script'] : '<!-- ads -->',
                "sidebar_script" => trim($_POST['sidebar_script']) !== '' ? $_POST['sidebar_script'] : '<!-- sidebar -->',
                "per_page" => $_POST['per_page'],
                "newsletter_current" => "",
                "newsletter_status" => "finished",
                "ai_config" => [
                    "words" => (int) $_POST['ai_words'],
                    "tone" => $_POST['ai_tone'],
                    "prompt" => ""
                ]
            ];

            file_put_contents("app.json", json_encode($json, JSON_PRETTY_PRINT));
            goToStep(6);
            break;
        case 6:
            header("Location: /");
            exit;
    }
}

?>
<!DOCTYPE html>
<html>

<head>
    <title>Install Script</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Parkinsans&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Parkinsans', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-100 text-gray-800">
    <div class="max-w-2xl mx-auto py-10 px-6">
        <h1 class="text-3xl font-bold mb-6">PHP Script Installer</h1>

        <?php if ($currentStep == 1): ?>
            <div class="bg-white p-6 rounded shadow">
                <h2 class="text-2xl font-semibold mb-4">Step 1: Requirements & Documentation</h2>

                <p class="mb-4 text-gray-700 text-base leading-relaxed">
                    Before continuing, please review the system requirements and prepare the necessary API keys.
                </p>

                <h3 class="text-lg font-semibold mb-2 mt-6">Server Requirements</h3>
                <ul class="list-disc list-inside mb-4 text-sm text-gray-800 leading-relaxed">
                    <li>PHP 8.0 or higher</li>
                    <li>MySQL 5.7 or higher</li>
                    <li>Enabled PHP Extensions: <code>curl</code>, <code>openssl</code>, <code>mbstring</code>,
                        <code>json</code>, <code>mysqli</code>, <code>zip</code>
                    </li>
                    <li>Password hashing via <strong>BCRYPT</strong> (default in PHP 7.4+)</li>
                </ul>

                <h3 class="text-lg font-semibold mb-2 mt-6">Required API Keys</h3>
                <ul class="list-disc list-inside mb-4 text-sm text-gray-800 leading-relaxed">
                    <li>
                        <strong>Pexels API Key</strong> – Used to fetch royalty-free images.<br>
                        <a href="https://www.pexels.com/api/" target="_blank"
                            class="text-blue-600 underline">https://www.pexels.com/api/</a>
                    </li>
                    <li class="mt-2">
                        <strong>Google Gemini API Key</strong> – Used for AI-based blog generation via Google AI Studio.<br>
                        <a href="https://aistudio.google.com/app/apikey" target="_blank"
                            class="text-blue-600 underline">https://aistudio.google.com/app/apikey</a>
                    </li>
                </ul>

                <h3 class="text-lg font-semibold mb-2 mt-6">Blog Generation</h3>
                <p class="text-sm text-gray-800 leading-relaxed">
                    This application can generate more than <strong>100 blog posts daily free of cost</strong> using AI and
                    image APIs. Make sure your API keys have sufficient usage limits.
                </p>

                <form method="post" class="mt-6">
                    <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Continue</button>
                </form>
            </div>

        <?php elseif ($currentStep == 2): ?>
            <div class="bg-white p-6 rounded shadow">
                <h2 class="text-xl font-semibold mb-4">Step 2: Configuration Setup</h2>
                <form method="post">
                    <input name="db_host" value="<?php echo $_ENV['DB_HOST'] ?? '' ?>" placeholder="Database Host"
                        class="w-full mb-4 px-3 py-2 border rounded" required>
                    <input name="db_user" value="<?php echo $_ENV['DB_USER'] ?? '' ?>" placeholder="Database User"
                        class="w-full mb-4 px-3 py-2 border rounded" required>
                    <input name="db_pass" value="<?php echo $_ENV['DB_PASS'] ?? '' ?>" placeholder="Database Password"
                        class="w-full mb-4 px-3 py-2 border rounded">
                    <input name="db_name" value="<?php echo $_ENV['DB_NAME'] ?? '' ?>" placeholder="Database Name"
                        class="w-full mb-4 px-3 py-2 border rounded" required>
                    <input name="db_port" value="<?php echo $_ENV['DB_PORT'] ?? '' ?>" placeholder="Database Port"
                        class="w-full mb-4 px-3 py-2 border rounded" required>
                    <input name="jwt_key" value="<?php echo $_ENV['JWT_SECRET_KEY'] ?? '' ?>" placeholder="JWT Secret Key"
                        class="w-full mb-4 px-3 py-2 border rounded" required>
                    <input name="pexels_key" value="<?php echo $_ENV['PEXELS_API_KEY'] ?? '' ?>"
                        placeholder="Pexels API Key" class="w-full mb-4 px-3 py-2 border rounded">
                    <input name="gemini_key" value="<?php echo $_ENV['GEMINI_API_KEY'] ?? '' ?>"
                        placeholder="Gemini API Key" class="w-full mb-4 px-3 py-2 border rounded">
                    <input name="cron_key" value="<?php echo $_ENV['CRON_JOB_KEY'] ?? '' ?>" placeholder="Cron Job Key"
                        class="w-full mb-4 px-3 py-2 border rounded">
                    <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Save and Continue</button>
                </form>
            </div>

        <?php elseif ($currentStep == 3): ?>
            <div class="bg-white p-6 rounded shadow">
                <h2 class="text-xl font-semibold mb-4">Step 3: Import Database</h2>
                <?php
                $conf = $_SESSION['config'];

                $mysqli = new mysqli($conf['db_host'], $conf['db_user'], $conf['db_pass'], '', (int) $conf['db_port']);

                // Try to create the database if it doesn't exist
                $dbname = $conf['db_name'];
                if (empty(mysqli_fetch_array($mysqli->query("SHOW DATABASES LIKE '$dbname'")))) {
                    if ($mysqli->query("CREATE DATABASE `" . $conf['db_name'] . "`")) {
                        $mysqli->select_db($conf['db_name']);
                    } else {
                        echo "<p class='text-red-600'>Database '{$conf['db_name']}' does not exist and could not be created: " . $mysqli->error . "</p>";
                        exit;
                    }
                }

                if ($mysqli->connect_error) {
                    echo "<p class='text-red-600'>Connection failed: {$mysqli->connect_error}</p>";
                } else {
                    if (importSQL($mysqli, __DIR__ . '/storage/database.sql')) {
                        echo "<p class='text-green-600'>Database imported successfully.</p>";
                        goToStep(4);
                    } else {
                        echo "<p class='text-red-600'>Database import failed.</p>";
                    }
                }
                ?>
            </div>

        <?php elseif ($currentStep == 4): ?>
            <div class="bg-white p-6 rounded shadow">
                <h2 class="text-xl font-semibold mb-4">Step 4: Create Admin User</h2>
                <?php if (!empty($_SESSION['error']))
                    echo "<p class='text-red-600 mb-4'>{$_SESSION['error']}</p>";
                unset($_SESSION['error']); ?>
                <form method="post">
                    <input name="admin_name" placeholder="Admin Name" class="w-full mb-4 px-3 py-2 border rounded" required>
                    <input name="admin_email" type="email" placeholder="Admin Email"
                        class="w-full mb-4 px-3 py-2 border rounded" required>
                    <input name="admin_pass" type="password" placeholder="Admin Password"
                        class="w-full mb-4 px-3 py-2 border rounded" required>
                    <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Create Admin</button>
                </form>
            </div>

        <?php elseif ($currentStep == 5): ?>
            <div class="bg-white p-6 rounded shadow">
                <h2 class="text-xl font-semibold mb-4">Step 5: Site Configuration</h2>
                <form method="post">
                    <input name="site_title" value="<?php echo $app->get_config('site_title', '') ?>"
                        placeholder="Site Title (e.g. AIBlog)" class="w-full mb-4 px-3 py-2 border rounded" required>
                    <input name="site_name" value="<?php echo $app->get_config('site_name', '') ?>"
                        placeholder="Site Name (short/brand)" class="w-full mb-4 px-3 py-2 border rounded" required>
                    <textarea name="site_description" placeholder="Short description about your site"
                        class="w-full mb-4 px-3 py-2 border rounded"><?php echo $app->get_config('site_description', '') ?></textarea>
                    <input name="site_tags" value="<?php echo $app->get_config('site_tags', '') ?>"
                        placeholder="Site Tags (comma separated)" class="w-full mb-4 px-3 py-2 border rounded">
                    <input name="site_url" value="<?php echo $app->get_config('site_url', '') ?>"
                        placeholder="Site URL (e.g. https://yourdomain.com)" class="w-full mb-4 px-3 py-2 border rounded"
                        required>
                    <input name="site_contact_email" value="<?php echo $app->get_config('site_contact_email', '') ?>"
                        placeholder="Contact Email (e.g. contact@domain.com)" class="w-full mb-4 px-3 py-2 border rounded">
                    <input name="site_newsletter_email" value="<?php echo $app->get_config('site_newsletter_email', '') ?>"
                        placeholder="Email for newsletters" class="w-full mb-4 px-3 py-2 border rounded">

                    <!-- Changed input to select -->
                    <select name="site_theme" class="w-full mb-4 px-3 py-2 border rounded" required>
                        <?php foreach (['programmer', 'retro', 'dark', 'blackboard', 'newspaper', 'paper'] as $theme): ?>
                            <option value="<?php echo $theme; ?>" <?php if (($app->get_config('site_theme', '') ?? '') === $theme)
                                                                        echo 'selected'; ?>>
                                <?php echo ucfirst($theme); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <input name="per_page" value="<?php echo $app->get_config('per_page', '') ?>"
                        placeholder="Posts per page (e.g. 4)" class="w-full mb-4 px-3 py-2 border rounded">
                    <textarea name="head_script" placeholder="Custom &lt;head&gt; scripts (e.g. Google Fonts, meta tags)"
                        class="w-full mb-4 px-3 py-2 border rounded"><?php echo $app->get_config('head_script', '') ?></textarea>
                    <textarea name="body_script" placeholder="Custom &lt;body&gt; scripts (e.g. analytics, widgets)"
                        class="w-full mb-4 px-3 py-2 border rounded"><?php echo $app->get_config('body_script', '') ?></textarea>
                    <textarea name="ads_script" placeholder="Ad scripts (e.g. Adsense or other ad networks)"
                        class="w-full mb-4 px-3 py-2 border rounded"><?php echo $app->get_config('ads_script', '') ?></textarea>
                    <textarea name="sidebar_script"
                        placeholder="Sidebar Scripts (e.g. Adsense or other ad networks) or promote something"
                        class="w-full mb-4 px-3 py-2 border rounded"><?php echo $app->get_config('sidebar_script', '') ?></textarea>
                    <input name="ai_words" value="<?php echo $app->get_config('ai_config.words', '') ?>"
                        placeholder="Words per AI blog post (e.g. 800)" class="w-full mb-4 px-3 py-2 border rounded">
                    <input name="ai_tone" value="<?php echo $app->get_config('ai_config.tone', '') ?>"
                        placeholder="Tone (e.g. human, friendly, informative)" class="w-full mb-4 px-3 py-2 border rounded">
                    <button class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Finish Setup</button>
                </form>

            </div>

        <?php elseif ($currentStep == 6): ?>
            <div class="bg-white p-6 rounded shadow">
                <p class="mt-2">Redirecting to your app...</p>
                <script>
                    setTimeout(function() {
                        window.location.href = "/";
                    }, 1500);
                </script>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>