<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\ProjectModel;

class AuthController extends BaseController
{
    public function landing()
    {
        return view('auth/landing');
    }

    public function register()
    {
        return view('auth/register');
    }

    public function store()
    {
        foreach (['full_name', 'id_number', 'year_level', 'email', 'password', 'confirm_password'] as $field) {
            if (!is_string($this->request->getPost($field))) {
                return redirect()->back()->withInput()->with('error', 'All account fields must contain valid text values.');
            }
        }
        $rules = [
            'full_name' => 'required|max_length[150]',
            'id_number' => 'required|max_length[50]|is_unique[users.id_number]',
            'year_level' => 'required|max_length[50]',
            'email' => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'password' => 'required|min_length[8]|max_length[255]',
            'confirm_password' => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $users = new UserModel();
        $users->insert([
            'full_name' => trim($this->request->getPost('full_name')),
            'id_number' => trim($this->request->getPost('id_number')),
            'year_level' => trim($this->request->getPost('year_level')),
            'email' => strtolower(trim($this->request->getPost('email'))),
            'password_hash' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);
        if (!(new ProjectModel())->first()) {
            (new ProjectModel())->insert([
                'project_name' => 'Website Redesign',
                'discord_webhook_url' => env('DISCORD_WEBHOOK_URL') ?: null,
            ]);
        }
        $db->transComplete();
        if (!$db->transStatus()) {
            log_message('error', 'Failed to register user or initialize the default project.');
            return redirect()->back()->withInput()->with('error', 'The account could not be created. Please try again.');
        }

        return redirect()->to(site_url('login'))->with('success', 'Successfully created account. You can now sign in.');
    }

    public function login()
    {
        if (session()->get('user_id')) {
            return redirect()->to(site_url('dashboard'));
        }
        return view('auth/login');
    }

    public function authenticate()
    {
        if (!is_string($this->request->getPost('email')) || !is_string($this->request->getPost('password'))) {
            return redirect()->back()->withInput()->with('error', 'Enter a valid email address and password.');
        }
        if (!$this->validate([
            'email' => 'required|valid_email',
            'password' => 'required',
        ])) {
            return redirect()->back()->withInput()->with('error', 'Enter a valid email address and password.');
        }

        $user = (new UserModel())->where('email', strtolower(trim($this->request->getPost('email'))))->first();
        if (!$user || !password_verify($this->request->getPost('password'), $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'The email or password was not recognized.');
        }

        session()->regenerate(true);
        session()->set([
            'user_id' => $user['id'],
            'user_name' => $user['full_name'],
            'user_email' => $user['email'],
        ]);

        return redirect()->to(site_url('dashboard'))->with('success', 'Successfully login. Welcome back!');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to(site_url('login'))->with('success', 'You have been signed out.');
    }

    public function forgotPassword()
    {
        return redirect()->to(site_url('login'))->with('error', 'Password recovery is not configured. Please contact your project administrator.');
    }
}
