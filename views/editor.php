<!DOCTYPE html>
<html>
<head>
    <title><?= $site_title ?> | <?= $is_editing ? 'Edit' : 'New' ?> Article</title>
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <?php $load('partials/head_config', [ 'site_theme' => $site_theme ]) ?>
    <style>
        .editor-main {
            width: calc(100% - 18rem);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .settings-card {
            border-radius: .6rem;
        }

        h3 {
            font-size: 1.6rem;
            font-weight: 600;
            color: var(--color-text-primary);
            margin-top: 0;
            margin-bottom: 1rem;
        }

        .checkbox_label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            padding: .25rem 0;
            position: relative;
        }

        .checkbox_label input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .checkbox_label label {
            flex-grow: 1;
            display: inline-flex !important;
        }

        .checkbox_label label::after {
            content: '';
            display: block;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            border: 2px solid var(--color-border);
            margin-left: auto;
            transition: all 0.2s ease-in-out;
            bottom: 0;
        }

        .checkbox_label input:checked + label::after {
            background-color: var(--color-text-primary);
            border-color: var(--color-text-primary);
            box-shadow: inset 0 0 0 3px var(--color-bg-secondary);
        }

        label {
            display: block;
            font-weight: 500;
            margin-bottom: .5rem;
            font-size: .9rem;
        }

        .settings-card p.helper-text {
            font-size: .8rem;
            color: var(--color-meta);
            margin-top: .5rem;
        }

        .thumbnail-preview {
            width: 100%;
            height: auto;
            margin-top: 1rem;
            border-radius: .4rem;
            display: none;
            background-color: var(--color-bg);
            border: 1px solid var(--color-border);
        }

        /* Responsive adjustments for the editor */
        @media(max-width: 768px) {
            .editor-main {
                width: 100%;
            }
        }
    </style>
</head>
<body class="container">

    <?php $load('partials/admin_navigation') ?>
    <?php $load('partials/admin_flash', [ 'flash' => $flash ]) ?>

    <form id="edit-article-form" action="<?= $is_editing ? '/process/edit/' . htmlspecialchars($article['slug']) : '/process/create' ?>" method="POST">
        
        <div class="two_column">

            <div class="editor-main">
                <h3><?= $is_editing ? 'Edit' : 'Publish' ?></h3>
                
                <?php if ($is_editing): ?>
                    <input type="hidden" name="slug" value="<?= htmlspecialchars($article['slug'])?>">
                <?php endif; ?>
                
                <div>
                    <input type="text" id="title" name="title" value="<?= htmlspecialchars($article['title'] ?? '') ?>" placeholder="Article Title" required>
                </div>
                
                <div>
                    <input type="text" id="description" name="description" value="<?= htmlspecialchars($article['description'] ?? '') ?>" placeholder="A short description for SEO and previews" required>
                </div>
                
                <div>
                    <div id="quill-editor" style="height: 400px;"></div>
                    <input type="hidden" name="content" id="content">
                </div>

                <div class="settings-card">
                    <input type="text" id="keywords" name="keywords" value="<?= htmlspecialchars($article['keywords'] ?? '') ?>">
                    <p class="helper-text">Comma-separated keywords for SEO.</p>
                </div>
            </div>

            <div class="sidebar">

                <div class="settings-card">
                    <label for="thumbnail">Thumbnail URL</label>
                    <img src="<?= htmlspecialchars($article['thumbnail'] ?? '') ?>" class="thumbnail-preview" id="thumbnail-preview-img" style="<?= !empty($article['thumbnail']) ? 'display:block;' : '' ?>" alt="Thumbnail Preview">
                    <input type="url" id="thumbnail" name="thumbnail" value="<?= htmlspecialchars($article['thumbnail'] ?? '') ?>" placeholder="Image URL">
                </div>

                <div class="settings-card">
                    <h3>Categories</h3>
                    
                    <div style="max-height: 200px; overflow-y: auto; border: 1px solid var(--color-border); padding: 1rem; border-radius: .4rem;">
                        
                        <?php
                        $selected_categories = explode(',', $article['categories'] ?? '');

                        foreach ($categories as $category):
                            $is_checked = in_array($category['slug'], $selected_categories);
                        ?>
                            <div class="checkbox_label">
                                <input 
                                    type="checkbox" 
                                    name="categories[]" 
                                    value="<?= htmlspecialchars($category['slug']) ?>" 
                                    id="category-<?= htmlspecialchars($category['slug']) ?>"
                                    <?= $is_checked ? 'checked' : '' ?>
                                >
                                <label for="category-<?= htmlspecialchars($category['slug']) ?>">
                                    <?= htmlspecialchars($category['name']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>

                    </div>
                </div>

                <div class="settings-card">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach (['published', 'draft'] as $option): ?>
                            <option value="<?= $option ?>" <?= ($article['status'] ?? 'draft') === $option ? 'selected' : '' ?>><?= ucfirst($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" style="width: 100%; margin-top: 1rem;">
                        <?= $is_editing ? 'Update Article' : 'Publish Article' ?>
                    </button>
                </div>

            </div>

        </div>
    </form>

    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Initialize Quill Editor
        const quill = new Quill('#quill-editor', {
            theme: 'snow',
            modules: {
                syntax: true,
                toolbar: {
                    container: [
                        [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        ['blockquote', 'code-block'],
                        [{'list': 'ordered'}, {'list': 'bullet'}],
                        ['link', 'image', 'video', 'formula'],
                        [{ 'script': 'sub'}, { 'script': 'super' }],      // superscript/subscript
                        [{ 'indent': '-1'}, { 'indent': '+1' }],          // outdent/indent
                        [{ 'direction': 'rtl' }],                         // text directionW
                        ['clean']
                    ],
                    handlers: {
                        'image': imageHandler // Assign the 'image' handler to our custom function
                    }
                }
            }
        });

        function imageHandler() {
          Swal.fire({
            title: 'Enter the image URL',
            input: 'url',
            inputLabel: 'Image URL',
            inputPlaceholder: 'https://example.com/image.jpg',
            showCancelButton: true,
          }).then((result) => {
            if (result.isConfirmed) {
              const url = result.value;
              if (url) {
                const range = quill.getSelection(true);
                quill.insertEmbed(range.index, 'image', url, 'user');
              }
            }
          });
        }


        // Set initial content in the editor
        const initialContent = <?= json_encode($article['content']) ?>;
        // Check if content is a JSON string (from Quill Delta) or plain HTML
        try {
            quill.setContents(JSON.parse(initialContent));
        } catch (e) {
            const delta = quill.clipboard.convert(initialContent);
            quill.setContents(delta);
        }

        // Handle Form Submission
        const form = document.getElementById('edit-article-form');
        form.addEventListener('submit', function(e) {
            // Get HTML content from Quill and put it into the hidden input
            const html = quill.root.innerHTML;
            document.getElementById('content').value = html;
        });

        // Live Thumbnail Preview
        const thumbnailInput = document.getElementById('thumbnail');
        const thumbnailPreview = document.getElementById('thumbnail-preview-img');

        thumbnailInput.addEventListener('input', function() {
            const url = this.value;
            if (url) {
                thumbnailPreview.src = url;
                thumbnailPreview.style.display = 'block';
            } else {
                thumbnailPreview.style.display = 'none';
            }
        });

        // Handle broken image links for the preview
        thumbnailPreview.addEventListener('error', function() {
            this.style.display = 'none';
        });

    </script>

</body>
</html>