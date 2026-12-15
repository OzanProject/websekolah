<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PageController extends Controller
{
    public function profil()
    {
        $profile = \App\Models\SchoolProfile::first();
        return view('pages.profil', compact('profile'));
    }

    public function program()
    {
        $programs = \App\Models\Program::all();
        return view('pages.program', compact('programs'));
    }

    public function galeri()
    {
        $galleryItems = \App\Models\Gallery::all();
        $gallery = $galleryItems->map(function($item) {
            return [
                'src' => filter_var($item->image_path, FILTER_VALIDATE_URL) ? $item->image_path : asset('storage/' . $item->image_path),
                'title' => $item->title
            ];
        })->toArray();
        
        $video = \App\Models\Video::where('is_active', true)->first();

        return view('pages.galeri', compact('gallery', 'video'));
    }

    public function agenda()
    {
        $agenda = \App\Models\Agenda::orderedUpcomingFirst()
            ->get()
            ->map(fn ($item) => $item->toDisplayArray())
            ->toArray();

        return view('pages.agenda', compact('agenda'));
    }

    public function fasilitas()
    {
        $facilityItems = \App\Models\Facility::all();
        $facilities = $facilityItems->map(function($item) {
            return [
                'title' => $item->title,
                'desc' => $item->description,
                'icon' => $item->icon ?: 'building-2',
                'image' => filter_var($item->image_path, FILTER_VALIDATE_URL) ? $item->image_path : asset('storage/' . $item->image_path),
            ];
        })->toArray();

        return view('pages.fasilitas', compact('facilities'));
    }

    public function ekstrakurikuler()
    {
        $extracurricularItems = \App\Models\Extracurricular::all();
        $extracurriculars = $extracurricularItems->map(function($item) {
            return [
                'name' => $item->name,
                'desc' => $item->description,
                'icon' => $item->icon ?: 'activity',
                'image' => $item->image_path ? (filter_var($item->image_path, FILTER_VALIDATE_URL) ? $item->image_path : asset('storage/' . $item->image_path)) : null,
            ];
        })->toArray();

        return view('pages.ekstrakurikuler', compact('extracurriculars'));
    }

    public function kontak()
    {
        $profile = \App\Models\SchoolProfile::first();
        return view('pages.kontak', compact('profile'));
    }

    public function showCustomPage($slug)
    {
        $page = \App\Models\Page::where('slug', $slug)->where('is_active', true)->firstOrFail();
        return view('pages.custom', compact('page'));
    }
}
