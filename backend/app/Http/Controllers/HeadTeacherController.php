<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Models\SubjectHeadProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Principal only: accounts of Head Teachers and the one subject each handles. */
class HeadTeacherController extends Controller
{
    public function index()
    {
        $heads = SubjectHeadProfile::with('user', 'subject')->orderBy('last_name')->orderBy('first_name')->get();

        return [
            'head_teachers' => $heads->map(fn ($h) => [
                'subject_head_id' => $h->subject_head_id,
                'full_name' => $h->fullName(),
                'email' => $h->user->email,
                'subject_id' => $h->subject_id,
                'subject_name' => $h->subject?->subject_name,
                'is_active' => $h->user->is_active,
            ]),
            // Every subject, so the form can show who holds the taken ones.
            'subjects' => Subject::where('status', 'ACTIVE')->with('head')->orderBy('subject_name')->get()
                ->map(fn ($s) => [
                    'subject_id' => $s->subject_id,
                    'subject_name' => $s->subject_name,
                    'head' => $s->head?->fullName(),
                ]),
        ];
    }

    public function store(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', Password::min(8)],
            'subject_id' => $this->subjectRules(),
        ], $this->messages());

        $head = DB::transaction(function () use ($data) {
            $user = User::create([
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => User::HEAD_TEACHER,
                'is_active' => true,
            ]);

            return $user->subjectHead()->create([
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'subject_id' => $data['subject_id'] ?? null,
            ]);
        });

        return response()->json(['subject_head_id' => $head->subject_head_id], 201);
    }

    public function update(Request $request, int $head)
    {
        $profile = SubjectHeadProfile::with('user')->findOrFail($head);
        $data = $request->validate([
            'subject_id' => $this->subjectRules($profile),
            'is_active' => ['required', 'boolean'],
        ], $this->messages());

        DB::transaction(function () use ($profile, $data) {
            $profile->user->update(['is_active' => $data['is_active']]);
            // A switched-off account gives up its subject so a replacement can take it.
            $profile->update(['subject_id' => $data['is_active'] ? ($data['subject_id'] ?? null) : null]);
        });

        return response()->noContent();
    }

    private function subjectRules(?SubjectHeadProfile $current = null): array
    {
        return [
            'nullable', 'integer', 'exists:subjects,subject_id',
            Rule::unique('subject_head_profiles', 'subject_id')->ignore($current?->subject_head_id, 'subject_head_id'),
        ];
    }

    private function messages(): array
    {
        return [
            'email.unique' => 'This email is already registered.',
            'subject_id.unique' => 'That subject already has a Head Teacher.',
        ];
    }
}
