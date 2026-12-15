<?php

return [

    'club_name' => env('GBARC_CLUB_NAME', 'Greater Bridgeport Amateur Radio Club'),
    'club_short' => env('GBARC_CLUB_SHORT', 'GBARC'),

    // Roles that must turn on two-factor authentication before using the app.
    'require_two_factor_for' => array_filter(explode(',', env('GBARC_REQUIRE_2FA_ROLES', 'admin'))),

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
    | Modules ("apps") shown in the sidebar. Add a new club app by adding an
    | entry here plus a routes/modules/<key>.php file.
    */
    'modules' => [
        'nets' => [
            'label' => 'Net Attendance',
            'route' => 'nets.index',
            'active' => 'nets.*',
            'icon' => 'radio',
            'ability' => 'view-nets',
        ],
        'members' => [
            'label' => 'Members',
            'route' => 'members.index',
            'active' => 'members.*',
            'icon' => 'user',
            'ability' => 'view-members',
        ],
    ],
];
