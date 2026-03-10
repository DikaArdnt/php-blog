<!DOCTYPE html>
<html>

<head>
    <title><?= $site_title ?> | Dashboard</title>
    <?php $load('partials/head_config', ['site_theme' => $site_theme]) ?>
    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
    </style>
</head>

<body class="container">

    <?php $load('partials/admin_navigation') ?>
    <?php $load('partials/admin_flash', ['flash' => $flash]) ?>

    <h2>Generate with AI</h2>
    <form method="POST" action="/process/generate"
        style="display: flex; margin: 1rem 0 2rem 0; gap: 1rem; position: relative;">
        <textarea id="title" style="height: 10rem;" name="title" required
            placeholder="Enter a topic or title to generate an article, explain in details and provide images urls! You can also paste a YouTube video to generate blog."></textarea>
        <button type="submit" style="margin: 0; position: absolute; bottom: .4rem; right: .4rem;">Generate</button>
    </form>

    <div class="page-header">
        <h2>Your Articles</h2>
        <a href="/admin/editor" class="btn-primary" style="text-decoration: none;">Create New Article</a>
    </div>

    <table>
        <tr>
            <th class="title">Title</th>
            <th>Status</th>
            <th>Hits</th>
            <th>Publish At</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($articles_list as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['title']) ?></td>
                <td><?= htmlspecialchars($item['status']) ?></td>
                <td><?= $item['hits'] ?></td>
                <td><?= date('F j, Y', $item['updated_at']) ?></td>
                <td style="display: flex; gap: .8rem; align-items:center;">
                    <a href="/posts/<?= $item['slug'] ?>" title="View">
                        <i class="fa-light fa-eye"></i>
                    </a>
                    <a href="/admin/editor/<?= $item['slug'] ?>" title="Edit">
                        <i class="fa-light fa-pen-to-square"></i>
                    </a>
                    <a href="javascript:void(0)" onclick="handleDelete('<?= $item['id'] ?>')" title="Delete">
                        <i class="fa-light fa-trash-xmark"></i>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php if (empty($articles_list)): ?>
        <p>No articles found.</p>
    <?php endif; ?>

    <?php if (isset($pages) && $pages['total'] > 1): ?>
        <style>
            .pagination {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-top: 1.5rem;
            }

            .pagination div {
                display: flex;
                gap: 1rem;
            }
        </style>
        <div class="pagination">
            <p><span>Page <?= $pages['current'] ?> of <?= $pages['total'] ?></span></p>
            <div>
                <?php if ($pages['has_previous']): ?>
                    <a href='/admin/articles/<?= ($pages["current"] - 1) ?>'>Previous</a>
                <?php endif; ?>
                <?php if ($pages['has_next']): ?>
                    <a href='/admin/articles/<?= ($pages["current"] + 1) ?>'>Next</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>

        function handleDelete(id) {
            Swal.fire({
                title: 'Are you sure you want to delete this article?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/process/delete/article/${id}`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' }
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                // Using the flash message system would be better, but for now, this works.
                                location.reload();
                            } else {
                                alert('Error deleting article: ' + data.message);
                            }
                        })
                        .catch(error => console.error('Error:', error));
                }
            })
        }
    </script>

</body>

</html>