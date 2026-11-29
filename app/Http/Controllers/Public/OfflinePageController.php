<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class OfflinePageController extends Controller
{
    public function __invoke(string $page): Response
    {
        abort_unless(in_array($page, ['beranda', 'privasi'], true), 404);

        return response()->view($page === 'beranda' ? 'public.home' : 'public.privacy', [
            'offlinePublic' => true,
        ])->header('X-PWA-Public', '1');
    }
}
