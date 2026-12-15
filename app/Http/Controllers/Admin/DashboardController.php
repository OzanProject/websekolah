<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\ContactMessage;
use App\Models\Extracurricular;
use App\Models\Facility;
use App\Models\FormField;
use App\Models\Gallery;
use App\Models\News;
use App\Models\Ppdb;
use App\Models\Program;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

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
        $countExtracurricular = Extracurricular::count();

        // PPDB Status Breakdown (single aggregated query)
        $ppdbByStatus = Ppdb::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $ppdbPending = (int) ($ppdbByStatus['menunggu'] ?? 0);
        $ppdbAccepted = (int) ($ppdbByStatus['diterima'] ?? 0);
        $ppdbRejected = (int) ($ppdbByStatus['ditolak'] ?? 0);

        // Actionable alerts for Admin
        $unreadMessages = ContactMessage::where('is_read', false)->count();
        $pendingUsers = User::where('is_approved', false)->count();

        // Site overview
        $profile = SchoolProfile::first();
        $visitorCount = (int) ($profile?->visitor_count ?? 0);
        $ppdbActive = (bool) ($profile?->ppdb_active ?? false);

        // Featured fields for PPDB summary table
        $featuredFields = FormField::where('is_featured', true)
            ->where('is_active', true)
            ->orderBy('order_weight')
            ->take(2)
            ->get();

        // Recent Items
        $recentPpdb = Ppdb::orderBy('created_at', 'desc')->take(5)->get();
        $recentNews = News::with(['category:id,name', 'author:id,name'])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();
        $recentAgenda = Agenda::orderedUpcomingFirst()->take(5)->get();

        return view('admin.dashboard', compact(
            'countPpdb', 'countNews', 'countProgram', 'countFacility',
            'countAgenda', 'countGallery', 'countExtracurricular',
            'ppdbPending', 'ppdbAccepted', 'ppdbRejected',
            'unreadMessages', 'pendingUsers', 'visitorCount', 'ppdbActive',
            'featuredFields', 'recentPpdb', 'recentNews', 'recentAgenda'
        ));
    }
}
