<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $locale = $request->validate(['locale' => ['required', Rule::in(['id', 'en'])]])['locale'];
        $request->session()->put('tourism_locale', $locale);

        $referer = $request->headers->get('referer');
        $refererParts = is_string($referer) ? parse_url($referer) : false;
        $rootParts = parse_url($request->root());
        $sameOrigin = is_array($refererParts)
            && is_array($rootParts)
            && ($refererParts['scheme'] ?? null) === ($rootParts['scheme'] ?? null)
            && ($refererParts['host'] ?? null) === ($rootParts['host'] ?? null)
            && ($refererParts['port'] ?? null) === ($rootParts['port'] ?? null);

        return redirect()->to($sameOrigin ? $referer : route('home'));
    }
}
