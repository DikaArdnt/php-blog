<?php

namespace App;

use SparkPHP\Fetch;

class Blog
{

	protected $app;
	protected $key;

	// Initializes the Blog class and sets the API key.
	public function __construct($app)
	{
		$this->app = $app;
		$this->key = $_ENV['GEMINI_API_KEY'];
	}


	// Cleans and decodes a JSON string from the API.
	public function cleanAndDecodeJson(string $rawString)
	{
		// Find the start and end of the JSON object
		$firstBracket = strpos($rawString, '{');
		$lastBracket = strrpos($rawString, '}');

		if ($firstBracket === false || $lastBracket === false) {
			file_put_contents("error_log.txt", $rawString);
			return null;
		}

		$jsonString = substr($rawString, $firstBracket, $lastBracket - $firstBracket + 1);

		// It's still a good idea to remove the UTF-8 BOM if it exists
		if (substr($jsonString, 0, 3) === "\xEF\xBB\xBF") {
			$jsonString = substr($jsonString, 3);
		}

		$decoded = json_decode($jsonString, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			error_log("JSON Decode Failed: " . json_last_error_msg());
			file_put_contents("error_log.txt", $rawString);
			return null;
		}

		return $decoded;
	}

	// Calls the Gemini API with a given prompt.
	// It handles the cURL request and processes the response.
	public function callGeminiAPI(string $prompt)
	{
		$response = ['success' => false, 'data' => null, 'error' => null];
		$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$this->key}";

		$payload = json_encode([
			'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
			'generationConfig' => [
				"temperature" => 0.2,
				"topP" => 0.8,
				"topK" => 10,
			]
		]);

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

		$api_response = curl_exec($ch);
		$http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

		if (curl_errno($ch)) {
			$response['error'] = 'cURL Error: ' . curl_error($ch);
		} elseif ($http_status != 200) {
			$response['error'] = "API request failed with HTTP status {$http_status}. Response: {$api_response}";
		} else {
			$response_data = json_decode($api_response, true);
			if (isset($response_data['candidates'][0]['content']['parts'][0]['text'])) {
				$summary_json_raw = $response_data['candidates'][0]['content']['parts'][0]['text'];
				$json = $this->cleanAndDecodeJson($summary_json_raw);

				if ($json === null) {
					$response['error'] = "Failed to parse the JSON returned by the API.";
				} else {
					$response['success'] = true;
					$response['data'] = $json;
				}
			} else {
				$response['error'] = "Unexpected API response format. Full response: " . ($api_response['message'] ?? 'No message available');
			}
		}

