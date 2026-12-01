<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ThemeController extends Controller
{
    public const ALLOWED_PALETTES = ['emerald', 'indigo', 'ocean', 'violet', 'amber', 'rose'];
    public const ALLOWED_MODES = ['light', 'dark'];

    /**
     * Memperbarui Color Palette & Mode Default Portal secara Global.
     * Hanya bisa diakses oleh role 'admin' dan 'superadmin'.
     */
    public function updateGlobal(Request $request)
    {
        $validated = $request->validate([
            'theme_palette' => ['required', 'string', 'in:' . implode(',', self::ALLOWED_PALETTES)],
            'default_theme_mode' => ['required', 'string', 'in:' . implode(',', self::ALLOWED_MODES)],
        ]);

        $company = Company::first();
        if (!$company) {
            $company = Company::create([
                'company_name' => config('app.name', 'HerbaTech Job Portal'),
                'company_email' => 'hr@herbatech.co.id',
                'is_active' => true,
            ]);
        }

        $company->update([
            'theme_palette' => $validated['theme_palette'],
            'default_theme_mode' => $validated['default_theme_mode'],
        ]);

        Cache::forget('global_site_settings');

        if ($request->expectsJson() && !$request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'theme_palette' => $company->theme_palette,
                'default_theme_mode' => $company->default_theme_mode,
                'message' => 'Tema global portal berhasil diperbarui.',
            ]);
        }

        return back()->with('success', 'Palet warna & tema default global portal berhasil diperbarui.');
    }
}
