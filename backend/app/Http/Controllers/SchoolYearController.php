<?php

namespace App\Http\Controllers;

use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

/** Principal only. Exactly one school year is current. */
class SchoolYearController extends Controller
{
    public function index()
    {
        return [
            'school_years' => SchoolYear::orderByDesc('name')->get(['school_year_id', 'name', 'is_active']),
            'next_name' => $this->nextName(),
        ];
    }

    /** Creates the year after the latest one and makes it current. */
    public function store()
    {
        DB::transaction(function () {
            $year = SchoolYear::create(['name' => $this->nextName(), 'is_active' => false]);
            $this->makeCurrent($year);
        });

        return response()->json(['ok' => true], 201);
    }

    /** Switches back to an existing year, for example after starting one by mistake. */
    public function activate(int $year)
    {
        DB::transaction(fn () => $this->makeCurrent(SchoolYear::findOrFail($year)));

        return response()->noContent();
    }

    private function makeCurrent(SchoolYear $year): void
    {
        SchoolYear::where('is_active', true)->update(['is_active' => false]);
        $year->update(['is_active' => true]);
    }

    private function nextName(): string
    {
        $start = (int) substr((string) SchoolYear::max('name'), 0, 4) ?: (int) date('Y') - 1;

        return ($start + 1).'-'.($start + 2);
    }
}
