<?php

namespace App\Support;

use App\Models\Quiz;
use App\Models\QuizAttempt;

/** What the system does on its own when time runs out. */
class QuizClock
{
    /** Extra seconds for the browser's last save to arrive after the time limit. */
    public const GRACE_SECONDS = 15;

    public static function sweep(): void
    {
        QuizAttempt::whereNull('submitted_at')
            ->where('deadline_at', '<', now()->subSeconds(self::GRACE_SECONDS))
            ->get()
            ->each(fn (QuizAttempt $a) => Scoring::submit($a, true));

        Quiz::where('status', Quiz::PUBLISHED)->where('closes_at', '<=', now())
            ->update(['status' => Quiz::CLOSED]);
    }

    public static function acceptsAnswers(QuizAttempt $attempt): bool
    {
        return ! $attempt->submitted_at && now()->lte($attempt->deadline_at->addSeconds(self::GRACE_SECONDS));
    }
}
