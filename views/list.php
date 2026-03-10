<?php
  $queryString = '';
  if (!empty($query)) {
    // Use urlencode to make sure the query is safe for a URL.
    $queryString = '?query=' . urlencode($query);
  } elseif (!empty($category)) {
    $queryString = '?category=' . urlencode($category);
  }
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= $site_title ?></title>
    <?= $head_script ?>
    <?php $load('partials/head_config', [ 'site_theme' => $site_theme ]) ?>
</head>
<body class="container">

    <?php $load('partials/user_navigation', [ 'user' => $user ]) ?>

    <div class="two_column">

        <div class="articles_container">

            <?php $load('partials/searchbar', ['query' => $query]) ?>

            <?php foreach ($articles_list as $item): ?>
            <div class="article_card">
                <div class="article_content">
                    <h2><a href="/posts/<?= htmlspecialchars($item['slug'])?>"><?= htmlspecialchars($item['title']) ?></a></h2>
                    <p class="subtitle"><?= htmlspecialchars($item['description']) ?></p>

                    <div class="article_meta">
                        <span><i class="fa-light fa-calendar-days"></i> <?= date('M j, Y', $item['updated_at']) ?></span>
                        <span><i class="fa-light fa-eyes"></i> <?= number_format($item['hits']) ?></span>
                    </div>
                </div>

                <div class="article_thumbnail">
                    <img src="<?= htmlspecialchars($item['thumbnail']) ?>" alt="Image : <?= htmlspecialchars($item['title']) ?>" />
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($articles_list)): ?>
              <?php $load('partials/empty_state', [ 'state' => 'article' ]) ?>
            <?php else: ?>
              <div class="pagination">
                  <p><span>Showing Page <?= $pages['current'] ?> of <?= $pages['total'] ?></span></p>
                  <div>
                      <?php if ($pages['has_previous']): ?>
                          <a href='/list/<?= ($pages["current"] - 1) ?><?= $queryString ?>'>Previous</a>
                      <?php endif; ?>
                      <?php if ($pages['has_next']): ?>
                          <a href='/list/<?= ($pages["current"] + 1) ?><?= $queryString ?>'>Next</a>
                      <?php endif; ?>
                  </div>
              </div>
            <?php endif; ?>

        </div>

        <?php $load('partials/sidebar', ['sidebar_script', $sidebar_script]) ?>

    </div>

    <?php $load('partials/user_footer', [ 'site_name' => $site_name ]) ?>

    <?= $ads_script ?>
    <?= $body_script ?>
    
</body>
</html>
