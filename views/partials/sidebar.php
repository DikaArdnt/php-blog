<aside class="sidebar">

  <?php if (isset($article)): ?>
    <div class="sidebar-section">
      <div class="copy-url-box">
        <input
          type="text"
          id="copy-url"
          value="<?= htmlspecialchars('https://' . $_SERVER['HTTP_HOST'] . '/posts/' . $article['slug']) ?>"
          readonly
        />
        <button onclick="copyURL(this)">Copy</button>
      </div>
    </div>

    <div class="sidebar-section">
      <h4 class="share-title">Share this article</h4>
      <div class="social-share-links">
        <?php
          $share_url = urlencode('https://' . $_SERVER['HTTP_HOST'] . '/posts/' . $article['slug']);
          $share_title = urlencode($article['title']);
        ?>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $share_url ?>" target="_blank" rel="noopener noreferrer" title="Share on Facebook">
          <i class="fa-brands fa-facebook"></i>
        </a>
        <a href="https://x.com/intent/tweet?url=<?= $share_url ?>&text=<?= $share_title ?>" target="_blank" rel="noopener noreferrer" title="Share on X (Twitter)">
          <i class="fa-brands fa-x-twitter"></i>
        </a>
        <a href="https://api.whatsapp.com/send?text=<?= $share_title ?>%20<?= $share_url ?>" target="_blank" rel="noopener noreferrer" title="Share on WhatsApp">
          <i class="fa-brands fa-whatsapp"></i>
        </a>
      </div>
    </div>
  <?php endif; ?>

  <?php $load('/partials/categories') ?>

  <?php if (isset($sidebar_script)): ?>
    <?= $sidebar_script ?>
  <?php endif; ?>

</aside>

<?php if (isset($article)): ?>
  <style>
    .share-title {
      margin-top: 1rem;
      margin-bottom: 0.75rem;
      font-size: 1rem;
      font-weight: 600;
    }
    .social-share-links {
      display: flex;
      gap: 1.25rem;
      align-items: center;
    }
    .social-share-links a {
      color: inherit;
      opacity: 0.8;
      transition: opacity 0.2s ease-in-out;
    }
    .social-share-links a:hover {
      opacity: 1;
    }
  </style>

  <script>
  function copyURL(btn) {
    const input = btn.previousElementSibling;
    input.select();
    input.setSelectionRange(0, 99999); /* For mobile devices */
    document.execCommand("copy");
    btn.innerText = "Copied!";
    setTimeout(() => btn.innerText = "Copy", 2000);
  }
  </script>
<?php endif; ?>