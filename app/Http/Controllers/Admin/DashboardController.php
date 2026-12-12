<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClientStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** Business statistics arrive with the modules that own their data. */
    public function __invoke(Request $request): Response
    {
        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'users' => User::count(),
                'activeUsers' => User::where('is_active', true)->count(),
                'roles' => Role::count(),
            ],
            'clients' => $request->user()->can(Permission::ClientsView->value) ? [
                'total' => Client::count(),
                'active' => Client::where('status', ClientStatus::Active)->count(),
            ] : null,
        ]);
    }
}
