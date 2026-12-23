<?php

namespace App\Http\Controllers;

use App\Http\Resources\Present;
use App\Models\Section;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Only students and teachers register; staff accounts come from the seeder. */
    public function register(Request $request)
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'section_name' => Section::cleanName($request->input('section_name')),
        ]);

        $data = $request->validate([
            'role' => ['required', Rule::in([User::STUDENT, User::TEACHER])],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'lrn' => ['required_if:role,STUDENT', 'nullable', 'digits:12', 'unique:student_profiles,lrn'],
            'grade_level_id' => ['required_if:role,STUDENT', 'nullable', 'exists:grade_levels,grade_level_id'],
            'section_name' => ['required_if:role,STUDENT', 'nullable', ...Section::nameRules()],
        ], [
            'lrn.unique' => 'This LRN is already registered.',
            'email.unique' => 'This email is already registered.',
            'lrn.digits' => 'The LRN must be 12 digits.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
                'is_active' => true,
            ]);

            $names = [
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
            ];

            if ($user->role === User::STUDENT) {
                $user->student()->create($names + [
                    'lrn' => $data['lrn'],
                    'section_id' => Section::findOrCreateByName((int) $data['grade_level_id'], $data['section_name'])->section_id,
                ]);
            } else {
                $user->teacher()->create($names);
            }

            return $user;
        });

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return response()->json(['user' => Present::user($user)], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($data['login']);
        $user = str_contains($login, '@')
            ? User::where('email', mb_strtolower($login))->first()
            : StudentProfile::where('lrn', $login)->first()?->user;

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'Wrong email/LRN or password.']);
        }
        if (! $user->is_active) {
            throw ValidationException::withMessages(['login' => 'This account has been switched off.']);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return ['user' => Present::user($user)];
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function me(Request $request)
    {
        return ['user' => Present::user($request->user())];
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->merge(['section_name' => Section::cleanName($request->input('section_name'))]);
        $isStudent = $user->role === User::STUDENT;
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            // Students move up a grade by entering their new grade and section here.
            'grade_level_id' => [Rule::requiredIf($isStudent), 'nullable', 'exists:grade_levels,grade_level_id'],
            'section_name' => [Rule::requiredIf($isStudent), 'nullable', ...Section::nameRules()],
        ]);

        DB::transaction(function () use ($user, $data, $isStudent) {
            $names = [
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
            ];
            if ($isStudent) {
                $names['section_id'] = Section::findOrCreateByName((int) $data['grade_level_id'], $data['section_name'])->section_id;
            }
            $user->profile()->update($names);
        });

        return ['user' => Present::user($user->fresh())];
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', $request->user()->getAuthPassword());

        return response()->noContent();
    }
}
