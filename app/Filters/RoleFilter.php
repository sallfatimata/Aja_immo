<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userRole = session()->get('role');

        // $arguments = ['admin'] par ex, défini via 'role:admin' dans les routes
        if (! $arguments || ! in_array($userRole, $arguments, true)) {
            return redirect()->to(base_url('admin'))
                ->with('error', "Vous n'avez pas accès à cette section.");
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // rien
    }
}