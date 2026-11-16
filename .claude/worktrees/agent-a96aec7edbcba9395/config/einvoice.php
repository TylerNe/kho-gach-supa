<?php

/*
|--------------------------------------------------------------------------
| Hóa đơn điện tử
|--------------------------------------------------------------------------
| provider = 'none' nghĩa là CHƯA tích hợp. Ứng dụng sẽ không phát hành
| hóa đơn thật. Chỉ thêm adapter và đổi provider sau khi chủ cửa hàng chọn
| nhà cung cấp, hoàn tất hồ sơ doanh nghiệp và kiểm thử sandbox.
|
| Credentials chỉ được đặt trong .env / secret manager, không commit.
*/

return [
    'provider' => env('EINVOICE_PROVIDER', 'none'),

    'sandbox' => (bool) env('EINVOICE_SANDBOX', true),

    'max_attempts' => 5,

    'providers' => [
        'none' => [
            'class' => App\Services\EInvoice\NullEInvoiceProvider::class,
        ],
        // Ví dụ khi tích hợp thật (KHÔNG bật khi chưa có adapter + hợp đồng):
        // 'viettel' => [
        //     'class' => App\Services\EInvoice\Providers\ViettelProvider::class,
        //     'base_url' => env('EINVOICE_BASE_URL'),
        //     'username' => env('EINVOICE_USERNAME'),
        //     'password' => env('EINVOICE_PASSWORD'),
        //     'tax_code' => env('EINVOICE_TAX_CODE'),
        //     'template_code' => env('EINVOICE_TEMPLATE_CODE'),
        //     'series' => env('EINVOICE_SERIES'),
        // ],
    ],
];
