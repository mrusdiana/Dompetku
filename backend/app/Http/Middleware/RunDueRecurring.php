<?php

namespace App\Http\Middleware;

use App\Services\RecurringRunner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Cadangan untuk scheduler: hosting gratis sering tidak menyediakan cron (PRD OQ-11),
// jadi jadwal milik pengguna yang sedang membuka aplikasi diproses lebih dulu. Biayanya satu query ber-index per request.
class RunDueRecurring
{
    public function __construct(private RecurringRunner $runner) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            $this->runner->run($user->id);
        }

        return $next($request);
    }
}
