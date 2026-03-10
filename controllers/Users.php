<?php

namespace App;

use Rakit\Validation\Validator;
use App\Captcha;

class Users
{

	protected $app;

	public function __construct($app)
	{
		$this->app = $app;
	}

	public function authenticate()
	{
		return function ($request, $response, $next) {
			$token = $this->app->cookies()->get('user');
			$user = $this->app->auth()->validate($token);

			if ($user) {
				$this->app->set_config('user', $user);
			}

			return $next($request, $response);
		};
	}

	public function authorization($roles = [])
	{
		return function ($request, $response, $next) use ($roles) {
			$user = $this->app->get_config('user');
			if (!$user) {
				$response->redirect('/login');
			}

			if ($this->app->auth()->authorize($user, $roles)) {
				return $next($request, $response);
			} else {
				return $response->redirect('/login');
			}
		};
	}

	public function signin($request, $response)
	{

		if (!Captcha::verify($request->form['captcha_code'])) {
			$this->app->flash()->set('error', 'Invalid captcha code, please try again.');
			return $response->redirect('/login');
		}

		$validator = new Validator;

		$validation = $validator->make($request->form, [
			'email' => 'required|email',
			'password' => 'required|min:6|max:20',
		]);

		$validation->setMessages([
			'email' => 'Please provide a valid email address.',
			'password' => 'Please enter a password between 6 and 20 characters.',
		]);

		$validation->validate();

		if ($validation->fails()) {
			$errors = $validation->errors()->all();
			$response->flash()->set('error', $errors);
			return $response->redirect('/login');
		}

		$data = $validation->getValidData();
		$email = $data['email'];
		$password = $data['password'];

		$user = $this->app->auth()->signin($email, $password);

		if (isset($user['error'])) {
			$response->flash()->set('error', ['Invalid email or password!']);
			return $response->redirect('/login');
		} else {
			$this->app->cookies()->set('user', $user['token']);
			return $response->redirect('/');
		}

	}

	public function signup($request, $response)
	{

		if (!Captcha::verify($request->form['captcha_code'])) {
			$this->app->flash()->set('error', 'Invalid captcha code, please try again.');
			return $response->redirect('/register');
		}

		$validator = new Validator;

		$validation = $validator->make($request->form, [
			'name' => 'required|alpha_spaces|min:6',
			'email' => 'required|email',
			'password' => 'required|min:6|max:20',
		]);

		$validation->setMessages([
			'name' => 'Please enter your name with at least 6 characters.',
			'email' => 'Please provide a valid email address.',
			'password' => 'Please enter a password between 6 and 20 characters.',
		]);

		$validation->validate();

		if ($validation->fails()) {
			$errors = $validation->errors()->all();
			$response->flash()->set('error', $errors);
			return $response->redirect('/register');
		}

		$data = $validation->getValidData();
		$name = $data['name'];
		$email = $data['email'];
		$password = $data['password'];

		$user = $this->app->auth()->signup($name, $email, $password);

		if ($user) {
			$response->flash()->set('success', 'User created successfully');
			return $response->redirect('/login');
		} else {
			$response->flash()->set('error', ['User already exists']);
			return $response->redirect('/register');
		}

	}

	public function signout($request, $response)
	{
		$this->app->cookies()->delete('user');
		$response->flash()->set('success', 'Logged out successfully');
		return $response->redirect('/login');
	}

}