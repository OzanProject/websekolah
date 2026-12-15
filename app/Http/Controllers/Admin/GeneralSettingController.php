<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGeneralSettingRequest;
use App\Models\SchoolProfile;
use App\Services\ImageService;
use Illuminate\Support\Facades\Storage;

class GeneralSettingController extends Controller
{
    /**
     * Show the form for editing the specified resource.
     */
    public function edit()
    {
        $profile = SchoolProfile::first() ?? new SchoolProfile();
        return view('admin.settings.general', compact('profile'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateGeneralSettingRequest $request)
    {
        $profile = SchoolProfile::first() ?? new SchoolProfile();

        $data = $request->only([
            'school_name',
            'school_tagline',
            'school_description',
            'google_site_verification',
            'google_analytics',
            'google_tag_manager',
            'school_npsn',
            'school_nss',
            'school_accreditation',
            'tinymce_api_key',
            'hero_btn1_text',
            'hero_btn1_url',
            'hero_btn2_text',
            'hero_btn2_url',
        ]);

        // Handle School Logo removal or upload
        if ($request->boolean('remove_school_logo') && !$request->hasFile('school_logo')) {
            if ($profile->school_logo && !filter_var($profile->school_logo, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($profile->school_logo)) {
                Storage::disk('public')->delete($profile->school_logo);
            }
            $data['school_logo'] = null;
        }

        if ($request->hasFile('school_logo')) {
            if ($profile->school_logo && !filter_var($profile->school_logo, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($profile->school_logo)) {
                Storage::disk('public')->delete($profile->school_logo);
            }

            $data['school_logo'] = ImageService::uploadAndConvertToWebp($request->file('school_logo'), 'images/logo');
        }

        // Process Hero Slides & clean up orphaned local files
        if ($request->has('slides')) {
            $previousLocalImages = collect(is_array($profile->hero_slides) ? $profile->hero_slides : [])
                ->pluck('image')
                ->filter(fn ($img) => is_string($img) && $img !== '' && !filter_var($img, FILTER_VALIDATE_URL))
                ->values()
                ->all();

            $slidesData = [];
            $retainedLocalImages = [];

            foreach ($request->input('slides', []) as $index => $slideInput) {
                $tag = trim((string) ($slideInput['tag'] ?? ''));
                $title = trim((string) ($slideInput['title'] ?? ''));
                $desc = trim((string) ($slideInput['desc'] ?? ''));
                $image = trim((string) ($slideInput['old_image'] ?? ''));

                if ($request->hasFile("slides.{$index}.image")) {
                    $image = ImageService::uploadAndConvertToWebp($request->file("slides.{$index}.image"), 'images/hero');
                }

                // Skip completely empty slide rows
                if ($tag === '' && $title === '' && $desc === '' && $image === '') {
                    continue;
                }

                if ($image !== '' && !filter_var($image, FILTER_VALIDATE_URL)) {
                    $retainedLocalImages[] = $image;
                }

                $slidesData[] = [
                    'tag' => $tag,
                    'title' => $title,
                    'desc' => $desc,
                    'image' => $image,
                ];
            }

            // Delete local hero images that are no longer referenced
            $orphanedImages = array_diff($previousLocalImages, $retainedLocalImages);
            foreach ($orphanedImages as $orphan) {
                if (Storage::disk('public')->exists($orphan)) {
                    Storage::disk('public')->delete($orphan);
                }
            }

            $data['hero_slides'] = $slidesData;
        }

        $profile->fill($data);
        $profile->save();

        $activeTab = $request->input('active_tab', 'tab-identity');

        return redirect()
            ->route('admin.settings.general.edit')
            ->with('success', 'Pengaturan Umum berhasil diperbarui.')
            ->with('active_tab', $activeTab);
    }
}
