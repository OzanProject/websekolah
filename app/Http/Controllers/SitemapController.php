<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Download;
use App\Models\News;
use App\Models\Page;
use App\Models\SchoolProfile;

class SitemapController extends Controller
{
    public function index()
    {
        $news = News::orderBy('date', 'desc')->get();
        $pages = Page::where('is_active', true)->get();
        $downloads = Download::active()->latest()->get();
        $profile = SchoolProfile::first();

        return response()->view('sitemap', [
            'news' => $news,
            'pages' => $pages,
            'downloads' => $downloads,
            'profile' => $profile,
        ])->header('Content-Type', 'text/xml');
    }
}
