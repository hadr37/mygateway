<?php

namespace App\Http\Controllers;

use App\Support\TemplateLibrary;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(): View
    {
        return view('templates.index', ['templates' => TemplateLibrary::all()]);
    }
}
