<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Allow Negative Inventory
    |--------------------------------------------------------------------------
    |
    | Cho phép tồn kho âm. Mặc định false - không cho phép bán vượt tồn.
    | Chỉ bật true khi thực sự cần (ví dụ: bán trước, nhập sau).
    |
    */
    'allow_negative' => env('INVENTORY_ALLOW_NEGATIVE', false),
];
