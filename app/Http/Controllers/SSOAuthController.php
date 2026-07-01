<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class SSOAuthController extends Controller
{
    public function __construct()
    {
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('Login');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $attributes = $request->validate([
            'code'      => 'required',
            'email'     => 'required',
            'password'  => 'required',
        ]);

        return $attributes;
    }
}
