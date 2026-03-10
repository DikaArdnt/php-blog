<?php
header("Content-Type: application/xml; charset=utf-8");
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title><?= htmlspecialchars($feed_title); ?></title>
        <link><?= htmlspecialchars($site_url); ?></link>
        <description><?= htmlspecialchars($feed_description); ?></description>
        <atom:link href="<?= htmlspecialchars($site_url); ?>/rss" rel="self" type="application/rss+xml" />
        <language>en-us</language>
        <lastBuildDate><?= htmlspecialchars($last_build_date); ?></lastBuildDate>

        <?php foreach ($feed_items as $item): ?>
            <item>
                <title><?= $item['title']; ?></title>
                <link><?= $item['link']; ?></link>
                <guid><?= $item['link']; ?></guid>
                <description><![CDATA[<?= $item['description']; ?>]]></description>
                <pubDate><?= $item['pubDate']; ?></pubDate>
            </item>
        <?php endforeach; ?>
    </channel>
</rss>