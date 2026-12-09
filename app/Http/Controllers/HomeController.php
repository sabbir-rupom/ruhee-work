<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Display the Ruhee.work home page.
     */
    public function index(): View
    {
        return view('pages.home');
    }
}
