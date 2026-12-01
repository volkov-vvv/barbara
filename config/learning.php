<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default dictionary starter pack
    |--------------------------------------------------------------------------
    |
    | How many cards from the default system dictionary are enrolled when a
    | student account is created (or when existing students are backfilled).
    |
    */

    'default_dictionary_initial_cards' => (int) env('DEFAULT_DICTIONARY_INITIAL_CARDS', 10),

];
