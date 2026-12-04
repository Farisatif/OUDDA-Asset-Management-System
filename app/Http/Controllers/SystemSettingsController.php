<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SystemSettingsController extends Controller
{
    public function index()
    {
        $settings = SystemSetting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->paginate(25);

        return view('settings.index', compact('settings'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:255', 'regex:/^[a-z][a-z0-9_.-]*$/', Rule::unique('system_settings', 'key')],
            'group' => ['required', 'string', 'max:100'],
            'value' => ['nullable', 'string', 'max:10000'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $setting = SystemSetting::create($data);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'setting.created',
            'entity_type' => SystemSetting::class,
            'entity_id' => $setting->id,
            'description' => 'إنشاء إعداد نظام',
            'new_values' => $setting->only(['key', 'group', 'value', 'description']),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->route('settings.index')->with('success', 'تمت إضافة إعداد النظام.');
    }

    public function update(Request $request, SystemSetting $setting)
    {
        $data = $request->validate([
            'group' => ['required', 'string', 'max:100'],
            'value' => ['nullable', 'string', 'max:10000'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $setting->only(['group', 'value', 'description']);
        $setting->update($data);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'setting.updated',
            'entity_type' => SystemSetting::class,
            'entity_id' => $setting->id,
            'description' => 'تعديل إعداد نظام',
            'old_values' => $old,
            'new_values' => $setting->only(['group', 'value', 'description']),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return redirect()->route('settings.index')->with('success', 'تم حفظ الإعداد.');
    }
}
