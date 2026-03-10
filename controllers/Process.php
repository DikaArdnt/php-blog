<?php

namespace App;

use Rakit\Validation\Validator;
use App\Updater;
use App\Captcha;

class Process
{

  private $app;

  public function __construct($app)
  {
    $this->app = $app;
  }

  /**
   * Get Categories
   * @param \SparkPHP\Request $request
   * @param \SparkPHP\Response $response
   */
  public function categories($request, $response)
  {

    $validator = new Validator;

    $validation = $validator->make($request->form, [
      'name' => 'required|min:3|max:32',
      'description' => 'required|min:3|max:1024',
    ]);

    $validation->setMessages([
      'name' => 'Please provide a valid category name.',
      'description' => 'Please provide a description.',
    ]);

    $validation->validate();

    if ($validation->fails()) {
      $errors = $validation->errors()->all();
      $response->flash()->set('error', $errors);
      return $response->redirect('/categories');
    }

    $data = $validation->getValidData();
    $name = $data['name'];
    $description = $data['description'];
    $slug = Helpers::generateSlug($name);

    $category = $this->app->database()->table('categories')->insert([
      'name' => $name,
      'slug' => $slug,
      'description' => $description,
    ])->execute();

    $this->generate_category();

    if (!$category) {
      $response->flash()->set('error', 'Category creation failed.');
    } else {
      $response->flash()->set('success', 'Category added successfully.');
    }

    return $response->redirect('/admin/categories');
  }

  public function generate_category()
  {
    try {
      $filePath = dirname(__DIR__) . '/views/partials/categories.php';

      $categories = $this->app->database()->table('categories')->all();

      $html = '<div class="sidebar-section">
          <h3>Categories</h3>
          <ul class="sidebar-list">';

      foreach ($categories as $cat) {
        $html .= '<li><a href="/list/1?category=' . $cat['slug'] . '">' . htmlspecialchars($cat['name']) . '</a></li>';
      }

      $html .= '</ul>
        </div>';

      return file_put_contents($filePath, $html) !== false;

    } catch (\Exception $e) {
      return false;
    }
  }

  public function settings($request, $response)
  {
    $validator = new Validator;
    $dataToSave = [];

    if (isset($request->form['save_general_settings'])) {

      if (isset($request->files['logo']) && !empty($request->files['logo']['name'])) {
        if ($request->files['logo']['type'] !== 'image/png') {
          $response->flash()->set('error', 'Logo must be a PNG image.');
          return $response->redirect('/admin/settings');
        }
        move_uploaded_file(
          $request->files['logo']['tmp_name'],
          dirname(__DIR__) . '/public/logo.png'
        );
      }

      $rules = [
        'site_name' => 'required|min:3|max:64',
        'site_title' => 'required|min:3|max:64',
        'site_description' => 'required|min:3|max:2048',
        'site_url' => 'required|url|max:256',
        'site_contact_email' => 'required|email',
        'site_newsletter_email' => 'required|email',
        'per_page' => 'required|integer',
        'site_theme' => 'required',
      ];

      $messages = [
        'site_name' => 'Please provide a valid site name.',
        'site_title' => 'Please provide a valid site title.',
        'site_description' => 'Please provide a description.',
        'site_url' => 'Please provide a valid site URL.',
        'site_contact_email' => 'Please provide a valid contact email.',
        'site_newsletter_email' => 'Please provide a valid newsletter email.',
        'per_page' => 'Please provide a valid number of articles per page.',
        'site_theme' => 'Please select a theme.',
      ];

      $validation = $validator->make($request->form, $rules);
      $validation->setMessages($messages);
      $validation->validate();

      if ($validation->fails()) {
        $errors = $validation->errors()->all();
        $response->flash()->set('error', $errors);
        return $response->redirect('/admin/settings');
      }
      $dataToSave = $validation->getValidData();
    } else if (isset($request->form['save_script_settings'])) {
      $rules = [
        'head_script' => 'required',
        'body_script' => 'required',
        'ads_script' => 'required',
        'sidebar_script' => 'required',
      ];

      $messages = [
        'head_script' => 'Please provide a head script.',
        'body_script' => 'Please provide a body script.',
        'ads_script' => 'Please provide an ads script.',
        'sidebar_script' => 'Please provide a sidebar script.',
      ];

      $validation = $validator->make($request->form, $rules);
      $validation->setMessages($messages);
      $validation->validate();

      if ($validation->fails()) {
        $errors = $validation->errors()->all();
        $response->flash()->set('error', $errors);
        return $response->redirect('/admin/settings');
      }
      $dataToSave = $validation->getValidData();
    } else if (isset($request->form['save_ai_config'])) {
      $rules = [
        'ai_config.prompt' => 'max:4096',
        'ai_config.tone' => 'max:50',
        'ai_config.words' => 'required|integer|min:100|max:4000',
      ];

      $messages = [
        'ai_config.prompt' => 'Please provide a AI prompt.',
        'ai_config.tone' => 'Please provide a AI tone.',
        'ai_config.words' => 'Please set a word count for the AI. Maximum 4000.',
      ];

      $validation = $validator->make($request->form, $rules);
      $validation->setMessages($messages);
      $validation->validate();

      if ($validation->fails()) {
        $errors = $validation->errors()->all();
        $response->flash()->set('error', $errors);
        return $response->redirect('/admin/settings');
      }
      $dataToSave = $validation->getValidData();
    } else {
      $response->flash()->set('error', 'Invalid form submission.');
      return $response->redirect('/admin/settings');
    }

    if (!empty($dataToSave)) {
      if ($this->app->change_config($dataToSave)) {
        $response->flash()->set('success', 'Configuration updated successfully.');
      } else {
        $response->flash()->set('error', 'Configuration update failed.');
      }
    } else {
      $response->flash()->set('error', 'No data to save.');
    }

    return $response->redirect('/admin/settings');
  }

