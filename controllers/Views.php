<?php

namespace App;

class Views
{

  protected $app;

  public function __construct($app)
  {
    $this->app = $app;
  }

  public function paginate($page, $category = null, $query = null)
  {
    $params = ['published'];
    $where_clause = 'status = ?';

    // This logic must mirror the `list` function to ensure counts are accurate.
    if ($query) {
      $where_clause .= ' AND (title LIKE ? OR keywords LIKE ?)';
      array_push($params, "%$query%", "%$query%");
    } elseif ($category) {
      $where_clause .= ' AND categories LIKE ?';
      array_push($params, "%$category%");
    }

    // Get the total count of matching articles.
    $pages = $this->app->database()->table('articles')
      ->select('COUNT(*) AS total')
      ->where($where_clause, $params)
      ->first();

    // Return a default structure if no articles are found.
    if (!$pages || $pages['total'] == 0) {
      return [
        'current' => 0,
        'total' => 0,
        'has_next' => false,
        'has_previous' => false
      ];
    }

    // Calculate total pages and next/previous flags.
    $total = (int) $pages['total'];
    $perPage = $this->app->get_config('per_page') ?: 4;
    $totalPages = ceil($total / $perPage);
    $hasNext = $page < $totalPages;
    $hasPrevious = $page > 1;

    return [
      'current' => $page,
      'total' => (int) $totalPages,
      'has_next' => $hasNext,
      'has_previous' => $hasPrevious
    ];
  }

  public function home($request, $response)
  {
    $user = $this->app->get_config('user');

    $articles_list = $this->app->database()->table('articles')->select()->where('status = ?', ['published'])->order('id DESC')->limit($this->app->get_config('per_page') ?? 4)->all();

    return $response->render('home', [
      'flash' => $this->app->flash(),
      'user' => $user,
      'articles_list' => $articles_list,

    ]);
  }

  public function list($request, $response)
  {
    $user = $this->app->get_config('user');
    $category = isset($request->query['category']) ? $request->query['category'] : null;
    $query = isset($request->query['query']) ? htmlspecialchars($request->query['query']) : null;

    $params = ['published'];
    $where_clause = 'status = ?';

    // If a search query exists, prioritize it over the category filter.
    if ($query) {
      $where_clause .= ' AND (title LIKE ? OR keywords LIKE ?)';
      array_push($params, "%$query%", "%$query%");
      // Set category to null to avoid confusion in the view.
      $category = null;
    } elseif ($category) {
      // Otherwise, use the category filter if it exists.
      $where_clause .= ' AND categories LIKE ?';
      array_push($params, "%$category%");
    }

    $page = 1;
    try {
      // Sanitize page number from route parameters.
      $page = isset($request->params['page']) ? (int) $request->params['page'] : 1;
    } catch (\Exception $e) {
      $page = 1;
    }

    // Redirect if page number is invalid.
    if ($page <= 0) {
      return $response->redirect('/');
    }

    $per_page = $this->app->get_config('per_page') ?: 4;

    // Fetch the articles from the database using the constructed query.
    $articles_list = $this->app->database()->table('articles')
      ->select('*')
      ->where($where_clause, $params)
      ->order('id DESC')
      ->limit($per_page)
      ->offset(($page - 1) * $per_page)
      ->all();

    // Render the list view with all necessary data.
    return $response->render('list', [
      'flash' => $this->app->flash(),
      'articles_list' => $articles_list,
      'user' => $user,
      'category' => $category,
      'query' => $query, // Pass the query for display in the search bar.
      'pages' => $this->paginate($page, $category, $query) // Pass query to the paginate function.
    ]);
  }

  public function dashboard($request, $response)
  {
    $user = $this->app->get_config('user');
    $stats = [];

    $stats['published'] = $this->app->database()->table('articles')->select('COUNT(*) AS total')->where('status != ?', ['pending'])->first()['total'];
    $stats['pending'] = $this->app->database()->table('articles')->select('COUNT(*) AS total')->where('status = ?', ['pending'])->first()['total'];
    $stats['users'] = $this->app->database()->table('newsletter')->select('COUNT(*) AS total')->first()['total'];
    $stats['categories'] = $this->app->database()->table('categories')->select('COUNT(*) AS total')->first()['total'];

    $stats['newsletter']['sent'] = $this->app->database()->table('newsletter')->select('COUNT(*) AS total')->where('sent = ?', [1])->first()['total'];
    $stats['newsletter']['total'] = $this->app->database()->table('newsletter')->select('COUNT(*) AS total')->where('status = ?', ['subscribed'])->first()['total'];
    $stats['newsletter']['status'] = ucfirst($this->app->get_config('newsletter_status')) ?? 'Pending';
    $stats['mails'] = $this->app->database()->table('mails')->select('COUNT(*) AS total')->first()['total'];
    $stats['total_hits'] = $this->app->database()->table('articles')->select('SUM(hits) AS total')->where('status = ?', ['published'])->first()['total'] ?? 0;

    $stats['popular'] = $this->app->database()->table('articles')
      ->select('slug, title, hits')
      ->where('status = ?', ['published'])
      ->order('hits DESC')
      ->limit(5)
      ->all();

    return $response->render('dashboard', [
      'flash' => $this->app->flash(),
      'user' => $user,
      'stats' => $stats
    ]);
  }

