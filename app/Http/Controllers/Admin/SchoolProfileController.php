<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSchoolProfileRequest;
use App\Models\SchoolProfile;
use App\Services\ImageService;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Facades\Storage;

class SchoolProfileController extends Controller
{
    public function edit()
    {
        $profile = $this->getOrCreateProfile();

        return view('admin.profiles.edit', compact('profile'));
    }

    public function update(UpdateSchoolProfileRequest $request)
    {
        $profile = $this->getOrCreateProfile();
        $validated = $request->validated();

        // Update translatable fields per-locale so existing translations (en/ar) are preserved
        foreach (['id', 'en', 'ar'] as $loc) {
            if (array_key_exists($loc, $validated['visi'] ?? [])) {
                $profile->setTranslation('visi', $loc, $validated['visi'][$loc]);
            }

            if (isset($validated['misi'][$loc]) && is_array($validated['misi'][$loc])) {
                $filtered = array_values(array_filter(
                    array_map(fn ($v) => is_string($v) ? trim($v) : '', $validated['misi'][$loc]),
                    fn ($v) => $v !== ''
                ));
                $profile->setTranslation('misi', $loc, $filtered);
            }

            if (array_key_exists($loc, $validated['sambutan_content'] ?? [])) {
                $cleanSambutan = HtmlSanitizer::clean($validated['sambutan_content'][$loc]);
                $profile->setTranslation('sambutan_content', $loc, $cleanSambutan);
            }
        }

        $profile->fill([
            'stat_student' => $validated['stat_student'],
            'stat_teacher' => $validated['stat_teacher'],
            'stat_class' => $validated['stat_class'],
            'stat_achievement' => $validated['stat_achievement'],
            'kepsek_name' => $validated['kepsek_name'] ?? null,
            'contact_address' => $validated['contact_address'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'contact_email' => $validated['contact_email'] ?? null,
            'contact_hours' => $validated['contact_hours'] ?? null,
            'contact_map' => $validated['contact_map'] ?? null,
            'social_facebook' => $validated['social_facebook'] ?? null,
            'social_instagram' => $validated['social_instagram'] ?? null,
            'social_youtube' => $validated['social_youtube'] ?? null,
            'contact_whatsapp' => $validated['contact_whatsapp'] ?? null,
            'whatsapp_message' => $validated['whatsapp_message'] ?? null,
            'whatsapp_greeting' => $validated['whatsapp_greeting'] ?? null,
        ]);

        if ($request->hasFile('kepsek_image')) {
            if ($profile->kepsek_image && Storage::disk('public')->exists($profile->kepsek_image)) {
                Storage::disk('public')->delete($profile->kepsek_image);
            }
            $profile->kepsek_image = ImageService::uploadAndConvertToWebp($request->file('kepsek_image'), 'profiles');
        }

        $profile->save();

        return redirect()->route('admin.profiles.edit')->with('success', 'Profil Sekolah berhasil diperbarui!');
    }

    private function getOrCreateProfile(): SchoolProfile
    {
        return SchoolProfile::first() ?? SchoolProfile::create([
            'stat_student' => 0,
            'stat_teacher' => 0,
            'stat_class' => 0,
            'stat_achievement' => 0,
        ]);
    }
}
