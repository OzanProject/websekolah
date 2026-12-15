<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePpdbSettingRequest;
use App\Models\FormRequirement;
use App\Models\FormSection;
use App\Models\SchoolProfile;

class PpdbSettingController extends Controller
{
    /**
     * Show the form for editing PPDB settings.
     */
    public function edit()
    {
        $profile = SchoolProfile::first() ?? new SchoolProfile();
        $sections = FormSection::with(['fields' => function ($q) {
            $q->orderBy('order_weight');
        }])->orderBy('order_weight')->get();
        $requirements = FormRequirement::orderBy('order_weight')->get();

        return view('admin.settings.ppdb', compact('profile', 'sections', 'requirements'));
    }

    /**
     * Update the PPDB settings in storage.
     */
    public function update(UpdatePpdbSettingRequest $request)
    {
        $profile = SchoolProfile::first() ?? new SchoolProfile();

        $profile->ppdb_active = $request->boolean('ppdb_active');
        $profile->ppdb_year = $request->input('ppdb_year');
        $profile->ppdb_slug = $request->input('ppdb_slug');

        $profile->setTranslation('ppdb_title', 'id', (string) $request->input('ppdb_title', ''));
        $profile->setTranslation('ppdb_description', 'id', (string) $request->input('ppdb_description', ''));
        $profile->setTranslation('ppdb_button_text', 'id', (string) $request->input('ppdb_button_text', ''));

        $profile->save();

        return redirect()->route('admin.settings.ppdb.edit')->with('success', 'Pengaturan PPDB berhasil diperbarui.');
    }
}
