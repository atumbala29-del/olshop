<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$icon = static function ($name) {
    static $paths = [
        'dashboard'=>'M3 3h7v10H3zM14 3h7v6h-7zM3 17h7v4H3zM14 13h7v8h-7z',
        'cashier'=>'M3 3h18v13H3zM12 16v5M7 21h10M7 8v3m3-3v3m3-3v3m4-3v3',
        'transactions'=>'M5 3l3 2 4-2 4 2 3-2v18l-3-2-4 2-4-2-3 2zM9 9h6m-6 5h4',
        'shifts'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2',
        'products'=>'M3 7l9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5',
        'inventory'=>'M3 21V8l9-5 9 5v13H3zM7 21V11h10v10M7 14h10M7 17h10',
        'reports'=>'M4 3v18h17M9 16v-4m5 4V5m5 11V9',
        'profile'=>'M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21v-2a8 5 0 0 1 16 0v2',
        'settings'=>'M3 6h7m4 0h7M3 18h3m4 0h11M3 12h12m4 0h2M14 6a2 2 0 1 1-4 0 2 2 0 0 1 4 0M10 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0M19 12a2 2 0 1 1-4 0 2 2 0 0 1 4 0',
        'logout'=>'M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5',
        'calendar'=>'M3 5h18v16H3zM7 3v4m10-4v4M3 10h18M7 14h2m3 0h2m-7 3h2',
        'menu'=>'M3 5h18M3 12h18M3 19h18', 'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
        'arrow'=>'M4 12h16m-6-6 6 6-6 6', 'plus'=>'M5 12h14M12 5v14', 'close'=>'M6 6l12 12M6 18 18 6',
        'download'=>'M4 15v5h16v-5M12 3v12m-5-5 5 5 5-5', 'return'=>'M9 4 3 10l6 6M3 10h12a6 6 0 0 1 0 12',
        'wallet'=>'M20 8V5H5a2 2 0 0 0 0 4h16v11H5a2 2 0 0 1-2-2V7m18 6h-5v3h5',
        'cart'=>'M2 4h3l3 12h11l3-9H6m5 13a1 1 0 1 1-2 0 1 1 0 1 1 2 0m8 0a1 1 0 1 1-2 0 1 1 0 1 1 2 0',
        'barcode'=>'M3 4v16M7 4v16M10 4v16M15 4v16M17 4v16M21 4v16',
        'eye'=>'M2 12Q12-4 22 12 12 28 2 12M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0', 'lock'=>'M5 10h14v11H5zM8 10V7a4 4 0 1 1 8 0v3m-4 5v2',
        'pause'=>'M9 5v14m6-14v14','printer'=>'M6 9V3h12v6M6 17H3V9h18v8h-3M6 14h12v7H6z',
    ];
    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="'.$paths[$name].'"/></svg>';
};
