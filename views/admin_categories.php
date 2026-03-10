<!DOCTYPE html>
<html>

<head>
	<title><?= $site_title ?> | Categories</title>
	<?php $load('partials/head_config', ['site_theme' => $site_theme]) ?>
</head>

<body class="container">

	<?php $load('partials/admin_navigation') ?>
	<?php $load('partials/admin_flash', ['flash' => $flash]) ?>

	<h2>Categories</h2>
	<form method="POST" action="/process/categories">
		<table class="plain">
			<tr>
				<td style="width: 30%">Category Name</td>
				<td><input type="text" id="cat-name" name="name" required></td>
			</tr>
			<tr>
				<td>Description</td>
				<td><textarea id="cat-desc" name="description" rows="3" required></textarea></td>
			</tr>
			<tr>
				<td><button type="submit">Add Category</button></td>
			</tr>
		</table>
	</form>
	<table border="1">
		<tr>
			<th>Category</th>
			<th style="width:60%">Description</th>
			<th>Created At</th>
			<th style="width: 6rem;">Delete</th>
		</tr>
		<?php foreach ($categories_list as $item): ?>
			<tr>
				<td><?= htmlspecialchars($item['name']) ?></td>
				<td><?= htmlspecialchars($item['description']) ?></td>
				<td><?= date('F j, Y', strtotime($item['created_at'])) ?></td>
				<td><a href="javascript:void(0)" onclick="handleDelete('<?= $item['slug'] ?>')"><i
							class="fa-light fa-trash-xmark"></i></a></td>
			</tr>
		<?php endforeach; ?>
	</table>


	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
	<script type="text/javascript">

		function handleDelete(slug) {
			Swal.fire({
				title: 'Are you sure you want to delete this category?',
				text: "You won't be able to revert this!",
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#d33',
				cancelButtonColor: '#3085d6',
				confirmButtonText: 'Yes, delete it!'
			}).then((result) => {
				if (result.isConfirmed) {

					fetch('/process/delete/category/' + slug, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json',
						}
					})
						.then(response => response.json())
						.then(data => {
							if (data.status === 'success') {
								Swal.fire(
									'Deleted!',
									'Category has been deleted.',
									'success'
								).then(() => {
									location.reload();
								});
							} else {
								Swal.fire(
									'Error!',
									data.message || 'An error occurred while deleting the category.',
									'error'
								);
							}
						})

				}
			})
		}

	</script>

</body>

</html>