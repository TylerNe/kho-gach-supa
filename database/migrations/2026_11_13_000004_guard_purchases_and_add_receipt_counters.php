<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Migration này yêu cầu PostgreSQL/Supabase hoặc SQLite để kiểm thử.');
        }

        Schema::create('purchase_receipt_counters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('store_id');
            $table->date('receipt_date');
            $table->integer('last_number');
            $table->timestampsTz();
            $table->foreign('store_id')->references('id')->on('stores');
            $table->unique(['store_id', 'receipt_date'], 'purchase_receipt_counters_store_date_unique');
        });

        DB::statement('ALTER TABLE public.purchase_receipt_counters ADD CONSTRAINT purchase_receipt_counters_number_check CHECK (last_number BETWEEN 1 AND 9999)');
        DB::statement('ALTER TABLE public.purchase_receipt_counters ENABLE ROW LEVEL SECURITY');
        DB::statement('REVOKE ALL ON TABLE public.purchase_receipt_counters FROM PUBLIC, anon, authenticated');

        DB::unprepared(<<<'SQL'
            DO $$
            BEGIN
                IF EXISTS (
                    SELECT 1 FROM public.purchase_receipts
                    WHERE receipt_number ~ '^PN-[0-9]{8}-[0-9]{4}$'
                ) THEN
                    RAISE EXCEPTION 'Đã có số phiếu theo định dạng mới; cần đối chiếu và khởi tạo bộ đếm trước khi áp dụng.';
                END IF;
            END;
            $$
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION public.assign_purchase_receipt_number() RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            DECLARE
                number_date date := (CURRENT_TIMESTAMP AT TIME ZONE 'Asia/Ho_Chi_Minh')::date;
                next_number integer;
            BEGIN
                INSERT INTO public.purchase_receipt_counters
                    (id, store_id, receipt_date, last_number, created_at, updated_at)
                VALUES
                    (NEW.id, NEW.store_id, number_date, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
                ON CONFLICT (store_id, receipt_date)
                DO UPDATE SET
                    last_number = purchase_receipt_counters.last_number + 1,
                    updated_at = CURRENT_TIMESTAMP
                WHERE purchase_receipt_counters.last_number < 9999
                RETURNING last_number INTO next_number;

                IF next_number IS NULL THEN
                    RAISE EXCEPTION 'Đã hết số phiếu nhập trong ngày của cửa hàng.';
                END IF;

                NEW.receipt_number := 'PN-' || to_char(number_date, 'YYYYMMDD') || '-' || lpad(next_number::text, 4, '0');
                RETURN NEW;
            END;
            $$
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION public.guard_purchase_receipt_history() RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                IF TG_OP = 'TRUNCATE' THEN
                    RAISE EXCEPTION 'Không được xóa toàn bộ phiếu nhập bằng TRUNCATE.';
                END IF;

                IF TG_OP = 'DELETE' THEN
                    IF OLD.status <> 'draft' THEN
                        RAISE EXCEPTION 'Không được xóa phiếu nhập đã xác nhận hoặc đã hủy.';
                    END IF;
                    RETURN OLD;
                END IF;

                IF OLD.status = 'cancelled' THEN
                    RAISE EXCEPTION 'Không được sửa phiếu nhập đã hủy.';
                END IF;

                IF OLD.status = 'confirmed' THEN
                    IF NEW.status = 'cancelled'
                        AND NEW.cancelled_by IS NOT NULL
                        AND NEW.cancelled_at IS NOT NULL
                        AND NEW.cancellation_reason IS NOT NULL
                        AND length(trim(NEW.cancellation_reason)) > 0
                        AND (to_jsonb(NEW) - ARRAY['status', 'cancelled_by', 'cancelled_at', 'cancellation_reason', 'updated_at'])
                            = (to_jsonb(OLD) - ARRAY['status', 'cancelled_by', 'cancelled_at', 'cancellation_reason', 'updated_at']) THEN
                        RETURN NEW;
                    END IF;
                    RAISE EXCEPTION 'Chỉ được hủy hợp lệ phiếu nhập đã xác nhận.';
                END IF;

                RETURN NEW;
            END;
            $$
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION public.guard_purchase_receipt_lines() RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            DECLARE
                old_store uuid;
                old_receipt uuid;
                new_store uuid;
                new_receipt uuid;
                parent_receipt record;
            BEGIN
                IF TG_OP = 'TRUNCATE' THEN
                    RAISE EXCEPTION 'Không được xóa toàn bộ dòng phiếu nhập bằng TRUNCATE.';
                END IF;

                IF TG_OP IN ('UPDATE', 'DELETE') THEN
                    old_store := OLD.store_id;
                    old_receipt := OLD.receipt_id;
                END IF;
                IF TG_OP IN ('INSERT', 'UPDATE') THEN
                    new_store := NEW.store_id;
                    new_receipt := NEW.receipt_id;
                END IF;

                FOR parent_receipt IN
                    SELECT status
                    FROM public.purchase_receipts
                    WHERE (store_id = old_store AND id = old_receipt)
                       OR (store_id = new_store AND id = new_receipt)
                    ORDER BY store_id, id
                    FOR UPDATE
                LOOP
                    IF parent_receipt.status <> 'draft' THEN
                        RAISE EXCEPTION 'Không được thêm, sửa hoặc xóa dòng của phiếu nhập đã xác nhận hoặc đã hủy.';
                    END IF;
                END LOOP;

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END;
            $$
            SQL);

        DB::statement('CREATE TRIGGER purchase_receipts_assign_number BEFORE INSERT ON public.purchase_receipts FOR EACH ROW EXECUTE FUNCTION public.assign_purchase_receipt_number()');
        DB::statement('CREATE TRIGGER purchase_receipts_immutable BEFORE UPDATE OR DELETE ON public.purchase_receipts FOR EACH ROW EXECUTE FUNCTION public.guard_purchase_receipt_history()');
        DB::statement('CREATE TRIGGER purchase_receipts_no_truncate BEFORE TRUNCATE ON public.purchase_receipts FOR EACH STATEMENT EXECUTE FUNCTION public.guard_purchase_receipt_history()');
        DB::statement('CREATE TRIGGER purchase_receipt_lines_immutable BEFORE INSERT OR UPDATE OR DELETE ON public.purchase_receipt_lines FOR EACH ROW EXECUTE FUNCTION public.guard_purchase_receipt_lines()');
        DB::statement('CREATE TRIGGER purchase_receipt_lines_no_truncate BEFORE TRUNCATE ON public.purchase_receipt_lines FOR EACH STATEMENT EXECUTE FUNCTION public.guard_purchase_receipt_lines()');
    }

    public function down(): void
    {
        throw new RuntimeException('Không hỗ trợ rollback phá hủy dữ liệu. Tạo migration khắc phục riêng.');
    }
};
