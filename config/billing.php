<?php

return [

    /*
    |--------------------------------------------------------------------------
    | How a paid plan gets paid for
    |--------------------------------------------------------------------------
    |
    | manual    The provider asks for a plan and pays by bank transfer; staff confirm the
    |           payment and the plan starts then. The only safe mode while there is no card
    |           processor, and the default.
    | simulated Any payment succeeds on the spot, with no money involved. For local work and
    |           tests only: it is ignored in production, where "manual" is used instead.
    |
    */

    'mode' => env('BILLING_MODE', 'manual'),

];
