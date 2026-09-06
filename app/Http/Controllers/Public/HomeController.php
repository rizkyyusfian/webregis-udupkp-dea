<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PublicContent;
use App\Models\RegistrationPeriod;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $content = Schema::hasTable('public_contents')
            ? PublicContent::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()->groupBy('key')
            : collect();

        $period = Schema::hasTable('registration_periods')
            ? RegistrationPeriod::query()->active()->first()
            : null;

        return view('public.home', compact('content', 'period'));
    }
}
