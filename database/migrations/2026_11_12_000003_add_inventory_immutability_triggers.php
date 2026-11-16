<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Migration này yêu cầu PostgreSQL/Supabase.');
        }

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION public.guard_inventory_history() RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                IF TG_OP = 'TRUNCATE' THEN
                    RAISE EXCEPTION 'Không được xóa toàn bộ dữ liệu lịch sử kho bằng TRUNCATE.';
                END IF;

                IF TG_TABLE_NAME = 'stock_movements' THEN
                    RAISE EXCEPTION 'Không được sửa hoặc xóa biến động kho.';
                END IF;

                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'Không được xóa thao tác kho.';
                END IF;

                IF OLD.status = 'completed' THEN
                    RAISE EXCEPTION 'Không được sửa thao tác kho đã hoàn tất.';
                END IF;

                RETURN NEW;
            END;
            $$
            SQL);

        DB::statement('CREATE TRIGGER stock_movements_immutable BEFORE UPDATE OR DELETE ON public.stock_movements FOR EACH ROW EXECUTE FUNCTION public.guard_inventory_history()');
        DB::statement('CREATE TRIGGER stock_movements_no_truncate BEFORE TRUNCATE ON public.stock_movements FOR EACH STATEMENT EXECUTE FUNCTION public.guard_inventory_history()');
        DB::statement('CREATE TRIGGER inventory_operations_immutable BEFORE UPDATE OR DELETE ON public.inventory_operations FOR EACH ROW EXECUTE FUNCTION public.guard_inventory_history()');
        DB::statement('CREATE TRIGGER inventory_operations_no_truncate BEFORE TRUNCATE ON public.inventory_operations FOR EACH STATEMENT EXECUTE FUNCTION public.guard_inventory_history()');
    }

    public function down(): void
    {
        throw new RuntimeException('Không hỗ trợ rollback phá hủy dữ liệu. Tạo migration khắc phục riêng.');
    }
};
