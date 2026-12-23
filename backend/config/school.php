<?php

return [
    'staff_password' => env('SEED_STAFF_PASSWORD'),

    'passing_grade' => 75,

    /*
     * DepEd transmutation table (DepEd Order No. 8, s. 2015), as two evenly spaced bands:
     * [lowest initial grade, final grade at that point, width of one step].
     * Check this against the current DepEd order before real use.
     */
    'transmutation' => [
        [60, 75, 1.6],  // 60.00-61.59 = 75, ... 98.40-99.99 = 99, 100 = 100
        [0, 60, 4],     // 0-3.99 = 60, ... 56.00-59.99 = 74
    ],
];
