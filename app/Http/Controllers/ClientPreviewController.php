<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A Super Admin sees the portal exactly as a client would, whether or not the client has an
 * account. They stay signed in as themselves, and the portal only reads.
 */
class ClientPreviewController extends Controller
{
    public const string KEY = 'previewing_client_id';

    public function start(Request $request, Client $client): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        AuditLog::activity('client_preview_started', ['client' => $client->name]);
        $request->session()->put(self::KEY, $client->id);

        return to_route('dashboard');
    }

    public function stop(Request $request): RedirectResponse
    {
        $request->session()->forget(self::KEY);

        return to_route('admin.clients.index');
    }
}
