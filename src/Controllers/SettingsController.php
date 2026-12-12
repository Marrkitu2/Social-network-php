<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;

final class SettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        return $this->render('settings/edit', ['old' => $this->user(), 'errors' => [], 'password_errors' => []]);
    }

    public function update(Request $request): Response
    {
        $user = $this->user();
        $data = [
            'name' => $request->input('name'),
            'email' => mb_strtolower($request->input('email')),
            'bio' => $request->input('bio'),
            'location' => $request->input('location'),
            'website' => $request->input('website'),
        ];

        $v = (new Validator($data))
            ->required('name')->length('name', 2, 60)
            ->required('email')->email('email')->length('email', 3, 255)
            ->length('bio', 0, 300)
            ->length('location', 0, 60)
            ->url('website')->length('website', 0, 255);
        if (!isset($v->errors()['email']) && $this->app->users->emailExists($data['email'], (int) $user['id'])) {
            $v->addError('email', 'Ya hay otra cuenta con ese email.');
        }

        $avatar = $request->file('avatar');
        if (!$v->fails() && $avatar !== null) {
            try {
                $data['avatar_path'] = $this->app->uploader->store($avatar, 'avatars');
            } catch (ValidationException $e) {
                $v->addError('avatar', $e->getMessage());
            }
        }

        if ($v->fails()) {
            return $this->render('settings/edit', [
                'old' => $data + $user,
                'errors' => $v->errors(),
                'password_errors' => [],
            ], 422);
        }

        // Campos opcionales vacíos se guardan como NULL.
        foreach (['bio', 'location', 'website'] as $field) {
            $data[$field] = $data[$field] === '' ? null : $data[$field];
        }
        $this->app->users->updateProfile((int) $user['id'], $data);
        if (isset($data['avatar_path'])) {
            $this->app->uploader->delete($user['avatar_path']);
        }
        $this->app->auth->refresh();

        return $this->redirect('/settings', 'success', 'Perfil actualizado.');
    }

    public function deleteAvatar(Request $request): Response
    {
        $user = $this->user();
        $this->app->users->updateProfile((int) $user['id'], ['avatar_path' => null]);
        $this->app->uploader->delete($user['avatar_path']);
        return $this->redirect('/settings', 'info', 'Foto de perfil eliminada.');
    }

    public function password(Request $request): Response
    {
        $user = $this->user();
        $data = [
            'current_password' => (string) ($request->body['current_password'] ?? ''),
            'password' => (string) ($request->body['password'] ?? ''),
            'password_confirmation' => (string) ($request->body['password_confirmation'] ?? ''),
        ];
        $v = (new Validator($data))
            ->required('current_password')
            ->required('password')->length('password', 8, 72)
            ->pattern('password', '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'Debe tener al menos una letra y un número.')
            ->same('password_confirmation', 'password', 'Las contraseñas no coinciden.');

        if (!isset($v->errors()['current_password']) && !$this->app->users->passwordMatches((int) $user['id'], $data['current_password'])) {
            $v->addError('current_password', 'La contraseña actual no es correcta.');
        }
        if ($v->fails()) {
            return $this->render('settings/edit', ['old' => $user, 'errors' => [], 'password_errors' => $v->errors()], 422);
        }

        $this->app->users->updatePassword((int) $user['id'], $data['password']);
        $this->app->session->regenerate();
        return $this->redirect('/settings', 'success', 'Contraseña cambiada.');
    }
}
