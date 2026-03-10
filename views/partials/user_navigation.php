<header class="header">
  <div class="logo">
    <?php
    $filename = str_replace('/views', '/public/logo.png', dirname(__DIR__));
    $site_logo = file_exists($filename) ? '/logo.png' : null;

    if ($site_logo) {
      echo '<img src="' . $site_logo . '" alt="Site Logo" class="logo-img">';
    }
    ?>
    <h1>
      <a href="/" style="text-decoration: none; color: inherit;"><?= $site_title ?></a>
    </h1>
  </div>

  <nav>
    <div class="nav-toggle">
      <span>Menu</span>
      <button onclick="document.querySelector('nav').classList.toggle('open')" style="display: inline-flex;">
        <i class="fa-solid fa-bars"></i>
      </button>
    </div>
    <div class="nav-links">
      <ul>
        <li><a href="/">Home</a></li>
        <li><a href="/page/about">About</a></li>
        <li><a href="/list/1">Articles</a></li>
        <li><a href="/categories">Categories</a></li>
        <li><a href="/contact">Contact</a></li>
      </ul>
      <?php if (isset($user)): ?>
        <ul>
          <li><a href="/admin/dashboard" class="btn-primary">Dashboard</a></li>
          <li><a href="/logout" class="btn-primary">Sign Out</a></li>
        </ul>
      <?php else: ?>
        <ul>
          <li><a href="/login" class="btn-primary">Sign In</a></li>
          <li><a href="/newsletter" class="btn-primary">Join Newsletter</a></li>
        </ul>
      <?php endif ?>
    </div>
  </nav>
</header>