<?php

namespace App\Http\Controllers;

use App\Http\Resources\Present;
use App\Models\Lesson;
use App\Models\SchoolYear;
use App\Models\User;
use App\Support\LessonAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LessonController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'subject_id' => ['nullable', 'integer'],
            'grade_level_id' => ['nullable', 'integer'],
            'trimester_id' => ['nullable', 'integer'],
            'teacher_id' => ['nullable', 'integer'],
            'school_year_id' => ['nullable', 'integer'],
        ]);

        $query = LessonAccess::query($user)
            ->with(Present::LESSON_WITH)
            ->join('trimesters', 'trimesters.trimester_id', '=', 'lessons.trimester_id')
            ->orderBy('trimesters.trimester_order')
            ->orderByRaw('lessons.module_number is null')
            ->orderBy('lessons.module_number')
            ->orderBy('lessons.title')
            ->select('lessons.*');

        $staff = $user->role !== User::STUDENT;
        if ($staff) {
            $this->withCommentCounts($query);
        }

        if (! empty($f['q'])) {
            $like = '%'.addcslashes($f['q'], '%_\\').'%';
            $query->where(fn ($q) => $q->where('lessons.title', 'like', $like)
                ->orWhere('lessons.description', 'like', $like));
        }
        foreach (['subject_id', 'grade_level_id'] as $key) {
            if (! empty($f[$key])) {
                $query->whereHas('subjectGradeLevel', fn ($q) => $q->where($key, $f[$key]));
            }
        }
        if (! empty($f['school_year_id'])) {
            $query->where('lessons.school_year_id', $f['school_year_id']);
        }
        if (! empty($f['trimester_id'])) {
            $query->where('lessons.trimester_id', $f['trimester_id']);
        }
        if (! empty($f['teacher_id'])) {
            $query->where('lessons.teacher_id', $f['teacher_id']);
        }

        return ['lessons' => $query->get()->map(fn ($l) => Present::lesson($l, $staff))];
    }

    public function show(Request $request, int $lesson)
    {
        $user = $request->user();
        $model = LessonAccess::findOrFail($user, $lesson);
        $model->load(Present::LESSON_WITH);

        if ($user->role === User::STUDENT) {
            return ['lesson' => Present::lesson($model, false)];
        }

        $model->loadCount(['comments', 'comments as open_comments_count' => fn ($q) => $q->where('status', 'OPEN')]);

        return [
            'lesson' => Present::lesson($model, true),
            'comments' => $model->comments()->with('author')->latest()->orderByDesc('comment_id')->get()
                ->map(fn ($c) => Present::comment($c)),
        ];
    }

    /** Streams the PDF. ?download=1 saves it instead of showing it in the browser. */
    public function file(Request $request, int $lesson)
    {
        $model = LessonAccess::findOrFail($request->user(), $lesson);
        abort_unless(Storage::disk('local')->exists($model->file_path), 404, 'The file is missing.');

        $headers = ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff'];

        return $request->boolean('download')
            ? Storage::disk('local')->download($model->file_path, $model->file_name, $headers)
            : Storage::disk('local')->response($model->file_path, $model->file_name, $headers);
    }

    public function store(Request $request)
    {
        $teacher = $request->user()->teacher;
        $data = $this->validated($request, $teacher->activeSubjectGradeLevelIds(), true);

        $lesson = Lesson::create(
            ['teacher_id' => $teacher->teacher_id, 'school_year_id' => SchoolYear::currentId()]
                + $this->storeFile($request) + $data
        );

        return response()->json(['lesson_id' => $lesson->lesson_id], 201);
    }

    /** POST (not PUT) because the PDF may be replaced with a multipart upload. */
    public function update(Request $request, int $lesson)
    {
        $teacher = $request->user()->teacher;
        $model = $this->ownLesson($request, $lesson);

        // Keeping the current class is allowed even after it was dropped.
        $allowed = [...$teacher->activeSubjectGradeLevelIds(), $model->subject_grade_level_id];
        $data = $this->validated($request, $allowed, false);

        if ($request->hasFile('file')) {
            $old = $model->file_path;
            $model->update($this->storeFile($request) + $data);
            Storage::disk('local')->delete($old);
        } else {
            $model->update($data);
        }

        return ['lesson_id' => $model->lesson_id];
    }

    /** Soft delete: hidden from students, comments and file are kept. */
    public function destroy(Request $request, int $lesson)
    {
        $this->ownLesson($request, $lesson)->delete();

        return response()->noContent();
    }

    private function ownLesson(Request $request, int $id): Lesson
    {
        return Lesson::where('teacher_id', $request->user()->teacher->teacher_id)->findOrFail($id);
    }

    private function validated(Request $request, array $allowed, bool $creating): array
    {
        $data = $request->validate([
            'subject_grade_level_id' => ['required', 'integer', Rule::in($allowed)],
            'trimester_id' => ['required', 'integer', 'exists:trimesters,trimester_id'],
            'module_number' => ['nullable', 'integer', 'min:1', 'max:999'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'file' => [$creating ? 'required' : 'nullable', 'file', 'mimes:pdf', 'extensions:pdf', 'max:20480'],
        ], [
            'subject_grade_level_id.in' => 'Add this subject and grade level under My Subjects first.',
            'file.mimes' => 'The lesson file must be a PDF.',
            'file.extensions' => 'The lesson file must be a PDF.',
            'file.max' => 'The PDF must be 20 MB or smaller.',
        ]);
        unset($data['file']);
        $data['module_number'] ??= null;
        $data['description'] ??= null;

        return $data;
    }

    private function storeFile(Request $request): array
    {
        $file = $request->file('file');

        return [
            'file_name' => mb_substr($file->getClientOriginalName(), -255),
            'file_path' => $file->store('lessons', 'local'),
            'file_size' => $file->getSize(),
        ];
    }

    private function withCommentCounts($query): void
    {
        $query->withCount(['comments', 'comments as open_comments_count' => fn ($q) => $q->where('status', 'OPEN')]);
    }
}
