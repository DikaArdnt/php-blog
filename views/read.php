<!DOCTYPE html>
<html lang="en">

<head>
    <title><?= $site_title ?> | <?= $article['title'] ?></title>

    <?= $head_script ?>

    <?php $load('partials/head_config', [
        'site_theme' => $site_theme,
        'seo' => (object) [
            'title' => $article['title'] . ' | ' . $site_title,
            'description' => $article['summary'] ?? substr(strip_tags($content), 0, 150),
            'tags' => $article['keywords'] ?? $site_tags,
            'image' => $article['thumbnail'],
            'author' => $article['author'] ?? $site_title,
            'url' => $site_url . '/posts/' . $article['slug'],
            'type' => 'article'
        ]
    ]) ?>
</head>

<body class="container">

    <?php $load('partials/user_navigation', ['user' => $user ?? null]) ?>

    <div class="two_column">

        <div class="prose" style="width: 100%;">

            <img src="<?= $article['thumbnail'] ?>" alt="Thumbnail" style="width:100%; height:auto;">
            <h1><?= $article['title'] ?></h1>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <p><?= date('F j, Y', $article['updated_at']) ?></p>
                <p><?= number_format($article['hits']) ?> Reads</p>
            </div>
            <?= $content ?>

        </div>

        <?php $load('partials/sidebar', ['article' => $article, 'sidebar_script', $sidebar_script]) ?>

    </div>

    <?php $load('partials/user_footer', ['site_name' => $site_name]) ?>
    <?= $ads_script ?>
    <?= $body_script ?>

</body>

</html>