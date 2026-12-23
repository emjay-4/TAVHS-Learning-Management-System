<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Head Teachers only. */
class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $mine = $request->user()->subjectHead->subject_id;

        return ['subjects' => Subject::with(['subjectGradeLevels.gradeLevel', 'head'])
            ->orderBy('subject_name')->get()
            ->map(fn ($s) => [
                'subject_id' => $s->subject_id,
                'subject_name' => $s->subject_name,
                'description' => $s->description,
                'status' => $s->status,
                'grade_levels' => $s->subjectGradeLevels->sortBy('gradeLevel.level_order')
                    ->map(fn ($g) => $g->gradeLevel->name)->values(),
                'head' => $s->head?->fullName(),
                'is_mine' => $s->subject_id === $mine,
            ])];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject_name' => ['required', 'string', 'max:100', 'unique:subjects,subject_name'],
            'description' => ['nullable', 'string', 'max:2000'],
            'grade_level_ids' => ['required', 'array', 'min:1'],
            'grade_level_ids.*' => ['integer', 'distinct', 'exists:grade_levels,grade_level_id'],
        ], ['grade_level_ids.required' => 'Pick at least one grade level.']);

        $subject = DB::transaction(function () use ($data, $request) {
            $subject = Subject::create([
                'subject_name' => $data['subject_name'],
                'description' => $data['description'] ?? null,
                'created_by_subject_head_id' => $request->user()->subjectHead->subject_head_id,
                'status' => 'ACTIVE',
            ]);
            foreach ($data['grade_level_ids'] as $id) {
                $subject->subjectGradeLevels()->create(['grade_level_id' => $id]);
            }

            return $subject;
        });

        return response()->json(['subject_id' => $subject->subject_id], 201);
    }

    public function update(Request $request, int $subject)
    {
        abort_unless($subject === $request->user()->subjectHead->subject_id, 403, 'You can only edit your own subject.');

        $data = $request->validate([
            'subject_name' => ['required', 'string', 'max:100', Rule::unique('subjects')->ignore($subject, 'subject_id')],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        Subject::findOrFail($subject)->update($data);

        return response()->noContent();
    }
}
