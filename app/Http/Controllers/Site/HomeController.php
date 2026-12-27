<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\HomeContent;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('home', HomeContent::get());
    }
}
