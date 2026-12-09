<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('V_accueil');
    }


}
