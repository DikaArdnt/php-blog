<!DOCTYPE html>
<html>
<head>
    <title><?= $site_title ?></title>
    <?= $head_script ?>
    <?php $load('partials/head_config', [ 'site_theme' => $site_theme ]) ?>
</head>
<body class="container">

    <?php $load('partials/user_navigation', [ 'user' => $user ?? null ]) ?>

    <div class="two_column">

        <div class="articles_container">
            <h1 style="margin-bottom: 1rem;">Categories</h1>
            <?php foreach ($categories_list as $item): ?>
            <div class="article_card">
                <div class="article_content">
                    <h2>
                        <a href="/list/1?category=<?= htmlspecialchars($item['slug']) ?>">
                            <?= htmlspecialchars($item['name']) ?>
                        </a>
                    </h2>
                    <p class="subtitle"><?= htmlspecialchars($item['description']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php $load('partials/sidebar', [ 'sidebar_script', $sidebar_script ]) ?>

    </div>

    <?php $load('partials/user_footer', [ 'site_name' => $site_name ]) ?>

    <?= $ads_script ?>
    <?= $body_script ?>

</body>
</html>
