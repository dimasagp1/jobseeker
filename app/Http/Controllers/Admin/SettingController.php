<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        $company = Company::first();

        if (!$company) {
            $company = Company::create([
                'company_name' => 'HerbaTech Job Portal',
                'company_email' => 'hr@herbatech.co.id',
                'industry' => 'Healthcare & Technology',
                'theme_palette' => 'emerald',
                'default_theme_mode' => 'light',
                'is_active' => true,
            ]);
        }

        return Inertia::render('Admin/Settings/Index', [
            'settings' => [
                'company_name' => $company->company_name ?? '',
                'company_description' => $company->company_description ?? '',
                'company_website' => $company->company_website ?? '',
                'industry' => $company->industry ?? '',
                'company_size' => $company->company_size ?? '',
                'facebook' => $company->facebook ?? '',
                'twitter' => $company->twitter ?? '',
                'linkedin' => $company->linkedin ?? '',
                'instagram' => $company->instagram ?? '',
                'company_profile_url' => $company->company_profile_url ?? '',
                'hero_title' => $company->hero_title ?? '',
                'hero_description' => $company->hero_description ?? '',
                'hero_cta_text' => $company->hero_cta_text ?? '',
                'register_title' => $company->register_title ?? '',
                'register_description' => $company->register_description ?? '',
                'guest_banner_title' => $company->guest_banner_title ?? '',
                'guest_banner_description' => $company->guest_banner_description ?? '',
                'pdf_header_title' => $company->pdf_header_title ?? '',
                'pdf_header_subtitle' => $company->pdf_header_subtitle ?? '',
                'theme_palette' => $company->theme_palette ?? 'emerald',
                'default_theme_mode' => $company->default_theme_mode ?? 'light',
                'company_logo_url' => $company->company_logo ? asset('storage/' . $company->company_logo) : null,
                'favicon_url' => $company->favicon ? asset('storage/' . $company->favicon) : null,
                'hero_image_url' => $company->hero_image ? asset('storage/' . $company->hero_image) : null,
                'guest_banner_image_url' => $company->guest_banner_image ? asset('storage/' . $company->guest_banner_image) : null,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $company = Company::firstOrFail();

        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'company_description' => 'nullable|string',
            'company_logo' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'favicon' => 'nullable|image|mimes:ico,png,jpg,jpeg|max:1024',
            'facebook' => 'nullable|url|max:255',
            'twitter' => 'nullable|url|max:255',
            'linkedin' => 'nullable|url|max:255',
            'instagram' => 'nullable|url|max:255',
            'company_profile_url' => 'nullable|url|max:255',
            'hero_title' => 'nullable|string|max:255',
            'hero_description' => 'nullable|string',
            'hero_image' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'hero_cta_text' => 'nullable|string|max:50',
            'register_title' => 'nullable|string|max:255',
            'register_description' => 'nullable|string',
            'guest_banner_title' => 'nullable|string|max:255',
            'guest_banner_description' => 'nullable|string',
            'guest_banner_image' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'industry' => 'nullable|string|max:255',
            'company_size' => 'nullable|integer|min:1',
            'company_website' => 'nullable|url|max:255',
            'pdf_header_title' => 'nullable|string|max:255',
            'pdf_header_subtitle' => 'nullable|string|max:255',
            'theme_palette' => 'nullable|string|in:emerald,indigo,ocean,violet,amber,rose',
            'default_theme_mode' => 'nullable|string|in:light,dark',
        ]);

        foreach (['company_logo' => 'company/logos', 'favicon' => 'company/favicons', 'hero_image' => 'company/hero', 'guest_banner_image' => 'company/auth'] as $field => $dir) {
            if ($request->hasFile($field)) {
                if ($company->{$field}) {
                    Storage::disk('public')->delete($company->{$field});
                }
                $validated[$field] = $request->file($field)->store($dir, 'public');
            } else {
                unset($validated[$field]);
            }
        }

        $company->update($validated);
        Cache::forget('global_site_settings');

        return redirect()->route('admin.settings.index')
            ->with('success', 'Pengaturan identitas, branding & tema global berhasil diperbarui.');
    }
}
