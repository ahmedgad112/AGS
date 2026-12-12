<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class PreferenceController extends Controller
{
    /** Remember the visitor's language and theme, on the account when signed in. */
    public function __invoke(Request $request): RedirectResponse
    {
        $preferences = $request->validate([
            'locale' => ['sometimes', 'string', Rule::in(SetLocale::SUPPORTED)],
            'theme' => ['sometimes', 'string', Rule::in(['light', 'dark', 'system'])],
        ]);

        $request->user()?->forceFill($preferences)->save();

        if (isset($preferences['locale'])) {
            Cookie::queue('locale', $preferences['locale'], 60 * 24 * 365);
        }

        return back();
    }
}
