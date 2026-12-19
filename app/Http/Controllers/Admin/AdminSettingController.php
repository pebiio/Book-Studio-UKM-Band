<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    public function index()
    {
        $settings = Setting::pluck('value', 'key');
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'tagline' => ['required', 'string', 'max:160'],
            'campus' => ['required', 'string', 'max:160'],
            'address' => ['required', 'string', 'max:300'],
            'maps_url' => ['required', 'url', 'max:300'],
            'closed_dates' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        foreach (['site_name', 'tagline', 'campus', 'address', 'maps_url', 'closed_dates'] as $key) {
            Setting::setValue($key, $data[$key] ?? '');
        }

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('branding', 'public');
            Setting::setValue('logo_path', 'storage/' . $path);
        }

        ActivityLog::record($request->user(), 'UPDATE_SETTINGS', 'Memperbarui pengaturan studio.');

        return back()->with('success', 'Pengaturan studio berhasil disimpan.');
    }
}
