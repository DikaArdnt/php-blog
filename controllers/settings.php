<!DOCTYPE html>
<html>

<head>
    <title><?= $site_title ?> | Settings</title>
    <?php $load('partials/head_config', ['site_theme' => $site_theme]) ?>
    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .tab-nav {
            flex-direction: row;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: fit-content;
            gap: .2rem;
            border-radius: 0.5rem;
            padding: .2rem;
            background-color: var(--color-bg);
            border: 1px solid var(--color-border);
            border-radius: 0.5rem;
        }

        .tab-nav button {
            background: none;
            border-radius: 0 !important;
            padding: .8rem 1rem;
            cursor: pointer;
            font-size: .9rem;
            font-weight: 500;
            color: var(--color-text-secondary) !important;
            margin: 0;
            width: fit-content !important;
            border: none !important;
            background-color: var(--color-bg);
            border-right: 1px solid var(--color-border);
            outline: none !important;
            border-radius: .5rem !important;
        }

        .tab-nav button.active {
            background-color: var(--color-bg-secondary);
            color: var(--color-text-primary);
        }

        .tab-nav button:last-child {
            border-right: none;
        }

        .tab-nav button:focus {
            box-shadow: none !important;
            outline: none !important;
            border: none !important;
            background-color: var(--color-bg-focus);
        }

        .tab-nav button:hover {
            background-color: var(--color-bg-hover);
            border-radius: .2rem !important;
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
        }
    </style>
</head>

