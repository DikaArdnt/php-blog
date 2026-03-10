<!DOCTYPE html>
<html>

<head>
    <title><?= $site_title ?></title>

    <?= $head_script ?>

    <?php $load('partials/head_config', [
        'site_theme' => $site_theme,
        'seo' => (object) [
            'title' => $site_title,
            'description' => $site_description,
            'tags' => $site_tags,
            'image' => $site_url . '/logo.png',
            'author' => $site_title,
            'url' => $site_url
        ]
    ]) ?>
</head>

<body class="container">

    <?php $load('partials/user_navigation', ['user' => $user]) ?>

    <div class="two_column">

        <div class="articles_container">

            <?php $load('partials/searchbar') ?>

            <?php foreach ($articles_list as $item): ?>
                <div class="article_card">
                    <div class="article_content">
                        <h2><a
                                href="/posts/<?= htmlspecialchars($item['slug']) ?>"><?= htmlspecialchars($item['title']) ?></a>
                        </h2>
                        <p class="subtitle"><?= htmlspecialchars($item['description']) ?></p>

                        <div class="article_meta">
                            <span><i class="fa-light fa-calendar-days"></i>
                                <?= date('M j, Y', $item['updated_at']) ?></span>
                            <span><i class="fa-light fa-eyes"></i></i> <?= number_format($item['hits']) ?> Reads</span>
                        </div>
                    </div>

                    <div class="article_thumbnail">
                        <img src="<?= htmlspecialchars($item['thumbnail']) ?>"
                            alt="Image : <?= htmlspecialchars($item['title']) ?>" />
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($articles_list)): ?>
                <?php $load('partials/empty_state') ?>
            <?php endif; ?>

        </div>

        <?php $load('partials/sidebar', ['sidebar_script', $sidebar_script]) ?>

    </div>

    <?php $load('partials/user_footer', ['site_name' => $site_name]) ?>

    <?= $ads_script ?>
    <?= $body_script ?>

</body>

</html>