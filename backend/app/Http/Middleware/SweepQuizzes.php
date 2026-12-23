<?php

namespace App\Http\Middleware;

use App\Support\QuizClock;
use Closure;
use Illuminate\Http\Request;

/** Closes quizzes and submits timed-out attempts before anything reads them, so no cron job is needed. */
class SweepQuizzes
{
    public function handle(Request $request, Closure $next)
    {
        QuizClock::sweep();

        return $next($request);
    }
}
