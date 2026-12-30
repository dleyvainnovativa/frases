<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Invitations\SendInvitation;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvitationRequest;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Invitation::class);

        return view('admin.invitations.index', [
            'invitations' => Invitation::with('inviter')->latest('id')->paginate(20),
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreInvitationRequest $request, SendInvitation $send): RedirectResponse
    {
        $send->handle($request->validated('email'), $request->enum('role', UserRole::class), $request->user());

        return back()->with('status', 'La invitación se envió a '.$request->validated('email').'.');
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('delete', $invitation);

        $invitation->delete();

        return back()->with('status', 'La invitación se canceló.');
    }
}
