<!DOCTYPE html>
<html>

<head>
	<title><?= $site_title ?> | Dashboard</title>
	<?php $load('partials/head_config', ['site_theme' => $site_theme]) ?>
</head>

<body class="container">

	<?php $load('partials/admin_navigation') ?>
	<?php $load('partials/admin_flash', ['flash' => $flash]) ?>

	<div>

		<h2>Contact Mails</h2>

		<table>
			<thead>
				<tr>
					<th>Name</th>
					<th>Email</th>
					<th style="width: 60%">Message</th>
					<th>Date</th>
					<th style="width:4rem">Trash</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($mails_list as $mail): ?>
					<tr>
						<td class="truncate"><?= $mail['name'] ?></td>
						<td class="truncate"><?= $mail['email'] ?></td>
						<td><?= $mail['message'] ?></td>
						<td class="truncate"><?= date('F j, Y', strtotime($mail['mailed_at'])) ?></td>
						<td>
							<a href="javascript:void(0)" class="btn-secondary"
								onclick="return confirmDelete('<?= $mail['id'] ?>');">
								<i class="fa-light fa-trash-can-list"></i>
							</a>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</body>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
	function confirmDelete(id) {
		Swal.fire({
			title: 'Are you sure you want to delete this mail?',
			text: "You won't be able to revert this!",
			icon: 'warning',
			showCancelButton: true,
			confirmButtonColor: '#3085d6',
			cancelButtonColor: '#d33',
			confirmButtonText: 'Yes, delete it!'
		}).then((result) => {
			if (result.isConfirmed) {
				window.location.href = '/process/delete/mail/' + id;
			}
		})
	}
</script>

</html>