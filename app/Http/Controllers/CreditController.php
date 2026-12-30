<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class CreditController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('credits.index', [
            'user' => $request->user(),
            'transactions' => $request->user()->creditTransactions()->with('generation.document')->paginate(30),
        ]);
    }
}