<body class="container">

    <?php $load('partials/admin_navigation') ?>
    <?php $load('partials/admin_flash', ['flash' => $flash]) ?>

    <div class="page-header">
        <h2>Settings</h2>
        <nav class="tab-nav">
            <button type="button" class="tab-btn active" data-tab="general-tab">General</button>
            <button type="button" class="tab-btn" data-tab="scripts-tab">Scripts</button>
            <button type="button" class="tab-btn" data-tab="ai-config-tab">AI Config</button>
            <button type="button" class="tab-btn" data-tab="update-tab">Update</button>
        </nav>
    </div>

    <div class="tab-content">

        <!-- General Settings Tab -->
        <div id="general-tab" class="tab-pane active">
            <form method="POST" action="/process/settings" enctype="multipart/form-data">
                <table class="plain">
                    <tr>
                        <td style="width: 30%;"><label for="site_name">Site Name</label></td>
                        <td><input type="text" id="site_name" name="site_name"
                                value="<?= htmlspecialchars($site_name) ?>" required></td>
                    </tr>
                    <tr>
                        <td><label for="site_title">Site Title</label></td>
                        <td><input type="text" id="site_title" name="site_title"
                                value="<?= htmlspecialchars($site_title) ?>" required></td>
                    </tr>
                    <tr>
                        <td><label for="site_description">Site Description</label></td>
                        <td><input type="text" id="site_description" name="site_description"
                                value="<?= htmlspecialchars($site_description) ?>" required></td>
                    </tr>
                    <tr>
                        <td><label for="site_url">Site URL</label></td>
                        <td><input type="text" id="site_url" name="site_url" value="<?= htmlspecialchars($site_url) ?>"
                                required></td>
                    </tr>
                    <tr>
                        <td><label for="site_contact_email">Contact Email</label></td>
                        <td><input type="email" id="site_contact_email" name="site_contact_email"
                                value="<?= htmlspecialchars($site_contact_email) ?>" required></td>
                    </tr>
                    <tr>
                        <td><label for="site_newsletter_email">Newsletter Email</label></td>
                        <td><input type="email" id="site_newsletter_email" name="site_newsletter_email"
                                value="<?= htmlspecialchars($site_newsletter_email) ?>" required></td>
                    </tr>
                    <tr>
                        <td><label for="per_page">Articles per Page</label></td>
                        <td><input type="number" id="per_page" name="per_page"
                                value="<?= htmlspecialchars($per_page) ?>" required></td>
                    </tr>
                    <tr>
                        <td><label for="logo">Upload Logo</label></td>
                        <td><input type="file" name="logo"></td>
                    </tr>
                    <tr>
                        <td><label for="theme">Theme</label></td>
                        <td>
                            <select id="theme" name="site_theme">
                                <?php foreach ($themes as $theme): ?>
                                    <option value="<?= $theme ?>" <?= $theme == $site_theme ? 'selected' : '' ?>>
                                        <?= ucfirst($theme) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                </table>
                <hr style="margin: 2rem 0;">
                <button type="submit" name="save_general_settings">Save General Settings</button> <!-- Added name -->
            </form>
        </div>

        <!-- Scripts Tab -->
        <div id="scripts-tab" class="tab-pane">
            <form method="POST" action="/process/settings">
                <table class="plain">
                    <tr>
                        <td style="width: 30%;"><label for="head_script">&lt;head&gt; Script Tags</label></td>
                        <td><textarea id="head_script" name="head_script"
                                rows="10"><?= htmlspecialchars($head_script) ?></textarea></td>
                    </tr>
                    <tr>
                        <td><label for="body_script">&lt;body&gt; Script Tags</label></td>
                        <td><textarea id="body_script" name="body_script"
                                rows="10"><?= htmlspecialchars($body_script) ?></textarea></td>
                    </tr>
                    <tr>
                        <td><label for="ads_script">Ads Script Tags</label></td>
                        <td><textarea id="ads_script" name="ads_script"
                                rows="10"><?= htmlspecialchars($ads_script) ?></textarea></td>
                    </tr>
                    <tr>
                        <td><label for="sidebar_script">Sidebar Tags</label></td>
                        <td><textarea id="sidebar_script" name="sidebar_script"
                                rows="10"><?= htmlspecialchars($sidebar_script) ?></textarea></td>
                    </tr>
                </table>
                <hr style="margin: 2rem 0;">
                <button type="submit" name="save_script_settings">Save Script Settings</button> <!-- Added name -->
            </form>
        </div>

        <!-- AI Config Tab -->
        <div id="ai-config-tab" class="tab-pane">
            <form method="POST" action="/process/settings">
                <table class="plain">
                    <tr>
                        <td style="width: 30%;"><label for="ai_prompt">AI Prompt</label></td>
                        <td><textarea id="ai_prompt" name="ai_config[prompt]" rows="10"
                                placeholder="e.g., Write a blog post about..."><?= htmlspecialchars($ai_config['prompt'] ?? '') ?></textarea>
                        </td>
                    </tr>
                    <tr>
                        <td><label for="ai_tone">AI Tone</label></td>
                        <td><input type="text" id="ai_tone" name="ai_config[tone]"
                                value="<?= htmlspecialchars($ai_config['tone'] ?? '') ?>"
                                placeholder="e.g., Professional, Casual, Humorous"></td>
                    </tr>
                    <tr>
                        <td><label for="ai_words">AI Words (Max 5000)</label></td>
                        <td><input type="number" id="ai_words" name="ai_config[words]"
                                value="<?= htmlspecialchars($ai_config['words'] ?? '2000') ?>"></td>
                    </tr>
                </table>
                <hr style="margin: 2rem 0;">
                <button type="submit" name="save_ai_config">Save AI Config</button> <!-- Added name -->
            </form>
        </div>

        <div id="update-tab" class="tab-pane">
            <form method="POST" action="/process/update" enctype="multipart/form-data">
                <table class="plain">
                    <tr>
                        <td style="width: 30%;"><label for="update_zip">Upload Update Zip</label></td>
                        <td>
                            <input type="file" id="update_zip" name="upgrade_file" accept=".zip" required>
                            <p class="text-sm text-gray-500 mt-2">Upload a new version of your application as a zip
                                file. Files will be replaced, except for `config.php`, `app.json`, and the `storage/`
                                directory.</p>
                        </td>
                    </tr>
                </table>
                <hr style="margin: 2rem 0;">
                <button type="submit">Perform Update</button>
            </form>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabButtons = document.querySelectorAll('.tab-btn');
            const tabPanes = document.querySelectorAll('.tab-pane');

            tabButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const targetTab = this.getAttribute('data-tab');

                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabPanes.forEach(pane => pane.classList.remove('active'));

                    this.classList.add('active');
                    document.getElementById(targetTab).classList.add('active');

                    localStorage.setItem('activeAdminTab', targetTab);
                });
            });

            const lastActiveTab = localStorage.getItem('activeAdminTab');
            if (lastActiveTab) {
                const activeTabButton = document.querySelector(`.tab-btn[data-tab="${lastActiveTab}"]`);
                const activeTabPane = document.getElementById(lastActiveTab);
                if (activeTabButton && activeTabPane) {
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabPanes.forEach(pane => pane.classList.remove('active'));
                    activeTabButton.classList.add('active');
                    activeTabPane.classList.add('active');
                }
            }
        });
    </script>

</body>

</html>