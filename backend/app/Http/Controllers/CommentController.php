<?php

namespace App\Http\Controllers;

use App\Http\Resources\Present;
use App\Models\LessonComment;
use App\Support\LessonAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    /** Head Teacher (own subject) and Principal (any lesson). */
    public function store(Request $request, int $lesson)
    {
        $model = LessonAccess::findOrFail($request->user(), $lesson);
        abort_if($model->trashed(), 422, 'This lesson was deleted, so it can no longer be commented on.');

        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        $comment = $model->comments()->create([
            'user_id' => $request->user()->user_id,
            'message' => $data['message'],
            'status' => 'OPEN',
        ]);

        return response()->json(['comment' => Present::comment($comment->load('author'))], 201);
    }

    /** All comments on the signed-in teacher's lessons. */
    public function index(Request $request)
    {
        $f = $request->validate(['status' => ['nullable', Rule::in(['OPEN', 'RESOLVED'])]]);

        $comments = LessonComment::query()
            ->whereIn('lesson_id', LessonAccess::query($request->user())->select('lesson_id'))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->with(['author', 'lesson.subjectGradeLevel.subject', 'lesson.subjectGradeLevel.gradeLevel'])
            ->latest()->orderByDesc('comment_id')
            ->get();

        return ['comments' => $comments->map(fn ($c) => Present::comment($c) + [
            'lesson_title' => $c->lesson->title,
            'lesson_deleted' => $c->lesson->trashed(),
            'subject' => $c->lesson->subjectGradeLevel->subject->subject_name,
            'grade_level' => $c->lesson->subjectGradeLevel->gradeLevel->name,
        ])];
    }

    /** Only the teacher who owns the lesson. */
    public function resolve(Request $request, int $comment)
    {
        $model = LessonComment::whereIn('lesson_id', LessonAccess::query($request->user())->select('lesson_id'))
            ->findOrFail($comment);

        if ($model->status !== 'RESOLVED') {
            $model->update(['status' => 'RESOLVED', 'resolved_at' => now()]);
        }

        return ['comment' => Present::comment($model->load('author'))];
    }
}
