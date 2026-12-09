<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    /** Helpers disponibles partout (old(), csrf_field(), base_url()...) */
    protected $helpers = ['form', 'url'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    protected function estConnecte(): bool
    {
        return (bool) session()->get('isLoggedIn');
    }

    protected function estAdmin(): bool
    {
        return $this->estConnecte() && session()->get('role') === 'admin';
    }

    /** À utiliser ainsi : if ($r = $this->exigerConnexion()) { return $r; } */
    protected function exigerConnexion(): ?RedirectResponse
    {
        return $this->estConnecte()
            ? null
            : redirect()->to(base_url('login'))->with('error', 'Veuillez vous connecter.');
    }

    protected function exigerAdmin(): ?RedirectResponse
    {
        if (! $this->estConnecte()) {
            return redirect()->to(base_url('login'))->with('error', 'Veuillez vous connecter.');
        }
        return $this->estAdmin()
            ? null
            : redirect()->to(base_url('auth'))->with('error', 'Accès réservé à l\'administrateur.');
    }
}