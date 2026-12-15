<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ppdb;
use App\Models\News;
use App\Models\Program;
use App\Models\Facility;
use App\Models\Agenda;
use App\Models\Gallery;
use App\Models\FormField;

class DashboardController extends Controller
{
    public function index()
    {
        // Summary Counts
        $countPpdb = Ppdb::count();
        $countNews = News::count();
        $countProgram = Program::count();
        $countFacility = Facility::count();
        $countAgenda = Agenda::count();
        $countGallery = Gallery::count();

        // Featured fields for PPDB summary table
        $featuredFields = FormField::where('is_featured', true)
            ->where('is_active', true)
            ->orderBy('order_weight')
            ->take(2)
            ->get();

        // Recent Items
        $recentPpdb = Ppdb::orderBy('created_at', 'desc')->take(5)->get();
        $recentNews = News::orderBy('created_at', 'desc')->take(5)->get();
        $recentAgenda = Agenda::orderBy('date', 'desc')->take(5)->get();

        return view('admin.dashboard', compact(
            'countPpdb', 'countNews', 'countProgram', 'countFacility',
            'countAgenda', 'countGallery', 'featuredFields',
            'recentPpdb', 'recentNews', 'recentAgenda'
        ));
    }
}
