<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\Traffic\TrafficSessionRecorder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TrafficSessionPingController extends Controller
{
    public function __invoke(Request $request, TrafficSessionRecorder $recorder): Response
    {
        if (! config('shop.traffic.enabled', true)) {
            return response()->noContent();
        }

        $validated = $request->validate([
            'seconds' => ['required', 'integer', 'min:1', 'max:7200'],
        ]);

        $cookieName = (string) config('shop.traffic.session_cookie', 'bahar_tr_visit');
        $sessionId = $request->cookie($cookieName);

        if (is_string($sessionId) && $sessionId !== '') {
            $recorder->appendDurationToLastHit($sessionId, (int) $validated['seconds']);
        }

        return response()->noContent();
    }
}