  public function signin($request, $response)
  {
    return $response->render('signin', [
      'flash' => $this->app->flash(),
    ]);
  }

  public function signup($request, $response)
  {
    return $response->render('signup', [
      'flash' => $this->app->flash(),
    ]);
  }

  public function subscribers($request, $response)
  {
    $users_list = $this->app->database()->table('newsletter')->select()->all();

    $user = $this->app->get_config('user');
    $newsletter_current = $this->app->get_config('newsletter_current');

    if ($newsletter_current) {
      $filepath = dirname(__DIR__) . '/storage/newsletter/' . $newsletter_current;
      if (file_exists($filepath)) {
        $handle = fopen($filepath, 'r');
        $newsletter = fread($handle, filesize($filepath));
        $newsletter = json_decode($newsletter, true);
        fclose($handle);
      } else {
        $newsletter_current = '';
      }
    }

    return $response->render('subscribers', [
      'flash' => $this->app->flash(),
      'user' => $user,
      'users_list' => $users_list,
      'newsletter' => $newsletter_current ? $newsletter : [],
    ]);
  }

  public function articles($request, $response)
  {
    // Get current page from route params, default to 1.
    $page = isset($request->params['page']) ? (int) $request->params['page'] : 1;
    if ($page <= 0) {
      $page = 1;
    }

    // Set a fixed number of articles per page for the admin panel.
    $per_page = 10;

    // Get the total count of articles that are not pending.
    $total_articles = $this->app->database()->table('articles')
      ->select('COUNT(*) AS total')
      ->where("status != ?", ["pending"])
      ->first()['total'];

    // Calculate pagination data.
    $total_pages = ceil($total_articles / $per_page);
    $pages = [
      'current' => $page,
      'total' => (int) $total_pages,
      'has_next' => $page < $total_pages,
      'has_previous' => $page > 1
    ];

    // Fetch the articles for the current page.
    $articles_list = $this->app->database()->table('articles')
      ->select()
      ->where("status != ?", ["pending"])
      ->order('id DESC')
      ->limit($per_page)
      ->offset(($page - 1) * $per_page)
      ->all();

    $user = $this->app->get_config('user');

    return $response->render('articles', [
      'flash' => $this->app->flash(),
      'user' => $user,
      'articles_list' => $articles_list,
      'pages' => $pages // Pass pagination data to the view
    ]);
  }

  public function read($request, $response)
  {

    $parser = new \Parsedown();

    $slug = $request->params['slug'];
    $article = $this->app->database()->table('articles')->select()->where('slug = ?', [$slug])->first();


    if (!$article) {
      return $response->render('404', [
        'flash' => $this->app->flash(),
      ]);
    }

    $this->app->database()->table('articles')->update(['hits' => $article['hits'] + 1])->where('id = ?', [$article['id']])->execute();

    $filename = $article['filename'] . '.html';
    $filepath = dirname(__DIR__) . '/storage/articles/' . $filename;
    $handle = fopen($filepath, 'r');
    $content = fread($handle, filesize($filepath));
    fclose($handle);

    $user = $this->app->get_config('user');

    return $response->render('read', [
      'flash' => $this->app->flash(),
      'article' => $article,
      'content' => $content,
      'user' => $user
    ]);
  }

  public function page($request, $response)
  {

    $page = $request->params['page'];

    $valid = ['about', 'privacy-policy', 'terms-of-use', 'disclaimer', 'cookie-policy'];

    if (!in_array($page, $valid)) {
      return $response->redirect('/notfound');
    }

    $config = [
      "site_title" => $this->app->get_config('site_title'),
      "site_name" => $this->app->get_config('site_name'),
      "site_contact_email" => $this->app->get_config('site_contact_email'),
    ];

    $markdown = file_get_contents(dirname(__DIR__) . '/storage/pages/' . $page . '.md');

    foreach ($config as $key => $value) {
      $markdown = str_replace('{' . $key . '}', $value, $markdown);
    }

    $parser = new \Parsedown();
    $content = $parser->text($markdown);

    $user = $this->app->get_config('user');

    return $response->render('page', [
      'flash' => $this->app->flash(),
      'title' => ucfirst(str_replace('-', ' ', $page)),
      'content' => $content,
      'user' => $user
    ]);
  }

  public function settings($request, $response)
  {

    $themePaths = glob(dirname(__DIR__) . '/public/css/themes/*.css');
    $themes = [];

    foreach ($themePaths as $path) {
      if (basename($path) === 'typography.css' || basename($path) === 'default.css')
        continue;
      $themes[] = str_replace('.css', '', basename($path));
    }

    $user = $this->app->get_config('user');

    return $response->render('settings', [
      'flash' => $this->app->flash(),
      'themes' => $themes,
      'user' => $user
    ]);
  }

