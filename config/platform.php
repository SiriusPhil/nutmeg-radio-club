<?php

return [

    'name' => env('PLATFORM_NAME', 'Nutmeg Radio Club'),
    'short_name' => env('PLATFORM_SHORT_NAME', 'Nutmeg'),
    'tagline' => env('PLATFORM_TAGLINE', 'Local Clubs • Shared Expertise • Statewide Resources'),
    'state' => 'Connecticut',

    // Platform admins and club admins must use two-factor sign-in.
    // Add net_control / viewer to require it for them too.
    'require_two_factor_for' => array_filter(explode(',', env('REQUIRE_2FA_ROLES', 'admin'))),

    /*
    | Callsign lookup. Providers are tried in order; the first one that finds
    | the call wins. Results are cached in the `callsigns` table.
    */
    'lookup' => [
        'providers' => array_filter(explode(',', env('CALLSIGN_LOOKUP_PROVIDERS', 'qrz,callook'))),
        'cache_days' => (int) env('CALLSIGN_CACHE_DAYS', 90),
        'timeout' => (int) env('CALLSIGN_LOOKUP_TIMEOUT', 5),
    ],

    /*
    | Club tools shown in the sidebar for the current club. Add a tool by
    | adding an entry here plus routes/modules/<key>.php (its routes live
    | under /clubs/{club}/...).
    */
    'club_modules' => [
        'nets' => [
            'label' => 'Net Attendance',
            'route' => 'nets.index',
            'active' => 'nets.*',
            'icon' => 'radio',
        ],
        'members' => [
            'label' => 'Members',
            'route' => 'members.index',
            'active' => 'members.*',
            'icon' => 'user',
        ],
    ],
];
