<?php

namespace App\Http\Controllers;

use App\Models\InAppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function read(Request $request, InAppNotification $notification): RedirectResponse
    {
        abort_unless($notification->pengguna_id === $request->user()->id, 403);
        $notification->update(['dibaca_pada' => $notification->dibaca_pada ?? now()]);

        return back();
    }
}
