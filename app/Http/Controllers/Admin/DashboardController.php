<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactSubmission;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManageContacts = $user !== null && $user->can('contacts.manage');

        $pagesPublished = Page::query()->where('status', ContentStatus::Published)->count();
        $pagesDraft = Page::query()->where('status', ContentStatus::Draft)->count();

        $postsPublished = Post::query()->where('status', ContentStatus::Published)->count();
        $postsDraft = Post::query()->where('status', ContentStatus::Draft)->count();

        $unreadContacts = $canManageContacts
            ? ContactSubmission::query()->where('status', SubmissionStatus::New)->count()
            : 0;

        $mediaCount = MediaAsset::query()->count();

        $recentPosts = Post::query()
            ->with(['category:id,name', 'author:id,name'])
            ->latest('id')
            ->limit(5)
            ->get();

        $recentContacts = $canManageContacts
            ? ContactSubmission::query()
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        return view('admin.dashboard', [
            'metrics' => [
                'pages' => [
                    'total' => $pagesPublished + $pagesDraft,
                    'published' => $pagesPublished,
                    'draft' => $pagesDraft,
                ],
                'posts' => [
                    'total' => $postsPublished + $postsDraft,
                    'published' => $postsPublished,
                    'draft' => $postsDraft,
                ],
                'unreadContacts' => $unreadContacts,
                'mediaCount' => $mediaCount,
            ],
            'recentPosts' => $recentPosts,
            'recentContacts' => $recentContacts,
        ]);
    }
}
