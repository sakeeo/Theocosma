<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'metrics' => [
                'pages' => ['total' => 0, 'published' => 0, 'draft' => 0],
                'posts' => ['total' => 0, 'published' => 0, 'draft' => 0],
                'unreadContacts' => 0,
                'mediaCount' => 0,
            ],
            'recentPosts' => [],
            'recentContacts' => [],
        ]);
    }
}
