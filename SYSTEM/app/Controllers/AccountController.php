<?php

namespace App\Controllers;

use App\Models\UserModel;

class AccountController extends BaseController
{
    public function edit()
    {
        $user = (new UserModel())->find(session()->get('user_id'));
        if (!$user) {
            session()->destroy();
            return redirect()->to(site_url('login'))->with('error', 'Your account could not be found. Please sign in again.');
        }

        return view('account/edit', ['user' => $user]);
    }

    public function update()
    {
        $userId = (int) session()->get('user_id');
        $users = new UserModel();
        $user = $users->find($userId);
        if (!$user) {
            session()->destroy();
            return redirect()->to(site_url('login'))->with('error', 'Your account could not be found. Please sign in again.');
        }

        $fields = ['full_name', 'id_number', 'year_level', 'email', 'current_password', 'new_password', 'confirm_password'];
        foreach ($fields as $field) {
            $value = $this->request->getPost($field);
            if ($value !== null && !is_string($value)) {
                return redirect()->back()->withInput()->with('error', 'Account fields must contain valid text values.');
            }
        }

        $rules = [
            'full_name' => 'required|max_length[150]',
            'id_number' => 'required|max_length[50]',
            'year_level' => 'required|max_length[50]',
            'email' => 'required|valid_email|max_length[150]',
        ];
        $newPassword = (string) $this->request->getPost('new_password');
        if ($newPassword !== '') {
            $rules['current_password'] = 'required';
            $rules['new_password'] = 'required|min_length[8]|max_length[255]';
            $rules['confirm_password'] = 'required|matches[new_password]';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim($this->request->getPost('email')));
        $idNumber = trim($this->request->getPost('id_number'));
        $userTable = \Config\Database::connect()->table('users');
        $duplicateEmail = $userTable->where('email', $email)->where('id !=', $userId)->get()->getRowArray();
        $duplicateIdNumber = $userTable->resetQuery()->where('id_number', $idNumber)->where('id !=', $userId)->get()->getRowArray();
        if ($duplicateEmail || $duplicateIdNumber) {
            $errors = [];
            if ($duplicateEmail) {
                $errors['email'] = 'That email address is already used by another account.';
            }
            if ($duplicateIdNumber) {
                $errors['id_number'] = 'That ID number is already used by another account.';
            }
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $update = [
            'full_name' => trim($this->request->getPost('full_name')),
            'id_number' => $idNumber,
            'year_level' => trim($this->request->getPost('year_level')),
            'email' => $email,
        ];
        if ($newPassword !== '') {
            if (!password_verify((string) $this->request->getPost('current_password'), $user['password_hash'])) {
                return redirect()->back()->withInput()->with('errors', [
                    'current_password' => 'The current password is incorrect.',
                ]);
            }
            $update['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        if (!$users->update($userId, $update)) {
            log_message('error', 'Failed to update account {userId}.', ['userId' => $userId]);
            return redirect()->back()->withInput()->with('error', 'Your account could not be updated. Please try again.');
        }

        session()->set([
            'user_name' => $update['full_name'],
            'user_email' => $update['email'],
        ]);

        return redirect()->to(site_url('account'))->with('success', 'Your account details have been updated.');
    }
}
