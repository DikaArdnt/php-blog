<!DOCTYPE html>
<html>

<head>
    <title><?= $site_title ?> | Users</title>
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <?php $load('partials/head_config', ['site_theme' => $site_theme]) ?>
</head>

<body class="container">

    <?php $load('partials/admin_navigation') ?>
    <?php $load('partials/admin_flash', ['flash' => $flash]) ?>

    <?php if ($newsletter_current == ""): ?>
        <form method="POST" action="/process/newsletter/publish" onsubmit="updateMessageField()">
            <h1>Send Newsletter</h1>
            <table class="plain">
                <tr>
                    <td style="width: 30%"><label for="subject">Subject</label></td>
                    <td><input type="text" id="subject" name="subject" required></td>
                </tr>
                <tr>
                    <td><label for="message">Message</label></td>
                    <td>
                        <!-- Quill container -->
                        <div id="quill-editor" style="height: 200px;"></div>
                        <!-- Hidden input for actual message submission -->
                        <input type="hidden" name="message" id="message">
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <button type="submit">Send Newsletter</button>
                    </td>
                </tr>
            </table>
        </form>
    <?php else: ?>
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h4>Newsletter : <?= $newsletter['subject'] ?> (<?= date('F j, Y', $newsletter['time']) ?>)</h4>
            <a style="text-decoration: none;" href="/process/newsletter/delete" target="_blank"
                class="btn-primary">Unpublish</a>
        </div>
    <?php endif; ?>


    <div class="" style="margin-top: 2rem;">
        <h1>Subscribers</h1>
        <table border="1">
            <tr>
                <th style="width: 200px;">Name</th>
                <th style="width: 50%">Email</th>
                <th style="width: 120px">Joined</th>
                <th style="width: 120px;">Status</th>
                <th></th>
            </tr>
            <?php foreach ($users_list as $item): ?>
                <tr>
                    <td><?= $item['name'] ?></td>
                    <td><?= $item['email'] ?></td>
                    <td><?= date('F j, Y', $item['joined']) ?></td>
                    <td><?= ucfirst($item['status']) ?></td>
                    <td>
                        <a href="javascript:void(0)" onclick="handleDelete(<?= $item['id'] ?>)"><i
                                class="fa-light fa-trash-can-list"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- Quill JS -->
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const quill = new Quill('#quill-editor', {
            theme: 'snow'
        });

        function updateMessageField() {
            const message = document.querySelector('#message');
            message.value = quill.root.innerHTML;
        }

        function handleDelete(id) {
            Swal.fire({
                title: 'Are you sure you want to delete this subscriber?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/process/delete/newsletter/${id}`, {
                        method: 'POST'
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status == "success") {
                                Swal.fire(
                                    'Deleted!',
                                    'Subscriber deleted successfully.',
                                    'success'
                                );
                                location.reload();
                            } else {
                                Swal.fire(
                                    'Error!',
                                    'Error deleting subscriber.',
                                    'error'
                                );
                            }
                        })
                        .catch(error => console.error('Error:', error.message));
                }
            })
        }
    </script>
</body>

</html>