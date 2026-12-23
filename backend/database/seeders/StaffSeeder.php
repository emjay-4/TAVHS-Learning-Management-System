<?php

namespace Database\Seeders;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Head Teacher and Principal accounts cannot be registered; they are created here. */
class StaffSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('school.staff_password');

        if (app()->isProduction() && ! $password) {
            $this->command->error('Set SEED_STAFF_PASSWORD before seeding staff in production.');

            return;
        }
        $principal = User::firstOrCreate(
            ['email' => 'principal@tavhs.test'],
            ['password' => $password ?: 'PRINCIPALtavhs123', 'role' => User::PRINCIPAL, 'is_active' => true],
        );
        $principal->principal()->firstOrCreate([], ['first_name' => 'School', 'last_name' => 'Principal']);

        // Development password: "HT" + the subject's initial + "tavhs123".
        // MAPEH takes a second letter because Mathematics already uses M.
        $heads = [
            'math' => ['Mathematics', 'M'],
            'science' => ['Science', 'S'],
            'english' => ['English', 'E'],
            'filipino' => ['Filipino', 'F'],
            'ap' => ['Araling Panlipunan', 'A'],
            'tle' => ['Technology and Livelihood Education', 'T'],
            'mapeh' => ['MAPEH', 'MA'],
            'values' => ['Values Education', 'V'],
        ];

        foreach ($heads as $key => [$subjectName, $initial]) {
            $subject = Subject::where('subject_name', $subjectName)->first();
            $user = User::firstOrCreate(
                ['email' => "head.$key@tavhs.test"],
                ['password' => $password ?: "HT{$initial}tavhs123", 'role' => User::HEAD_TEACHER, 'is_active' => true],
            );
            $user->subjectHead()->firstOrCreate([], [
                'first_name' => 'Head Teacher',
                'last_name' => $subjectName,
                'subject_id' => $subject?->subject_id,
            ]);
        }
    }
}
