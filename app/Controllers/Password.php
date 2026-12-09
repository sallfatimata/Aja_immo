<?php

namespace App\Controllers;

use App\Models\M_user;

class Password extends BaseController
{
    private const TOKEN_TTL = 3600; // le lien est valable 1 heure

    /* =========================================================
     *  1. MOT DE PASSE OUBLIÉ (utilisateur non connecté)
     * ========================================================= */

    // Formulaire : saisir son email
    public function forgot()
    {
        return view('auth/forgot');
    }

    // Vérifie l'email puis ouvre directement la page de nouveau mot de passe
    public function sendLink()
    {
        if (! $this->validate(['email' => 'required|valid_email'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim($this->request->getPost('email')));
        $user  = (new M_user())->where('email', $email)->first();

        if (! $user) {
            return redirect()->back()->withInput()
                ->with('error', 'Aucun compte ne correspond à cette adresse email.');
        }

        // Jeton à usage unique : il empêche d'ouvrir directement la page de
        // réinitialisation sans être passé par ce formulaire.
        $token = bin2hex(random_bytes(32));
        $db    = db_connect();

        $db->table('password_resets')->where('email', $email)->delete();
        $db->table('password_resets')->insert([
            'email'      => $email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + 600), // 10 minutes pour saisir le nouveau mot de passe
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Pas d'email : on ouvre tout de suite la page "Nouveau mot de passe"
        return redirect()->to(base_url('password/reset/' . $token));
    }

    // Page ouverte depuis le lien reçu par email
    public function reset(string $token)
    {
        if (! $this->findValidReset($token)) {
            return redirect()->to(base_url('mot-de-passe-oublie'))
                ->with('error', 'Ce lien est invalide ou a expiré. Faites une nouvelle demande.');
        }

        return view('auth/reset', ['token' => $token]);
    }

    // Enregistre le nouveau mot de passe choisi via le lien
    public function updateReset()
    {
        $rules = [
            'token'            => 'required',
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $token = $this->request->getPost('token');
        $reset = $this->findValidReset($token);

        if (! $reset) {
            return redirect()->to(base_url('mot-de-passe-oublie'))
                ->with('error', 'Ce lien est invalide ou a expiré. Faites une nouvelle demande.');
        }

        $hash = password_hash($this->request->getPost('password'), PASSWORD_DEFAULT);
        (new M_user())->where('email', $reset['email'])->set('password', $hash)->update();

        // Le lien ne peut servir qu'une seule fois
        db_connect()->table('password_resets')->where('email', $reset['email'])->delete();

        return redirect()->to(base_url('login'))
            ->with('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
    }

    /* =========================================================
     *  2. CHANGER SON MOT DE PASSE (utilisateur connecté)
     * ========================================================= */

    public function change()
    {
        if (! session()->get('user_id')) {
            return redirect()->to(base_url('login'));
        }
        return view('auth/change');
    }

    public function store()
    {
        $userId = session()->get('user_id');
        if (! $userId) {
            return redirect()->to(base_url('login'))
                ->with('error', 'Vous devez être connecté pour modifier votre mot de passe.');
        }

        $rules = [
            'current_password' => 'required',
            'password'         => 'required|min_length[8]|differs[current_password]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userModel = new M_user();
        $user      = $userModel->find($userId);

        // On vérifie l'ancien mot de passe avant d'autoriser le changement
        if (! $user || ! password_verify($this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'L\'ancien mot de passe est incorrect.');
        }

        $userModel->update($userId, [
            'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);

        return redirect()->back()->with('success', 'Votre mot de passe a été mis à jour.');
    }

    /* =========================================================
     *  Utilitaire
     * ========================================================= */

    private function findValidReset(string $token): ?array
    {
        return db_connect()->table('password_resets')
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()->getRowArray();
    }
}