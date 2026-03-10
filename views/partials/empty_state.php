<?php

$empty_states = [
  'article' => [
    'title' => 'No Articles Found',
    'message' => 'It looks like there are no articles here yet. Why not be the first to create one?',
  ],
  'search' => [
    'title' => 'No Results Found',
    'message' => 'We couldn\'t find anything matching your search. Please try a different keyword.',
  ],
  'categories' => [
    'title' => 'No Categories Created',
    'message' => 'Organize your articles by creating categories. Get started by adding your first one.',
  ],
  'home' => [
    'title' => 'Welcome to Your Dashboard',
    'message' => 'This is your home page. It looks a bit empty right now. Start by creating some content!',
  ]
];

$state = $empty_states[$state ?? 'home'] ?? $empty_states['home'] ?? [] ; // Default state, can be changed based on context

?>

<div class="empty_state">
  <h3><?php echo htmlspecialchars($state['title']); ?></h3>
  <p><?php echo htmlspecialchars($state['message']); ?></p>
  <a href="/" class="btn-primary">Back to Home</a>
</div>