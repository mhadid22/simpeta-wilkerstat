<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('satuanKerja', 'wilayah.parent.parent');

        return view('profile.index', compact('user'));
    }
}
