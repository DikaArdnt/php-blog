<!DOCTYPE html>
<html>
<head>
	<?php $load('partials/head_config', [ 'site_theme' => $site_theme ]) ?>
	<title><?= $site_title ?> | <?= $title ?></title>
	<?php $load('partials/head_config', [ 'site_theme' => $site_theme ]) ?>
</head>
<body class="container">

    <?php $load('partials/user_navigation', [ 'user' => $user ?? null ]) ?>

    <div class="two_column">

		<div class="prose" style="width: 100%">

			<?= $content ?>
		
		</div>

		<?php $load('partials/sidebar', ['sidebar_script', $sidebar_script]) ?>

	</div>

    <?php $load('partials/user_footer', [ 'site_name' => $site_name ]) ?>

</body>
</html>