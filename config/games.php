<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Game Availability
    |--------------------------------------------------------------------------
    | true  = Game tersedia
    | false = Game segera hadir
    */

    'availability' => [

        'roblox' => env('HRZ_RBX_ENABLED', true),

        'mobile-legends' => false,

        'free-fire' => false,

        'pubg-mobile' => false,

        'genshin-impact' => false,

        'honor-of-kings' => false,

        'valorant' => false,

        'call-of-duty-mobile' => false,

    ],

];
