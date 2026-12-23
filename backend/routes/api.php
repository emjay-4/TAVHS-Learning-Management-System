<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassRecordController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EssayController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\HeadTeacherController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SchoolYearController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TakeQuizController;
use App\Http\Controllers\TeacherSubjectController;
use Illuminate\Support\Facades\Route;

Route::get('registration-options', [LookupController::class, 'registration']);
Route::middleware('throttle:10,1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

// Every rule is checked here and in the controllers, not only in the menus.
Route::middleware(['auth:web', 'active', 'role:STUDENT,TEACHER,HEAD_TEACHER,PRINCIPAL', 'sweep'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
    Route::put('profile', [AuthController::class, 'updateProfile']);
    Route::put('password', [AuthController::class, 'updatePassword'])->middleware('throttle:10,1');

    Route::get('lookups', [LookupController::class, 'all']);
    Route::get('dashboard', [DashboardController::class, 'show']);
    Route::get('lessons', [LessonController::class, 'index']);
    Route::get('lessons/{lesson}', [LessonController::class, 'show'])->whereNumber('lesson');
    Route::get('lessons/{lesson}/file', [LessonController::class, 'file'])->whereNumber('lesson');

    Route::middleware('role:TEACHER')->group(function () {
        Route::post('lessons', [LessonController::class, 'store']);
        Route::post('lessons/{lesson}', [LessonController::class, 'update'])->whereNumber('lesson');
        Route::delete('lessons/{lesson}', [LessonController::class, 'destroy'])->whereNumber('lesson');
        Route::get('teacher-subjects', [TeacherSubjectController::class, 'index']);
        Route::post('teacher-subjects', [TeacherSubjectController::class, 'store']);
        Route::delete('teacher-subjects/{load}', [TeacherSubjectController::class, 'destroy'])->whereNumber('load');
        Route::get('comments', [CommentController::class, 'index']);
        Route::patch('comments/{comment}/resolve', [CommentController::class, 'resolve'])->whereNumber('comment');
    });

    Route::post('lessons/{lesson}/comments', [CommentController::class, 'store'])
        ->whereNumber('lesson')->middleware('role:HEAD_TEACHER,PRINCIPAL');

    Route::middleware('role:PRINCIPAL')->group(function () {
        Route::get('head-teachers', [HeadTeacherController::class, 'index']);
        Route::post('head-teachers', [HeadTeacherController::class, 'store']);
        Route::put('head-teachers/{head}', [HeadTeacherController::class, 'update'])->whereNumber('head');
        Route::get('school-years', [SchoolYearController::class, 'index']);
        Route::post('school-years', [SchoolYearController::class, 'store']);
        Route::patch('school-years/{year}/activate', [SchoolYearController::class, 'activate'])->whereNumber('year');
    });

    Route::middleware('role:HEAD_TEACHER')->group(function () {
        Route::get('subjects', [SubjectController::class, 'index']);
        Route::post('subjects', [SubjectController::class, 'store']);
        Route::put('subjects/{subject}', [SubjectController::class, 'update'])->whereNumber('subject');
    });

    // Quizzes
    Route::middleware('role:TEACHER,HEAD_TEACHER,PRINCIPAL')->group(function () {
        Route::get('quizzes', [QuizController::class, 'index']);
        Route::get('quizzes/{quiz}', [QuizController::class, 'show'])->whereNumber('quiz');
    });

    Route::middleware('role:TEACHER')->group(function () {
        Route::get('loads', [QuizController::class, 'loads']);
        Route::post('quizzes', [QuizController::class, 'store']);
        Route::put('quizzes/{quiz}', [QuizController::class, 'update'])->whereNumber('quiz');
        Route::delete('quizzes/{quiz}', [QuizController::class, 'destroy'])->whereNumber('quiz');
        Route::post('quizzes/{quiz}/submit', [QuizController::class, 'submit'])->whereNumber('quiz');
        Route::post('quizzes/{quiz}/publish', [QuizController::class, 'publish'])->whereNumber('quiz');
        Route::get('essays', [EssayController::class, 'index']);
        Route::put('essays/{answer}', [EssayController::class, 'grade'])->whereNumber('answer');
        Route::post('results/{quiz}/release', [ResultController::class, 'release'])->whereNumber('quiz');
    });

    Route::middleware('role:TEACHER,STUDENT')->group(function () {
        Route::get('results', [ResultController::class, 'index']);
        Route::get('results/{quiz}', [ResultController::class, 'show'])->whereNumber('quiz');
    });

    Route::post('quizzes/{quiz}/review', [ReviewController::class, 'review'])
        ->whereNumber('quiz')->middleware('role:HEAD_TEACHER');
    Route::post('quizzes/{quiz}/comments', [ReviewController::class, 'comment'])
        ->whereNumber('quiz')->middleware('role:PRINCIPAL');

    Route::middleware('role:STUDENT')->group(function () {
        Route::get('my-quizzes', [TakeQuizController::class, 'index']);
        Route::get('my-quizzes/{quiz}', [TakeQuizController::class, 'show'])->whereNumber('quiz');
        Route::post('my-quizzes/{quiz}/start', [TakeQuizController::class, 'start'])->whereNumber('quiz');
        Route::get('attempts/{attempt}', [TakeQuizController::class, 'attempt'])->whereNumber('attempt');
        Route::put('attempts/{attempt}/answers', [TakeQuizController::class, 'save'])->whereNumber('attempt');
        Route::post('attempts/{attempt}/submit', [TakeQuizController::class, 'submit'])->whereNumber('attempt');
    });

    // Grades. Head Teachers have no access.
    Route::middleware('role:TEACHER')->group(function () {
        Route::get('class-records', [ClassRecordController::class, 'index']);
        Route::post('class-records', [ClassRecordController::class, 'open']);
        Route::get('class-records/{record}', [ClassRecordController::class, 'show'])->whereNumber('record');
        Route::post('class-records/{record}/items', [ClassRecordController::class, 'addItem'])->whereNumber('record');
        Route::put('class-records/{record}/items/{item}', [ClassRecordController::class, 'updateItem'])->whereNumber(['record', 'item']);
        Route::delete('class-records/{record}/items/{item}', [ClassRecordController::class, 'deleteItem'])->whereNumber(['record', 'item']);
        Route::put('class-records/{record}/scores', [ClassRecordController::class, 'saveScore'])->whereNumber('record');
        Route::post('class-records/{record}/publish', [ClassRecordController::class, 'publish'])->whereNumber('record');
        Route::get('weights', [ClassRecordController::class, 'weights']);
        Route::put('weights', [ClassRecordController::class, 'saveWeights']);
    });

    Route::get('my-grades', [GradeController::class, 'mine'])->middleware('role:STUDENT');
    Route::get('reports', [GradeController::class, 'report'])->middleware('role:PRINCIPAL');
});
