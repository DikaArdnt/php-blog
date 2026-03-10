<!DOCTYPE html>
<html>
<head>
	<title><?= $site_title ?> | Contact</title>
	<?php $load('partials/head_config', [ 'site_theme' => $site_theme ]) ?>
</head>
<body class="container">

    <?php $load('partials/user_navigation', [ 'user' => $user ?? null ]) ?>

	<div class="two_column" style="justify-content: center !important;">

		<div style="width: clamp(20rem, 26rem, 30rem);">
		    <h1>Contact Us</h1>
		    <p>If you have any questions, feel free to reach out!</p>

            <?php $load('partials/admin_flash', ['flash' => $flash]) ?>

		    <form action="/process/contact" method="POST" style="margin-top: 2rem;">
		        <input type="text" id="name" name="name" placeholder="Enter Name"><br><br>
		        <input type="email" id="email" name="email" placeholder="Enter Email"><br><br>
		        <textarea style="height: 10rem" id="message" name="message" placeholder="Enter Queries"></textarea>

		        <div style="margin-top: 1rem;">
		            <div class="two_column" style="gap: .4rem">
		            <img src="/captcha/generate" alt="Captcha Image" style="vertical-align: middle; border: 1px solid #ccc; border-radius: 5px; margin-top: .5rem; height: 2.4rem; object-fit: fill;">
		            <input type="text" id="captcha_code" name="captcha_code" placeholder="Enter Captcha Code" required autocomplete="off" maxlength="6" style="margin-top: .5rem;">
		        	</div>
		        </div>
		        <button type="submit">Send</button>
		    </form>
		</div>

	</div>

    <?php $load('partials/user_footer', [ 'site_name' => $site_name ]) ?>

</body>
</html>