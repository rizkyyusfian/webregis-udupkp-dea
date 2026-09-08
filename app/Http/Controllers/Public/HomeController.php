<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\RegistrationPeriod;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $period = Schema::hasTable('registration_periods')
            ? RegistrationPeriod::query()->active()->first()
            : null;

        return view('public.home', compact('period'));
    }
}
