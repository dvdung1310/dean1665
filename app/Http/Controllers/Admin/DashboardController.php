<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Media, Post};
class DashboardController extends Controller { public function __invoke() { return view('admin.dashboard', ['posts' => Post::count(), 'media' => Media::count()]); } }
