<?php
header("Content-Type: application/xml; charset=utf-8");

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($sitemap as $entry): ?>
  <url>
    <loc><?= htmlspecialchars($entry['loc']) ?></loc>
    <lastmod><?= $entry['lastmod'] ?></lastmod>
  </url>
<?php endforeach; ?>
</urlset>
