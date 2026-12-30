<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreditTransaction;
use App\Models\User;
use App\Services\Credits\CreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CreditController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('assignCredits');

        return view('admin.credits.index', [
            'users' => User::orderBy('name')->get(),
            'person' => $request->integer('persona'),
            'transactions' => CreditTransaction::with('user', 'creator', 'generation')
                ->when($request->integer('persona'), fn ($query, $id) => $query->where('user_id', $id))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function store(Request $request, CreditService $credits): RedirectResponse
    {
        Gate::authorize('assignCredits');

        $data = $request->validate([
            'user' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'note' => ['nullable', 'string', 'max:255'],
            'key' => ['required', 'uuid'],
        ], attributes: ['user' => 'persona', 'amount' => 'cantidad', 'note' => 'nota']);

        $user = User::findOrFail($data['user']);
        $amount = (int) $data['amount'];

        if ($user->availableCredits() + $amount < 0) {
            throw ValidationException::withMessages(['amount' => "$user->name solo tiene {$user->availableCredits()} créditos disponibles."]);
        }

        $credits->assign($user, $amount, $request->user(), $data['note'] ?? null, $data['key']);

        return redirect()->route('admin.credits.index')->with('status', $amount > 0
            ? "Se asignaron $amount créditos a $user->name."
            : 'Se quitaron '.-$amount." créditos a $user->name.");
    }
}
