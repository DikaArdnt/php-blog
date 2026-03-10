<?php

namespace App;

class Helpers
{

	public static function generateSlug($string)
	{
		$slug = strtolower($string);
		$slug = preg_replace('/[\s_]+/', '-', $slug);
		$slug = preg_replace('/[^a-z0-9-]/', '', $slug);
		$slug = preg_replace('/-+/', '-', $slug);
		$slug = trim($slug, '-');
		return $slug;
	}

}