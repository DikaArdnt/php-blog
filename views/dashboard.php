<!DOCTYPE html>
<html>
<head>
	<title><?= $site_title ?> | Dashboard</title>
	<?php $load('partials/head_config', [ 'site_theme' => $site_theme ]) ?>
</head>
<body class="container">

	<?php $load('partials/admin_navigation') ?>
	<?php $load('partials/admin_flash', [ 'flash' => $flash ]) ?>

	<div>
	  <div class="dashboard-cards">

	    <div class="dashboard-card">
	      <div class="card-content">
	        <h2><?= $stats['published'] ?></h2>
	        <p>Published Posts</p>
	      </div>
	      <i class="fa-light fa-file-word"></i>
	    </div>

	    <div class="dashboard-card">
	      <div class="card-content">
	        <h2><?= $stats['pending'] ?></h2>
	        <p>Pending Posts</p>
	      </div>
	      <i class="fa-light fa-clock"></i>
	    </div>

	    <div class="dashboard-card">
	      <div class="card-content">
	        <h2><?= $stats['users'] ?></h2>
	        <p>Subscribers</p>
	      </div>
	      <i class="fa-light fa-users"></i>
	    </div>

	    <div class="dashboard-card">
	      <div class="card-content">
	        <h2><?= $stats['categories'] ?></h2>
	        <p>Categories</p>
	      </div>
	      <i class="fa-light fa-hashtag"></i>
	    </div>

	    <div class="dashboard-card">
	      <div class="card-content">
	        <h2><?= $stats['total_hits'] ?></h2>
	        <p>Total Reads</p>
	      </div>
	      <i class="fa-light fa-book-open-lines"></i>
	    </div>

	    <div class="dashboard-card">
	      <div class="card-content">
	        <h2><?= $stats['mails'] ?></h2>
	        <p>Contact Mails</p>
	      </div>
	      <i class="fa-light fa-mailbox-open-letter"></i>
	    </div>

	    <div class="dashboard-card">
	      <div class="card-content">
	        <h2><?= $stats['newsletter']['sent'] ?> of <?= $stats['newsletter']['total']?></h2>
	        <p>Newsletters Sent</p>
	      </div>
	      <i class="fa-light fa-paper-plane"></i>
	    </div>

	    <div class="dashboard-card">
	      <div class="card-content">
	        <h2>
	          <?= $stats['newsletter']['status'] ?? 'Pending' ?>
	        </h2>
	        <p>Newsletter Status</p>
	      </div>
	      <i class="fa-light fa-newspaper"></i>
	    </div>

	  </div>
	</div>

	<div style="margin: 1rem 0; gap: .6rem; display: flex;flex-direction: column;">
		<h3 style="margin-bottom: 1rem;">Popular Articles</h3>
		<?php foreach ($stats['popular'] as $item): ?>
		<div style="display: flex; justify-content: space-between;">
			<p><a class="text-link" href="/posts/<?= $item['slug'] ?>"><?= $item['title'] ?></a></p>
			(<?= number_format($item['hits']) ?>)
		</div>
		<?php endforeach; ?>
	</div>

	</div>
</body>
</html>