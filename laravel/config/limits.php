<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Test registration cap
    |--------------------------------------------------------------------------
    |
    | While the app is being tested, each kind of record (clinics, users and
    | patient queue entries) is capped at this many rows. Leave it empty or 0
    | to remove the cap.
    |
    */

    'registrations' => (int) env('TEST_REGISTRATION_LIMIT', 0),

];