  public function contact($request, $response)
  {

    if (!Captcha::verify($request->form['captcha_code'])) {
      $this->app->flash()->set('error', 'Invalid captcha code, please try again.');
      return $response->redirect('/contact');
    }

    $validator = new Validator;

    $validation = $validator->make($request->form, [
      'name' => 'required|min:3|max:32',
      'email' => 'required|email',
      'message' => 'required|min:3|max:1024',
    ]);

    $validation->setMessages([
      'name' => 'Please provide a valid name.',
      'email' => 'Please provide a valid email address.',
      'message' => 'Please provide a message.',
    ]);

    $validation->validate();

    if ($validation->fails()) {
      $errors = $validation->errors()->all();
      $response->flash()->set('error', $errors);
      return $response->redirect('/contact');
    }

    $data = $validation->getValidData();
    $result = $this->app->database()->table('mails')->insert([
      'name' => htmlspecialchars($data['name']),
      'email' => htmlspecialchars($data['email']),
      'message' => htmlspecialchars($data['message']),
    ])->execute();

    if ($result) {
      $response->flash()->set('success', 'Message sent successfully.');
    } else {
      $response->flash()->set('error', 'Message sending failed.');
    }

    return $response->redirect('/contact');
  }

  public function save($request, $response)
  {
    $is_editing = !empty($request->params['slug']);

    $request->form['categories'] = implode(',', $request->form['categories'] ?? []);

    $validator = new Validator;
    $rules = [
      'title' => 'required|min:3|max:128',
      'description' => 'required|min:3|max:512',
      'thumbnail' => 'url|max:256',
      'keywords' => 'max:256',
      'categories' => 'max:256',
      'status' => 'in:published,pending,draft',
      'content' => 'required|min:3',
    ];

    if ($is_editing) {
      $rules['slug'] = 'required|alpha_dash|min:3|max:256';
    }

    $validation = $validator->make($request->form, $rules);

    $validation->setMessages([ /* ... your messages ... */]);

    $validation->validate();

    if ($validation->fails()) {
      $errors = $validation->errors()->all();
      $response->flash()->set('error', $errors);

      $redirect_path = $is_editing ? '/admin/editor/' . $request->params['slug'] : '/admin/editor';
      return $response->redirect($redirect_path);
    }

    $data = $validation->getValidData();

    if ($is_editing) {
      $slug = $request->params['slug'];
      $article = $this->app->database()->table('articles')->where('slug = ?', [$slug])->first();
      $filename = $article['filename'];

      $this->app->database()->table('articles')->where('slug = ?', [$slug])
        ->update([
          'title' => $data['title'],
          'description' => $data['description'],
          'thumbnail' => $data['thumbnail'],
          'keywords' => $data['keywords'],
          'categories' => $data['categories'],
          'status' => $data['status'],
          'updated_at' => time(),
        ])->execute();

    } else {

      $slug = Helpers::generateSlug($data['title']) . '-' . rand(1000, 9999);
      $filename = md5($slug . time());

      $this->app->database()->table('articles')
        ->insert([
          'title' => $data['title'],
          'slug' => $slug,
          'description' => $data['description'],
          'thumbnail' => $data['thumbnail'],
          'keywords' => $data['keywords'],
          'categories' => $data['categories'],
          'status' => $data['status'],
          'filename' => $filename,
          'hits' => 1,
          'updated_at' => time(),
        ])->execute();
    }

    $filepath = dirname(__DIR__) . '/storage/articles/' . $filename . '.html';
    if (!file_put_contents($filepath, $data['content'])) {
      $response->flash()->set('error', 'Failed to publish article content.');
    } else {
      $message = $is_editing ? 'Article updated successfully.' : 'Article created successfully.';
      $response->flash()->set('success', $message);
    }

    return $response->redirect('/admin/editor/' . $slug);
  }

