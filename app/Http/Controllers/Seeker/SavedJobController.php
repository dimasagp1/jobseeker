<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SavedJobController extends Controller
{
    public function index(): Response
    {
        $savedJobs = Auth::user()
            ->savedJobs()
            ->with(['company', 'location', 'category'])
            ->latest()
            ->paginate(12)
            ->through(fn ($job) => [
                'id' => $job->id,
                'title' => $job->title,
                'company_name' => $job->company?->company_name ?? config('app.name', 'HerbaTech'),
                'location_name' => $job->location?->name ?? '-',
                'category_name' => $job->category?->name ?? 'Umum',
                'salary_formatted' => $job->salary_formatted ?? 'Kompetitif',
                'deadline_formatted' => $job->deadline ? $job->deadline->translatedFormat('d M Y') : '-',
                'is_active' => $job->isActive(),
            ]);

        return Inertia::render('Seeker/SavedJobs/Index', [
            'savedJobs' => $savedJobs,
        ]);
    }
}
