<?php

return [
    /*
    | Waivers are applied only when the linked registry resident carries the
    | matching sector flag. Each entry is one waivable basis: the registry flag
    | it reads and the percentage of the assessed fee it discounts. There is no
    | entry for solo parent or 4Ps: those flags exist in the registry, but this
    | barangay's ordinance grants them no treasury discount. A basis without a
    | percentage here is not offered and not accepted.
    |
    | Percentages are policy defaults: the statutory discounts for senior
    | citizens (RA 9994) and PWDs (RA 10754) are 20%; a barangay ordinance may
    | exempt indigent residents entirely. Adjust these to the barangay's
    | approved ordinance before production use.
    */
    'waivers' => [
        'senior' => ['flag' => 'is_senior_citizen', 'percent' => 20],
        'pwd' => ['flag' => 'is_pwd', 'percent' => 20],
        'indigent' => ['flag' => 'is_indigent', 'percent' => 100],
    ],

    'methods' => [
        'cash' => 'Cash',
        'gcash' => 'GCash',
        'check' => 'Check',
        'other' => 'Other',
    ],
];
