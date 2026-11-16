<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('supabase:check-db', function () {
    try {
        if (DB::getDriverName() !== 'pgsql') {
            $this->error('Kết nối hiện tại không phải PostgreSQL.');
            return 1;
        }
        DB::select('SELECT 1');
        $this->info('Kết nối PostgreSQL thành công.');
        return 0;
    } catch (Throwable) {
        $this->error('Không kết nối được PostgreSQL. Kiểm tra cấu hình, TLS và Internet.');
        return 1;
    }
})->purpose('Kiểm tra kết nối PostgreSQL mà không in thông tin nhạy cảm');
