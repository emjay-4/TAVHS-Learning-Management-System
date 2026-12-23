<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\GradeDashboard;
use App\Support\LessonDashboard;
use App\Support\QuizDashboard;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function show(Request $request, LessonDashboard $lessons, QuizDashboard $quizzes, GradeDashboard $grades)
    {
        $user = $request->user();

        return [
            'lessons' => $lessons->for($user),
            'quizzes' => $quizzes->for($user),
            // Head Teachers have no access to grades.
            'grades' => $user->role === User::HEAD_TEACHER ? null : $grades->for($user),
        ];
    }
}
