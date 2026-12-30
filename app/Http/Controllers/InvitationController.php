<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRsvpRequest;
use App\Services\RsvpSubmission;
use App\Support\Palette;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function show(Settings $settings, Palette $palette): View
    {
        if (! $settings->isConfigured()) {
            return view('preparing');
        }

        return view('invitation', ['settings' => $settings, 'palette' => $palette, 'open' => $settings->rsvpOpen()]);
    }

    public function store(StoreRsvpRequest $request, Settings $settings, RsvpSubmission $submission): JsonResponse
    {
        $attending = $request->boolean('attending');

        // Skriveno polje ispunjavaju samo botovi: odgovori uredno, ali ništa ne spremaj.
        if (blank($request->input('web_adresa'))) {
            $submission->store($request->validated());
        }

        return response()->json(['message' => $settings->get($attending ? 'success_text' : 'decline_text')], 201);
    }

    /** Svježi CSRF token za obrazac koji je dugo ostao otvoren. */
    public function token(): JsonResponse
    {
        return response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store');
    }
}
