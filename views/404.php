<!DOCTYPE html>
<html lang="en">
<head>
  <title>404 - Page Not Found</title>
    <?php $load('partials/head_config', [ 'site_theme' => $site_theme ]) ?>
</head>
<body>
    <div class="container">
        <div class="logo">
            <?php
              $filename = str_replace('/views', '/public/logo.png', dirname(__DIR__));
              $site_logo = file_exists($filename) ? '/logo.png' : null;
              
              if ($site_logo) {
                echo '<img src="' . $site_logo . '" alt="Site Logo" class="logo-img">';
              }
            ?>
            <h1>
              <a href="/" style="text-decoration: none; color: inherit;"><?= $site_title ?></a>
            </h1>
        </div>
        <div class="article_card" style="margin: 6rem 0rem 2rem">
            <div class="article_content" style="text-align: center;">
                <h1>404 | Page Not Found</h1>
                <p class="subtitle">Sorry, the page you are looking for does not exist or has been moved.</p>
            </div>
        </div>
        <a href="/" class="btn-primary" style="text-decoration: none; display: block; margin: auto; width: fit-content;">Go to Home</a>
    </div>
</body>
</html>
