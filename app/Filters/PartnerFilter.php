<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PartnerFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('isLoggedIn') || session()->get('role') !== 'partenaire') {
            return redirect()->to(base_url('login'))->with('error', 'Connexion requise.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}