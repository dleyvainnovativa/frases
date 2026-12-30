<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('administer');
        $search = $request->string('buscar')->trim()->limit(100, '')->value();

        return view('admin.users', [
            'search' => $search,
            'roles' => UserRole::cases(),
            'users' => User::withCount('documents')
                ->withSum(['aiGenerations as ai_cost' => fn ($query) => $query->where('created_at', '>=', now()->startOfMonth())], 'api_cost')
                ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->orderBy('name')->paginate(30)->withQueryString(),
        ]);
    }

    /** Nobody changes their own account here, so an active administrator always remains. */
    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('administer');
        abort_if($user->is($request->user()), 403);
        $data = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
            'active' => ['required', 'boolean'],
        ], attributes: ['role' => 'función', 'active' => 'estado']);

        DB::transaction(function () use ($request, $user, $data) {
            // Two administrators could otherwise remove each other at the same moment.
            $administrators = User::where('role', UserRole::Administrator)->whereNull('disabled_at')->orderBy('id')->lockForUpdate()->pluck('id');
            abort_unless($administrators->contains($request->user()->id), 403);

            $user->refresh()->forceFill([
                'role' => $data['role'],
                'disabled_at' => $request->boolean('active') ? null : ($user->disabled_at ?? now()),
            ])->save();
        });

        return back()->with('status', "Los cambios de $user->name se guardaron.");
    }
}