  public function newsletter($request, $response)
  {

    if (!Captcha::verify($request->form['captcha_code'])) {
      $this->app->flash()->set('error', 'Invalid captcha code, please try again.');
      return $response->redirect('/newsletter');
    }

    $validator = new Validator;

    $validation = $validator->make($request->form, [
      'name' => 'required|min:3|max:32',
      'email' => 'required|email',
    ]);

    $validation->setMessages([
      'name' => 'Please provide a valid name.',
      'email' => 'Please provide a valid email address.',
    ]);

    $validation->validate();

    if ($validation->fails()) {
      $errors = $validation->errors()->all();
      $response->flash()->set('error', $errors);
      return $response->redirect('/contact');
    }

    $data = $validation->getValidData();

    $existing = $this->app->database()->table('newsletter')->where('email = ?', [$data['email']])->first();

    if ($existing) {
      $response->flash()->set('error', 'You are already subscribed to the newsletter.');
      return $response->redirect('/contact');
    }

    $result = $this->app->database()->table('newsletter')->insert([
      'name' => htmlspecialchars($data['name']),
      'email' => htmlspecialchars($data['email']),
      'joined' => time(),
      'status' => 'subscribed'
    ])->execute();

    if ($result) {
      $response->flash()->set('success', 'Successfully subscribed to the newsletter.');
    } else {
      $response->flash()->set('error', 'Subscription failed.');
    }

    return $response->redirect('/newsletter');
  }

  public function delete_article($request, $response)
  {

    $id = $request->params['id'];

    $article = $this->app->database()->table('articles')->where('id = ?', [$id])->first();
    if (!$article) {
      return $response->json([
        'status' => 'error',
        'message' => 'Article not found.'
      ]);
    }

    $filename = $article['filename'];
    $filepath = dirname(__DIR__) . '/storage/articles/' . $filename . '.html';
    unlink($filepath);

    $result = $this->app->database()->table('articles')->where('id = ?', [$id])->delete()->execute();

    if ($result) {
      return $response->json([
        'status' => 'success',
        'message' => 'Article deleted successfully.'
      ]);
    } else {
      return $response->json([
        'status' => 'error',
        'message' => 'Failed to delete article.'
      ]);
    }
  }

  public function delete_subscriber($request, $response)
  {

    $id = $request->params['id'];

    $result = $this->app->database()->table('newsletter')->where('id = ?', [$id])->delete()->execute();

    if ($result) {
      $response->flash()->set('success', 'Subscriber deleted successfully.');
    } else {
      $response->flash()->set('error', 'Failed to delete subscriber.');
    }

    return $response->json([
      'status' => $result ? 'success' : 'error',
      'message' => $result ? 'Subscriber deleted successfully.' : 'Failed to delete subscriber.'
    ]);
  }

  public function delete_category($request, $response)
  {

    $slug = $request->params['slug'];

    $result = $this->app->database()->table('categories')->where('slug = ?', [$slug])->delete()->execute();

    if ($result) {
      $response->flash()->set('success', 'Category deleted successfully.');
    } else {
      $response->flash()->set('error', 'Failed to delete category.');
    }

    $this->generate_category();

    return $response->json([
      'status' => $result ? 'success' : 'error',
      'message' => $result ? 'Category deleted successfully.' : 'Failed to delete category.'
    ]);
  }

  public function publish_newsletter($request, $response)
  {

    $validator = new Validator;

    $validation = $validator->make($request->form, [
      'subject' => 'required|min:3|max:128',
      'message' => 'required|min:3',
    ]);

    $validation->setMessages([
      'subject' => 'Please provide a valid subject.',
      'message' => 'Please provide a valid message.',
    ]);

    $validation->validate();

    if ($validation->fails()) {
      $errors = $validation->errors()->all();
      $response->flash()->set('error', $errors);
      return $response->redirect('/admin/subscribers');
    }

    $data = $validation->getValidData();

    $filename = time() . '.json';
    $filepath = dirname(__DIR__) . '/storage/newsletter/' . $filename;
    $handle = fopen($filepath, 'w');
    if (
      !$handle || !fwrite($handle, json_encode([
        'subject' => $data['subject'],
        'message' => $data['message'],
        'time' => time(),
      ]))
    ) {
      $response->flash()->set('error', 'Failed to save newsletter.');
      return $response->redirect('/admin/subscribers');
    }
    fclose($handle);

    $this->app->change_config([
      'newsletter_current' => $filename,
      'newsletter_status' => 'pending',
    ]);

    return $response->redirect('/admin/subscribers');
  }

