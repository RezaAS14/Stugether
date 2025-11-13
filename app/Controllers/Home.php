<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('forum');
    }
    public function anggota(): string
    {
        return view('forum_private_anggota');
    }
    public function admin(): string
    {
        return view('forum_private_admin');
    }
}