  public function categories($request, $response)
  {
    $categories_list = $this->app->database()->table('categories')->select()->order('id DESC')->all();

    $user = $this->app->get_config('user');

    $admin = str_contains($request->uri, 'admin');

    return $response->render($admin ? 'admin_categories' : 'categories', [
      'flash' => $this->app->flash(),
      'user' => $user,
      'categories_list' => $categories_list
    ]);
  }

  public function editor($request, $response)
  {
    $user = $this->app->get_config('user');
    $is_editing = false;
    $categories = $this->app->database()->table('categories')->select()->order('id DESC')->all();

    if ($request->uri === '/admin/editor') {
      $article = [
        'slug' => '',
        'title' => '',
        'description' => '',
        'keywords' => '',
        'thumbnail' => '',
        'status' => 'draft',
        'content' => ''
      ];
      $is_editing = false;

    } else {
      $slug = $request->params['slug'];
      $article = $this->app->database()->table('articles')->select()->where('slug = ?', [$slug])->first();

      if (!$article) {
        return $response->redirect('404');
      }

      $filename = $article['filename'] . '.html';
      $filepath = dirname(__DIR__) . '/storage/articles/' . $filename;
      if (file_exists($filepath)) {
        $article['content'] = file_get_contents($filepath);
      } else {
        $article['content'] = '';
      }

      $is_editing = true;
    }

    return $response->render('editor', [
      'flash' => $this->app->flash(),
      'user' => $user,
      'article' => $article,
      'categories' => $categories,
      'is_editing' => $is_editing
    ]);
  }

  public function mails($request, $response)
  {
    $mails_list = $this->app->database()->table('mails')->select()->order('id DESC')->all();
    $user = $this->app->get_config('user');
    return $response->render('mails', [
      'flash' => $this->app->flash(),
      'user' => $user,
      'mails_list' => $mails_list
    ]);
  }

  public function contact($request, $response)
  {
    return $response->render('contact', [
      'flash' => $this->app->flash(),
      'user' => $this->app->get_config('user')
    ]);
  }

  public function newsletter($request, $response)
  {
    return $response->render('newsletter', [
      'flash' => $this->app->flash(),
      'user' => $this->app->get_config('user')
    ]);
  }

  public function sitemap($request, $response)
  {

    $site_url = 'https://' . $_SERVER['HTTP_HOST'];
    $articles = $this->app->database()->table('articles')->select('slug, updated_at')->where('status = ?', ['published'])->all();
    $sitemap = [];
    foreach ($articles as $article) {
      $sitemap[] = [
        'loc' => $site_url . '/posts/' . $article['slug'],
        'lastmod' => date('Y-m-d', $article['updated_at'])
      ];
    }
    $sitemap[] = [
      'loc' => $site_url . '/categories',
      'lastmod' => date('Y-m-d')
    ];
    $sitemap[] = [
      'loc' => $site_url . '/sitemap',
      'lastmod' => date('Y-m-d')
    ];
    $sitemap[] = [
      'loc' => $site_url . '/',
      'lastmod' => date('Y-m-d')
    ];
    $sitemap[] = [
      'loc' => $site_url . '/contact',
      'lastmod' => date('Y-m-d')
    ];

    return $response->render('sitemap', [
      'sitemap' => $sitemap,
    ]);
  }

  public function rss($request, $response)
  {
    $articles = $this->app->database()->table('articles')
      ->select('slug, title, description, updated_at')
      ->where('status = ?', ['published'])
      ->order('updated_at', 'desc')
      ->all();

    $feed_items = [];
    foreach ($articles as $article) {
      $feed_items[] = [
        'title' => htmlspecialchars($article['title']),
        'link' => $this->app->get_config('site_url') . '/posts/' . $article['slug'],
        'description' => htmlspecialchars($article['description']),
        'pubDate' => date(DATE_RSS, $article['updated_at'])
      ];
    }

    return $response->render('rss', [
      'site_url' => $this->app->get_config('site_url') ?: 'https://' . $_SERVER['HTTP_HOST'],
      'feed_title' => $this->app->get_config('site_title'),
      'feed_description' => $this->app->get_config('site_description'),
      'feed_items' => $feed_items,
      'last_build_date' => date(DATE_RSS)
    ]);
  }

  public function manifest($request, $response)
  {
    $manifest = [
      'name' => $this->app->get_config('site_name'),
      'short_name' => explode(' ', $this->app->get_config('site_name'))[0],
      'description' => $this->app->get_config('site_description'),
      'start_url' => '/',
      'display' => 'standalone',
      'background_color' => '#ffffff',
      'theme_color' => '#000000',
      'icons' => [
        [
          'src' => '/logo.png',
          'sizes' => '192x192',
          'type' => 'image/png'
        ],
        [
          'src' => '/logo.png',
          'sizes' => '512x512',
          'type' => 'image/png'
        ]
      ]
    ];

    return $response->json($manifest);
  }

  public function page404($request, $response)
  {
    return $response->render('404');
  }

  public function pageError($request, $response)
  {
    return $response->render('error');
  }

}