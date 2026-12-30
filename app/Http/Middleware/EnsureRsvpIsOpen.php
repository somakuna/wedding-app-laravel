<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRsvpIsOpen
{
    public function __construct(private readonly Settings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->settings->rsvpOpen()) {
            return response()->json(['code' => 'closed', 'message' => $this->settings->get('closed_text')], 403);
        }

        return $next($request);
    }
}
