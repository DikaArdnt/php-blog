<!DOCTYPE html>
<html>
<head>
	<title><?= $site_title ?> | Contact</title>
	<?php $load('partials/head_config', [ 'site_theme' => $site_theme ]) ?>
</head>
<body class="container">

    <?php $load('partials/user_navigation', [ 'user' => $user ?? null ]) ?>

	<div class="two_column" style="justify-content: center;">

		<div style="width: clamp(20rem, 26rem, 30rem);">

			<h2>Join Newsletter</h2>
			<p>Don't miss out on our latest updates! Join our newsletter.</p>

			<?php $load('partials/admin_flash', ['flash' => $flash]) ?>

			<form action="/process/newsletter" method="POST" style="margin-top: 2rem;">
				<input type="text" id="name" name="name" placeholder="Enter Name"><br><br>
				<input type="email" id="email" name="email" placeholder="Enter Email">
				<div style="margin-top: 1rem;">
                    <div class="two_column" style="gap: .4rem">
                        <img src="/captcha/generate" alt="Captcha Image" style="vertical-align: middle; border: 1px solid #ccc; border-radius: 5px; margin-top: .5rem; height: 2.4rem; object-fit: fill;">
                        <input type="text" id="captcha_code" name="captcha_code" placeholder="Enter Captcha Code" required autocomplete="off" maxlength="6" style="margin-top: .5rem;">
                    </div>
                </div>
				<button type="submit">Join</button>
			</form>

		</div>

	</div>

    <?php $load('partials/user_footer', [ 'site_name' => $site_name ]) ?>

</body>
</html>