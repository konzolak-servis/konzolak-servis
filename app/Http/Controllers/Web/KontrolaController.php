<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\QrPlatba;
use App\Support\StavZakazky;
use App\Support\Web;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class KontrolaController extends Controller
{
    public function form(): View
    {
        return view('web.kontrola', ['firma' => Web::firma()]);
    }

    public function najdi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cislo' => ['required', 'string', 'max:30'],
            'overeni' => ['required', 'string', 'min:3', 'max:120'],
            'web' => ['nullable', 'size:0'], // honeypot
        ], [], ['cislo' => 'číslo zakázky', 'overeni' => 'příjmení, e-mail nebo telefon']);

        $klic = 'kontrola:'.$request->ip();
        if (RateLimiter::tooManyAttempts($klic, 8)) {
            return back()->withInput()->with('chyba', 'Příliš mnoho pokusů. Zkuste to za chvíli znovu.');
        }
        RateLimiter::hit($klic, 60);

        if (StavZakazky::prilisPokusu($data['cislo'])) {
            return back()->withInput()->with('chyba', 'Příliš mnoho pokusů. Zkuste to později nebo zavolejte.');
        }

        $zakazka = StavZakazky::najdi($data['cislo'], $data['overeni']);

        if (! $zakazka) {
            return back()->withInput()->with('chyba',
                'Zakázku se nepodařilo najít. Zkontrolujte číslo zakázky a druhý údaj (celé příjmení, e-mail nebo telefon) podle dokladu o převzetí.');
        }

        return redirect()->route('verejne.stav', [
            'zakazka' => $zakazka->id,
            'token' => QrPlatba::token('stav', $zakazka->id),
        ]);
    }
}
