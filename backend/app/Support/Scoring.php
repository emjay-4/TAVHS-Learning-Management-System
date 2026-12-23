<?php

namespace App\Support;

use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use Illuminate\Support\Facades\DB;

class Scoring
{
    /** Marks the attempt submitted and checks everything the system can check. Safe to call twice. */
    public static function submit(QuizAttempt $attempt, bool $automatic): void
    {
        DB::transaction(function () use ($attempt, $automatic) {
            $locked = QuizAttempt::lockForUpdate()->findOrFail($attempt->attempt_id);
            if ($locked->submitted_at) {
                return;
            }

            $answers = $locked->answers()->get()->keyBy('question_id');
            foreach (QuizQuestion::with('choices')->where('quiz_id', $locked->quiz_id)->get() as $question) {
                $answer = $answers->get($question->question_id)
                    ?? new QuizAnswer(['attempt_id' => $locked->attempt_id, 'question_id' => $question->question_id]);
                $answer->points = self::points($question, $answer);
                $answer->save();
            }

            $locked->update([
                'submitted_at' => $automatic ? $locked->deadline_at : now(),
                'auto_submitted' => $automatic,
            ]);
            self::total($locked);
        });
    }

    /** The score stays empty while any answer has no points, so an unchecked essay never counts as 0. */
    public static function total(QuizAttempt $attempt): void
    {
        $pending = $attempt->answers()->whereNull('points')->exists();
        $attempt->update(['score' => $pending ? null : $attempt->answers()->sum('points')]);
    }

    /** Null means "the teacher has to check this". */
    private static function points(QuizQuestion $question, QuizAnswer $answer): ?float
    {
        $text = self::normalize($answer->answer_text);

        return match ($question->type) {
            // A blank essay has nothing to check.
            'ESSAY' => $text === '' ? 0 : null,
            'IDENTIFICATION' => $text !== '' && in_array($text, array_map(self::normalize(...), explode("\n", $question->answer_text)), true)
                ? $question->points : 0,
            default => $question->choices->firstWhere('choice_id', $answer->choice_id)?->is_correct ? $question->points : 0,
        };
    }

    /** Capitals and extra spaces do not make an identification answer wrong. */
    private static function normalize(?string $text): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $text)));
    }
}
