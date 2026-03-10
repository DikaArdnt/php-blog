<form action="/list/1" method="get">
  <label class="search-bar">
    <i class="fa-light fa-nfc-magnifying-glass"></i>
    
    <!-- I've also added the query to the input's value so it stays in the search box -->
    <input type="text" name="query" placeholder="Search..." value="<?= $query ?? ''?>" required>
    
    <button type="submit">Search</button>
  </label>
</form>

<?php if (!empty($query)): ?>
    <p style="font-size: 1.2rem; font-weight: 600; width: 100%; text-overflow: ellipsis; white-space: nowrap; overflow: hidden;" class="search-results-heading">
        Showing results for "<?= $query ?>"
    </p>
<?php endif; ?>