		curl_close($ch);
		return $response;
	}

	// Generates a full article, either from a new title or a pending one.
	// Can be triggered manually or by a cron job.
	public function generate_articles($request, $response)
	{
		$is_cron_job = empty($request->form['title']);
		$title = $request->form['title'] ?? '';

		try {
			// If it's a cron job, get a pending title from the database.
			if ($is_cron_job) {
				$key = $request->params['key'] ?? '';
				if (md5($key) !== md5($_ENV['CRON_JOB_KEY'])) {
					throw new \Helpers\Exception('Invalid Key.');
				}

				$pending_titles = $this->app->database()->table('articles')->select('id, description')->where('status = ?', ['pending'])->all();
				if (empty($pending_titles)) {
					throw new \Helpers\Exception('No pending titles found.');
				}

				$chosen = $pending_titles[array_rand($pending_titles)];
				$this->app->database()->table('articles')->delete()->where('id = ?', [$chosen['id']])->execute();
				$title = $chosen['description'];
			}

			$categories = $this->app->database()->table('categories')->select('slug')->all();
			if (empty($categories)) {
				if (!$is_cron_job) {
					$response->flash()->set('error', 'No categories found. Please create categories first.');
					return $response->redirect('/admin/categories');
				}
				throw new \Helpers\Exception('No categories found. Cannot generate article.');
			}

			$outline = $this->generate_outline($title);

			if (!$outline) {
				throw new \Helpers\Exception('Failed to generate outline from AI.');
			}

			// Generate the article content using the AI.
			$ai_response = $this->generate_content($outline, $categories);
			if (!$ai_response['success']) {
				throw new \Helpers\Exception('Failed to generate content from AI: ' . $ai_response['error']);
			}

			$json = $ai_response['data'];
			if (!$json) {
				error_log("Failed to decode content JSON. Raw response: " . $ai_response['data']);
				throw new \Helpers\Exception('Failed to parse valid JSON from the AI response for article content.');
			}

			// Process the data and prepare it for saving.
			$json['thumbnail'] = $this->search_thumbnail($json['thumbnail']);
			$json['slug'] = Helpers::generateSlug($json['title']) . '-' . rand(1000, 9999);
			$json['filename'] = md5($json['slug']);

			// Insert the new article record into the database.
			$record = $this->app->database()->table('articles')->insert([
				'title' => $json['title'],
				'slug' => $json['slug'],
				'keywords' => implode(',', $json['keywords']),
				'categories' => implode(',', $json['categories']),
				'filename' => $json['filename'],
				'description' => $json['description'],
				'thumbnail' => $json['thumbnail'],
				'hits' => 1,
				'status' => 'published',
				'updated_at' => time()
			])->execute();

			if (!$record) {
				throw new \Helpers\Exception('Failed to save the article to the database.');
			}

			// Write the final article content to an HTML file.
			$filename = $json['filename'] . '.html';
			$filepath = dirname(__DIR__) . '/storage/articles/' . $filename;
			$handle = fopen($filepath, 'w');

			if (!$handle) {
				throw new \Helpers\Exception("Could not open file for writing: {$filepath}");
			}

			$parser = new \Parsedown();
			$lines = preg_split("/\r\n|\n|\r/", $json['content']);
			$content_for_html = implode("\n", array_slice($lines, 2));
			$html = $parser->text($content_for_html);

			if (fwrite($handle, $html) === false) {
				fclose($handle);
				throw new \Helpers\Exception('Failed to write content to the article file.');
			}
			fclose($handle);

			// Return a success message.
			$success_message = 'Article "' . $json['title'] . '" published successfully!';
			if ($is_cron_job) {
				return $response->json([
					'status' => 'success',
					'message' => $success_message,
					'article' => [
						'title' => $json['title'],
						'slug' => $json['slug'],
					]
				]);
			} else {
				$response->flash()->set('success', $success_message);
				return $response->redirect('/admin/articles');
			}
		} catch (\Exception $e) {
			$error_message = $e->getMessage();
			if ($is_cron_job) {
				return $response->json(['status' => 'error', 'message' => $error_message]);
			} else {
				$response->flash()->set('error', $error_message);
				return $response->redirect('/admin/articles');
			}
		}
	}

	public function generate_outline($title)
	{
		$prompt = "
            Generate a simple and effective blog post outline for the title: \"{$title}\".
            The outline should be catchy, SEO-friendly, and have a human tone.
            The entire outline text should be 400 words or less.

            Use this format exactly:
            '
                Title: [Your Blog Title]
                Introduction
                - Brief context or hook.
                - Why the topic matters.
                Main Point 1
                - Key idea or argument.
                - One supporting detail or example.
                Main Point 2
                - Key idea or argument.
                - One supporting detail or example.
                Conclusion
                - Quick recap.
                - Call-to-action or final thought.
                Persona: Define the tone/person writing this (e.g., Friendly Expert, Casual Blogger).
            '

			Use friendly day-to-day language, avoid jargon or complex terms.
			Make it engaging and relatable, as if you're explaining to a friend.

            Format the output as a valid JSON object with a single key \"outline\":
            {
                \"outline\": \"string\"
            }
        ";

		$api_response = $this->callGeminiAPI($prompt);

		if (!$api_response['success']) {
			error_log('Gemini API Error: ' . $api_response['error']);
			return false;
		}

		/**
		 * @var array<string, mixed>
		 */
		$json = $api_response['data'];

		if (isset($json['outline']) && is_string($json['outline'])) {
			return $json['outline'];
		}

		return false;
	}

	// This function generates new blog post titles using the AI.
	// It is intended to be called by a cron job.
	public function generate_titles($request, $response)
	{
		$key = $request->params['key'] ?? '';
		if (md5($key) !== md5($_ENV['CRON_JOB_KEY'])) {
			return $response->json(['status' => 'error', 'message' => 'Invalid Key.']);
		}

		$categories = $this->app->database()->table('categories')
			->select('name')
			->all();

		if (empty($categories)) {
			return $response->json(['status' => 'error', 'message' => 'No categories found.']);
		}

		$category_list = implode(', ', array_column($categories, 'name'));

		$prompt = "
			Generate outline for 3 topics, catchy, and SEO-friendly blog post for the any three of following categories: {$category_list}.
			Ensure the outlines are unique (human tone) and authentic. Each description should be only of 200 words or less.

			Example of outline as a string:
			'
				Title: [Your Blog Title]I
				Introduction
				Brief context or hook.
				Why the topic matters.
				Main Point 1
				Key idea or argument.
				One supporting detail or example.
				Main Point 2
				Key idea or argument.
				One supporting detail or example.
				Main Point 3 (optional)
				Key idea or argument.
				One supporting detail or example.
				Conclusion
				Quick recap.
				Call-to-action or final thought.
				Persona : Define the tone / person who is writing this.
			'


			Format the output as a valid JSON object following this exact schema:
			{
				\"descriptions\": [\"string\", \"string\", \"string\"]
			}
		";

		$api_response = $this->callGeminiAPI($prompt);

		if (!$api_response['success']) {
			return $response->json(['status' => 'error', 'message' => 'Failed to generate titles from AI: ' . $api_response['error']]);
		}

		$json = $api_response['data'];

		if (!$json || !isset($json['descriptions']) || !is_array($json['descriptions'])) {
			error_log("Failed to decode titles JSON. Raw response: " . print_r($api_response['data'], true));
			return $response->json(['status' => 'error', 'message' => 'AI returned an invalid JSON format for titles.']);
		}

		$count = 0;
		foreach ($json['descriptions'] as $description) {
			if (empty($description))
				continue;
			$record = $this->app->database()->table('articles')->insert([
				'title' => 'Pending',
				'description' => $description,
				'status' => 'pending',
				'updated_at' => time()
			])->execute();

			if ($record) {
				$count++;
			}
		}

		return $response->json([
			'status' => 'success',
			'message' => "$count outlines generated!",
			'data' => $json['descriptions']
		]);
	}

	public function generate_content($outline, $categories)
	{
		$config = $this->app->get_config('ai_config');

		$categories_string = implode(',', array_column($categories, 'slug'));

		$prompt = "
			Generate a blog post with the outline: $outline

			User's Core Prompt: " . $config['prompt'] . "

			Improve the title to be catchy, emotionally resonant, and SEO-friendly, but don't include the title in the main content body itself.
			Add exactly 6 relevant keywords (formatted as slugs).
			Write the content in about " . $config['words'] . " words using markdown format.

			Adopt the following humanizing writing style:

			1.  Persona: Write as if you're talking to a friend over coffee—informal, warm, and genuine. Use contractions and address the reader directly.
			2.  Vocabulary: Avoid overly formal or academic language. Replace complex words with simpler, everyday alternatives. (e.g., instead of 'utilize,' say 'use'; instead of 'aspirations,' say 'dreams' or 'desires').
			3.  Rhythm: Vary your sentence length. Mix shorter, punchier sentences with slightly longer ones. Read it aloud to ensure it has a natural, spoken rhythm.
			4.  Tone: Be conversational and relatable. It's okay to use gentle colloquialisms (like 'a heck of a lot' or 'let's get real') to make the text feel grounded and less like a perfect, sterile AI output.
			
			Use sub-headings (##) to structure the content.
			The content must be SEO Friendly.
			Provide a short, 2-word keyword phrase for a thumbnail image search.
			Provide a meta description of around 20-30 words that evokes curiosity or emotion.
			Choose up to 3 valid categories for this article from the following list: $categories_string.
			If the 'User's Core Prompt' provides image links, insert them into the content.

			The final output must be in a valid JSON format that matches this exact schema.
			Do not include any markdown formatting, code block fences, or any explanatory text outside of the JSON object itself.
			IMPORTANT: Ensure that any double-quote (\") characters used inside the title, content, or description strings are properly escaped with a backslash (\\\").
						
			{
				\"title\": \"string\",
				\"keywords\": [\"string\"],
				\"content\": \"string\",
				\"description\": \"string\",
				\"categories\": [\"string\"],
				\"thumbnail\": \"string\"
			}
		";

		return $this->callGeminiAPI($prompt);
	}

	// Searches for a thumbnail image using the Pexels API.
	// It returns the URL of a landscape image or false on failure.
	public function search_thumbnail($query)
	{
		if (empty($query)) {
			return false;
		}

		$response = Fetch::request('https://api.pexels.com/v1/search?query=' . urlencode($query) . '&per_page=1&orientation=landscape', [
			'method' => 'GET',
			'headers' => [
				'Authorization' => $_ENV['PEXELS_API_KEY']
			]
		]);

		$data = $response->json();

		if ($response->status() === 200 && !empty($data['photos'][0]['src']['landscape'])) {
			return $data['photos'][0]['src']['landscape'];
		} else {
			return false;
		}
	}
}
