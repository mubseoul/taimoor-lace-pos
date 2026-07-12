<?php

namespace App\Http\Controllers;

use App\Models\Cashier;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (session()->has('pos_user')) {
            return redirect()->route('pos');
        }

        return view('auth.login', [
            'cashiers' => Cashier::query()->orderBy('name')->get(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'cashier_id' => ['required', 'exists:cashiers,id'],
            'pin' => ['required', 'string', 'size:4'],
        ]);

        $cashier = Cashier::query()->findOrFail($request->integer('cashier_id'));

        if ($cashier->pin !== $request->string('pin')->toString()) {
            return back()->withErrors(['pin' => 'Invalid PIN for this cashier.'])->withInput();
        }

        session([
            'pos_user' => $cashier->name,
            'pos_cashier_id' => $cashier->id,
        ]);

        return redirect()->route('pos');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['pos_user', 'pos_cashier_id']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
