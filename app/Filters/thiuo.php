<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Autorise tout utilisateur connecté (partenaire ou admin).
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Votre login pose 'isLoggedIn' et 'user_id' dans la session
        if (! session()->get('isLoggedIn') || ! session()->get('user_id')) {
            return $request->isAJAX()
                ? service('response')->setStatusCode(401)
                : redirect()->to(base_url('login'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}