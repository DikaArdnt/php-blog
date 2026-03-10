<!DOCTYPE html>
<html lang="en">
<head>
  <title><?= $site_title ?> | Error Occurred</title>
  <?php $load('partials/head_config', ['site_theme' => $site_theme]) ?>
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

    <div class="article_card" style="margin: 6rem 0 2rem;">
      <div class="article_content" style="text-align: center;">
        <h1>Oops!</h1>
        <p class="subtitle">An unexpected error occurred. Please try again later.</p>
        <p style="color: gray; font-size: 0.9rem; margin-top: 1rem;">
          The webmaster has been informed. If this continues, please contact support.
        </p>
      </div>
    </div>

    <a href="/" class="btn-primary" style="text-decoration: none; display: block; margin: auto; width: fit-content;">Go to Home</a>
  </div>
</body>
</html>
