<?php

namespace App\Http\Controllers;

use App\Http\Resources\Present;
use App\Models\Quiz;
use App\Support\QuizAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    private const RESULT = [
        'APPROVED' => Quiz::APPROVED,
        'REJECTED' => Quiz::REJECTED,
        'REVISION_REQUESTED' => Quiz::REVISION_REQUESTED,
    ];

    /** Head Teacher, own subject only. */
    public function review(Request $request, int $quiz)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys(self::RESULT))],
            'message' => ['required_unless:action,APPROVED', 'nullable', 'string', 'max:2000'],
            'revision' => ['required', 'integer'],
        ], ['message.required_unless' => 'Write a comment so the teacher knows what to change.']);

        $user = $request->user();

        DB::transaction(function () use ($user, $quiz, $data) {
            $model = QuizAccess::query($user)->lockForUpdate()->findOrFail($quiz);
            if ($model->status !== Quiz::FOR_REVIEW) {
                throw ValidationException::withMessages(['quiz' => 'This quiz is not waiting for review.']);
            }
            if ($model->revision !== (int) $data['revision']) {
                throw ValidationException::withMessages(['quiz' => 'The teacher changed this quiz. Reload and check it again.']);
            }

            $model->update(['status' => self::RESULT[$data['action']]]);
            $model->comments()->create([
                'user_id' => $user->user_id,
                'action' => $data['action'],
                'message' => $data['message'] ?? null,
            ]);
        });

        return ['status' => self::RESULT[$data['action']]];
    }

    /** The Principal's comments are advice only and never change the status. */
    public function comment(Request $request, int $quiz)
    {
        $model = QuizAccess::findOrFail($request->user(), $quiz);
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        $comment = $model->comments()->create([
            'user_id' => $request->user()->user_id,
            'action' => 'COMMENT',
            'message' => $data['message'],
        ]);

        return response()->json(['comment' => Present::quizComment($comment->load('author'))], 201);
    }
}
