<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GenerationStatus;
use App\Enums\PublicationVisibility;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Models\Document;
use App\Models\DocumentPublication;
use App\Models\DocumentReview;
use App\Models\User;
use App\Services\System\HealthService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(HealthService $health): View
    {
        Gate::authorize('administer');

        return view('admin.dashboard', [
            'users' => User::whereNull('disabled_at')->count(),
            'documents' => Document::count(),
            'published' => DocumentPublication::whereHas('document')->where('visibility', '!=', PublicationVisibility::Private)->count(),
            'pending' => DocumentReview::where('status', ReviewStatus::Pending)->count(),
            'ai' => AiGeneration::where('created_at', '>=', now()->startOfMonth())->toBase()
                ->selectRaw('count(*) as operations, coalesce(sum(status = ?), 0) as failed, coalesce(sum(api_cost), 0) as cost, coalesce(sum(input_tokens + output_tokens), 0) as tokens', [GenerationStatus::Failed->value])->first(),
            'checks' => $health->checks(),
        ]);
    }
}
