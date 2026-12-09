<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Bloque l'accès aux routes admin si l'utilisateur n'est pas connecté
 * avec le rôle 'admin'. C'est la SEULE protection qui compte : masquer
 * le bouton "Admin" dans la vue est juste un confort d'affichage,
 * n'importe aqui peut deviner ou trouver l'URL /admin/... sinon.
 */
class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('role') !== 'admin') {
            session()->setFlashdata('error', "Vous devez être connecté en tant qu'administrateur pour accéder à cette page.");
            return redirect()->to('/login');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Rien à faire après la requête.
    }
}
