<?php
$errors = $flash->get('error');
if (!empty($errors)) {
    foreach ((array) $errors as $error): ?>
        <div class="flash-message error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endforeach;
}

$successes = $flash->get('success');
if (!empty($successes)) {
    foreach ((array) $successes as $success): ?>
        <div class="flash-message success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endforeach;
}
?>