  public function delete_newsletter($request, $response)
  {
    $this->app->change_config([
      'newsletter_current' => '',
      'newsletter_status' => 'finished',
    ]);

    $response->flash()->set('success', 'Newsletter deleted successfully.');

    return $response->redirect('/admin/subscribers');
  }

  public function send_newsletter($request, $response)
  {

    $key = $request->params['key'] ?? '';
    if (md5($key) !== md5($_ENV['CRON_JOB_KEY'])) {
      return $response->json(['status' => 'error', 'message' => 'Invalid Key.']);
    }

    $newsletter_current = $this->app->get_config('newsletter_current');
    if (!$newsletter_current) {
      return $response->json([
        'status' => 'error',
        'message' => 'No newsletter to send.'
      ]);
    }

    $filepath = dirname(__DIR__) . '/storage/newsletter/' . $newsletter_current;

    if (!file_exists($filepath)) {
      return $response->json([
        'status' => 'error',
        'message' => 'Newsletter file not found.'
      ]);
    }

    $handle = fopen($filepath, 'r');
    $newsletter = fread($handle, filesize($filepath));
    fclose($handle);

    $newsletter = json_decode($newsletter, true);
    if (!$newsletter) {
      return $response->json([
        'status' => 'error',
        'message' => 'Invalid newsletter file.'
      ]);
    }

    $subject = $newsletter['subject'];
    $message = $newsletter['message'];
    $time = $newsletter['time'];

    $subscribers = $this->app->database()->table('newsletter')
      ->where('status = ? AND sent = ?', ['subscribed', 0])
      ->limit(10)
      ->all();

    if (empty($subscribers)) {

      $this->app->change_config([
        'newsletter_current' => '',
        'newsletter_status' => 'finished',
      ]);

      $this->app->database()->table('newsletter')
        ->where('status = ? AND sent = ?', ['subscribed', 1])
        ->update(['sent' => 0])
        ->execute();

      return $response->json([
        'status' => 'finished',
        'message' => 'All subscribers have been sent the newsletter.'
      ]);

    }

    foreach ($subscribers as $subscriber) {
      $to = $subscriber['email'];

      $headers = "From: " . $this->app->get_config('site_newsletter_email') . "\r\n";
      $headers .= "Reply-To: " . $this->app->get_config('site_newsletter_email') . "\r\n";
      $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
      $headers .= "X-Mailer: PHP/" . phpversion();
      $sent = mail($to, $subject, $message, $headers);
      $this->app->database()->table('newsletter')
        ->where('status = ? AND sent = ?', ['subscribed', 0])
        ->limit(10)
        ->update(['sent' => 1])
        ->execute();
      if (!$sent) {
        return $response->json([
          'status' => 'error',
          'message' => 'Failed to send newsletter to ' . $subscriber['email']
        ]);
      }

    }

    return $response->json([
      'status' => 'success',
      'message' => 'Newsletter sent successfully to ' . count($subscribers) . ' subscribers.'
    ]);
  }

  public function delete_mail($request, $response)
  {

    $id = $request->params['id'];

    $result = $this->app->database()->table('mails')->where('id = ?', [$id])->delete()->execute();

    if ($result) {
      $response->flash()->set('success', 'Mail deleted successfully.');
    } else {
      $response->flash()->set('error', 'Failed to delete mail.');
    }

    return $response->redirect('/admin/mails');
  }

  public function update($request, $response)
  {
    $uploadDir = dirname(__DIR__) . '/storage/';
    $destinationPath = $uploadDir . 'upgrade.zip';

    if (isset($request->files['upgrade_file']) && $request->files['upgrade_file']['error'] === UPLOAD_ERR_OK) {

      $fileInfo = $request->files['upgrade_file'];
      $allowedMimeTypes = ['application/zip', 'application/x-zip-compressed'];

      if (!in_array($fileInfo['type'], $allowedMimeTypes)) {
        $response->flash()->set('error', 'Invalid file type. Only ZIP archives are allowed.');
        return $response->redirect('/admin/update');
      }

      if (move_uploaded_file($fileInfo['tmp_name'], $destinationPath)) {
        $updater = new Updater();
        $result = $updater->runUpdate();
        if ($result['status'] === 'error') {
          $response->flash()->set('error', $result['message']);
        } else {
          $response->flash()->set('success', 'Application updated successfully.');
        }
      } else {
        $response->flash()->set('error', 'Failed to save the file.');
      }

    } else {
      $response->flash()->set('error', 'No file uploaded or an error occurred.');
    }

    return $response->redirect('/admin/settings');
  }

}
