<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" type="text/css" href="/css/themes/<?= $site_theme ?>.css">
<link rel="stylesheet" type="text/css" href="/css/themes/default.css">
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="stylesheet" href="/css/fontawesome/all.min.css">

<?php $home = $_SERVER['SERVER_PROTOCOL'] . '://' . $_SERVER['HTTP_HOST']; ?>

<?php if (!empty($seo) && is_object($seo)): ?>
   <?php if (isset($seo->title)): ?>
      <title><?= htmlspecialchars($seo->title) ?></title>
   <?php endif; ?>

   <!-- Basic Meta Tags -->
   <link rel="sitemap" href="/sitemap-index.xml" />
   <link rel="manifest" href="/manifest.webmanifest" />

   <?php if (!empty($seo->tags) && is_array($seo->tags)): ?>
      <meta name="keywords" content="<?= htmlspecialchars(implode(', ', $seo->tags)) ?>" />
   <?php endif; ?>

   <?php if (isset($seo->image)): ?>
      <meta name="image" content="<?= $seo->image ?>" />
   <?php endif; ?>

   <?php if (isset($seo->description)): ?>
      <meta name="description" content="<?= $seo->description ?>">
   <?php endif; ?>

   <?php if (isset($seo->author)): ?>
      <meta name="author" content="<?= $seo->author ?>">
   <?php endif; ?>

   <meta name="robots" content="index, follow">

   <!-- Open Graph Meta Tags (for Facebook, LinkedIn, etc.) -->
   <?php if (isset($seo->title)): ?>
      <meta property="og:title" content="<?= $seo->title ?>">
   <?php endif; ?>

   <?php if (isset($seo->description)): ?>
      <meta property="og:description" content="<?= $seo->description ?>">
   <?php endif; ?>

   <?php if (isset($seo->image)): ?>
      <meta property="og:image" content="<?= $seo->image ?>">
   <?php endif; ?>

   <meta property="og:url" content="<?= $seo->url ?? $homeURL ?>">
   <meta property="og:type" content="<?= $seo->type ?? 'website' ?>">

   <?php if (isset($seo->title)): ?>
      <meta property="og:site_name" content="<?= $seo->title ?>">
   <?php endif; ?>

   <!-- Twitter Meta Tags -->
   <?php if (isset($seo->url)): ?>
      <meta name="twitter:url" content="<?= $seo->url ?>">
   <?php endif; ?>

   <?php if (isset($seo->title)): ?>
      <meta name="twitter:title" content="<?= $seo->title ?>">
   <?php endif; ?>

   <?php if (isset($seo->description)): ?>
      <meta name="twitter:description" content="<?= $seo->description ?>">
   <?php endif; ?>

   <?php if (isset($seo->image)): ?>
      <meta name="twitter:image" content="<?= $seo->image ?>">
   <?php endif; ?>

   <meta name="twitter:card" content="summary_large_image">

   <!-- Canonical URL -->
   <link rel="canonical" href="<?= $seo->url ?? $home ?>">

   <!-- Favicon (optional, update path) -->
   <link rel="icon" href="<?= $home ?>/favicon.ico" type="image/x-icon">
<?php endif; ?>