<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveVideoRequest;
use App\Models\Video;
use Illuminate\Support\Facades\DB;

class VideoController extends Controller
{
    public function index()
    {
        $videos = Video::latest()->get();
        return view('admin.videos.index', compact('videos'));
    }

    public function create()
    {
        return view('admin.videos.create');
    }

    public function store(SaveVideoRequest $request)
    {
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($request, $isActive) {
            if ($isActive) {
                Video::where('is_active', true)->update(['is_active' => false]);
            }

            $video = new Video();
            $video->setTranslation('title', 'id', $request->input('title.id'));
            $video->setTranslation('description', 'id', (string) $request->input('description.id', ''));
            $video->url = $request->input('url');
            $video->is_active = $isActive;
            $video->save();
        });

        return redirect()->route('admin.videos.index')->with('success', 'Video berhasil ditambahkan');
    }

    public function edit(Video $video)
    {
        return view('admin.videos.edit', compact('video'));
    }

    public function update(SaveVideoRequest $request, Video $video)
    {
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($request, $video, $isActive) {
            if ($isActive && !$video->is_active) {
                Video::where('is_active', true)->where('id', '!=', $video->id)->update(['is_active' => false]);
            }

            $video->setTranslation('title', 'id', $request->input('title.id'));
            $video->setTranslation('description', 'id', (string) $request->input('description.id', ''));
            $video->url = $request->input('url');
            $video->is_active = $isActive;
            $video->save();
        });

        return redirect()->route('admin.videos.index')->with('success', 'Video berhasil diperbarui');
    }

    public function destroy(Video $video)
    {
        $video->delete();

        return redirect()->route('admin.videos.index')->with('success', 'Video berhasil dihapus');
    }

    public function activate(Video $video)
    {
        DB::transaction(function () use ($video) {
            Video::where('is_active', true)->where('id', '!=', $video->id)->update(['is_active' => false]);
            $video->update(['is_active' => true]);
        });

        return redirect()->route('admin.videos.index')->with('success', 'Video telah diaktifkan');
    }
}
