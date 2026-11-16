<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Migration này yêu cầu PostgreSQL/Supabase hoặc SQLite cho test.');
        }

        DB::unprepared(<<<'SQL'
            CREATE TABLE public.inventory_counts (
                id uuid PRIMARY KEY,
                store_id uuid NOT NULL REFERENCES public.stores(id),
                status varchar(16) NOT NULL DEFAULT 'draft',
                notes text,
                created_by uuid NOT NULL REFERENCES public.profiles(id),
                submitted_by uuid REFERENCES public.profiles(id),
                submitted_at timestamptz,
                approved_by uuid REFERENCES public.profiles(id),
                approved_at timestamptz,
                cancelled_by uuid REFERENCES public.profiles(id),
                cancelled_at timestamptz,
                cancellation_reason text,
                created_at timestamptz NOT NULL,
                updated_at timestamptz NOT NULL,
                CONSTRAINT inventory_counts_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT inventory_counts_status_check CHECK (status IN ('draft', 'submitted', 'approved', 'cancelled')),
                CONSTRAINT inventory_counts_submit_pair_check CHECK ((submitted_by IS NULL) = (submitted_at IS NULL)),
                CONSTRAINT inventory_counts_state_check CHECK (
                    (status = 'draft' AND approved_by IS NULL AND approved_at IS NULL AND cancelled_by IS NULL AND cancelled_at IS NULL AND cancellation_reason IS NULL)
                    OR (status = 'submitted' AND submitted_by IS NOT NULL AND submitted_at IS NOT NULL AND approved_by IS NULL AND approved_at IS NULL AND cancelled_by IS NULL AND cancelled_at IS NULL AND cancellation_reason IS NULL)
                    OR (status = 'approved' AND submitted_by IS NOT NULL AND submitted_at IS NOT NULL AND approved_by IS NOT NULL AND approved_at IS NOT NULL AND cancelled_by IS NULL AND cancelled_at IS NULL AND cancellation_reason IS NULL)
                    OR (status = 'cancelled' AND approved_by IS NULL AND approved_at IS NULL AND cancelled_by IS NOT NULL AND cancelled_at IS NOT NULL AND cancellation_reason IS NOT NULL AND length(trim(cancellation_reason)) > 0)
                )
            );
            CREATE INDEX inventory_counts_store_status_created_idx ON public.inventory_counts (store_id, status, created_at);
            CREATE INDEX inventory_counts_created_by_idx ON public.inventory_counts (created_by);
            CREATE INDEX inventory_counts_submitted_by_idx ON public.inventory_counts (submitted_by);
            CREATE INDEX inventory_counts_approved_by_idx ON public.inventory_counts (approved_by);
            CREATE INDEX inventory_counts_cancelled_by_idx ON public.inventory_counts (cancelled_by);

            CREATE TABLE public.inventory_count_lines (
                id uuid PRIMARY KEY,
                store_id uuid NOT NULL REFERENCES public.stores(id),
                count_id uuid NOT NULL,
                product_id uuid NOT NULL,
                snapshot_sequence_no bigint NOT NULL,
                snapshot_quantity_m2 numeric(32,16) NOT NULL,
                snapshot_at timestamptz NOT NULL,
                counted_m2 numeric(20,4),
                counted_by uuid REFERENCES public.profiles(id),
                counted_at timestamptz,
                recount_required boolean NOT NULL DEFAULT false,
                created_at timestamptz NOT NULL,
                updated_at timestamptz NOT NULL,
                CONSTRAINT inventory_count_lines_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT inventory_count_lines_count_id_unique UNIQUE (store_id, count_id, id),
                CONSTRAINT inventory_count_lines_product_unique UNIQUE (store_id, count_id, product_id),
                CONSTRAINT inventory_count_lines_count_fk FOREIGN KEY (store_id, count_id) REFERENCES public.inventory_counts(store_id, id),
                CONSTRAINT inventory_count_lines_product_fk FOREIGN KEY (store_id, product_id) REFERENCES public.products(store_id, id),
                CONSTRAINT inventory_count_lines_snapshot_check CHECK (snapshot_sequence_no >= 0 AND snapshot_quantity_m2 >= 0 AND (snapshot_sequence_no <> 0 OR snapshot_quantity_m2 = 0)),
                CONSTRAINT inventory_count_lines_counted_check CHECK (
                    (counted_m2 IS NULL AND counted_by IS NULL AND counted_at IS NULL)
                    OR (counted_m2 IS NOT NULL AND counted_m2 >= 0 AND counted_by IS NOT NULL AND counted_at IS NOT NULL)
                )
            );
            CREATE INDEX inventory_count_lines_product_idx ON public.inventory_count_lines (store_id, product_id);
            CREATE INDEX inventory_count_lines_counted_by_idx ON public.inventory_count_lines (counted_by);

            CREATE TABLE public.inventory_count_events (
                id uuid PRIMARY KEY,
                store_id uuid NOT NULL REFERENCES public.stores(id),
                count_id uuid NOT NULL,
                count_line_id uuid,
                event_type varchar(24) NOT NULL,
                actor_id uuid NOT NULL REFERENCES public.profiles(id),
                occurred_at timestamptz NOT NULL,
                reason text,
                old_snapshot_sequence_no bigint,
                old_snapshot_quantity_m2 numeric(32,16),
                old_snapshot_at timestamptz,
                new_snapshot_sequence_no bigint,
                new_snapshot_quantity_m2 numeric(32,16),
                new_snapshot_at timestamptz,
                old_counted_m2 numeric(20,4),
                new_counted_m2 numeric(20,4),
                variance_m2 numeric(32,16),
                variance_outcome varchar(20),
                created_at timestamptz NOT NULL,
                updated_at timestamptz NOT NULL,
                CONSTRAINT inventory_count_events_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT inventory_count_events_count_fk FOREIGN KEY (store_id, count_id) REFERENCES public.inventory_counts(store_id, id),
                CONSTRAINT inventory_count_events_line_fk FOREIGN KEY (store_id, count_id, count_line_id) REFERENCES public.inventory_count_lines(store_id, count_id, id),
                CONSTRAINT inventory_count_events_type_check CHECK (event_type IN ('reopened', 'snapshot_refreshed', 'counted', 'recounted', 'variance_evaluated')),
                CONSTRAINT inventory_count_events_scope_check CHECK (
                    (event_type = 'reopened' AND count_line_id IS NULL)
                    OR (event_type <> 'reopened' AND count_line_id IS NOT NULL)
                ),
                CONSTRAINT inventory_count_events_reason_check CHECK (
                    event_type NOT IN ('reopened', 'snapshot_refreshed', 'recounted')
                    OR (reason IS NOT NULL AND length(trim(reason)) > 0)
                ),
                CONSTRAINT inventory_count_events_old_snapshot_check CHECK (
                    (old_snapshot_sequence_no IS NULL AND old_snapshot_quantity_m2 IS NULL AND old_snapshot_at IS NULL)
                    OR (old_snapshot_sequence_no IS NOT NULL AND old_snapshot_sequence_no >= 0 AND old_snapshot_quantity_m2 IS NOT NULL AND old_snapshot_quantity_m2 >= 0 AND old_snapshot_at IS NOT NULL)
                ),
                CONSTRAINT inventory_count_events_new_snapshot_check CHECK (
                    (new_snapshot_sequence_no IS NULL AND new_snapshot_quantity_m2 IS NULL AND new_snapshot_at IS NULL)
                    OR (new_snapshot_sequence_no IS NOT NULL AND new_snapshot_sequence_no >= 0 AND new_snapshot_quantity_m2 IS NOT NULL AND new_snapshot_quantity_m2 >= 0 AND new_snapshot_at IS NOT NULL)
                ),
                CONSTRAINT inventory_count_events_refresh_check CHECK (
                    event_type <> 'snapshot_refreshed'
                    OR (old_snapshot_sequence_no IS NOT NULL AND old_snapshot_quantity_m2 IS NOT NULL AND new_snapshot_sequence_no IS NOT NULL AND new_snapshot_quantity_m2 IS NOT NULL)
                ),
                CONSTRAINT inventory_count_events_counted_check CHECK (
                    (old_counted_m2 IS NULL OR old_counted_m2 >= 0)
                    AND (new_counted_m2 IS NULL OR new_counted_m2 >= 0)
                    AND (event_type <> 'counted' OR (old_counted_m2 IS NULL AND new_counted_m2 IS NOT NULL))
                    AND (event_type <> 'recounted' OR (old_counted_m2 IS NOT NULL AND new_counted_m2 IS NOT NULL))
                ),
                CONSTRAINT inventory_count_events_variance_check CHECK (
                    (event_type <> 'variance_evaluated' AND variance_m2 IS NULL AND variance_outcome IS NULL)
                    OR (event_type = 'variance_evaluated' AND variance_m2 IS NOT NULL AND variance_outcome IS NOT NULL AND (
                        (variance_outcome = 'unchanged' AND variance_m2 = 0)
                        OR (variance_outcome = 'within_tolerance' AND abs(variance_m2) > 0 AND abs(variance_m2) < 0.0001)
                        OR (variance_outcome = 'adjusted' AND abs(variance_m2) >= 0.0001)
                    ))
                )
            );
            CREATE INDEX inventory_count_events_count_time_idx ON public.inventory_count_events (store_id, count_id, occurred_at, id);
            CREATE INDEX inventory_count_events_line_idx ON public.inventory_count_events (store_id, count_id, count_line_id);
            CREATE INDEX inventory_count_events_actor_idx ON public.inventory_count_events (actor_id);

            CREATE TABLE public.stock_adjustments (
                id uuid PRIMARY KEY,
                store_id uuid NOT NULL REFERENCES public.stores(id),
                count_id uuid,
                adjustment_type varchar(16) NOT NULL,
                status varchar(16) NOT NULL DEFAULT 'draft',
                reason text NOT NULL,
                created_by uuid NOT NULL REFERENCES public.profiles(id),
                confirmed_by uuid REFERENCES public.profiles(id),
                confirmed_at timestamptz,
                cancelled_by uuid REFERENCES public.profiles(id),
                cancelled_at timestamptz,
                cancellation_reason text,
                created_at timestamptz NOT NULL,
                updated_at timestamptz NOT NULL,
                CONSTRAINT stock_adjustments_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT stock_adjustments_count_unique UNIQUE (store_id, count_id),
                CONSTRAINT stock_adjustments_count_fk FOREIGN KEY (store_id, count_id) REFERENCES public.inventory_counts(store_id, id),
                CONSTRAINT stock_adjustments_type_check CHECK (
                    (adjustment_type IN ('opening', 'increase', 'decrease', 'damage') AND count_id IS NULL)
                    OR (adjustment_type = 'count' AND count_id IS NOT NULL)
                ),
                CONSTRAINT stock_adjustments_reason_check CHECK (length(trim(reason)) > 0),
                CONSTRAINT stock_adjustments_state_check CHECK (
                    (status = 'draft' AND confirmed_by IS NULL AND confirmed_at IS NULL AND cancelled_by IS NULL AND cancelled_at IS NULL AND cancellation_reason IS NULL)
                    OR (status = 'confirmed' AND confirmed_by IS NOT NULL AND confirmed_at IS NOT NULL AND cancelled_by IS NULL AND cancelled_at IS NULL AND cancellation_reason IS NULL)
                    OR (status = 'cancelled' AND confirmed_by IS NULL AND confirmed_at IS NULL AND cancelled_by IS NOT NULL AND cancelled_at IS NOT NULL AND cancellation_reason IS NOT NULL AND length(trim(cancellation_reason)) > 0)
                )
            );
            CREATE INDEX stock_adjustments_store_status_created_idx ON public.stock_adjustments (store_id, status, created_at);
            CREATE INDEX stock_adjustments_created_by_idx ON public.stock_adjustments (created_by);
            CREATE INDEX stock_adjustments_confirmed_by_idx ON public.stock_adjustments (confirmed_by);
            CREATE INDEX stock_adjustments_cancelled_by_idx ON public.stock_adjustments (cancelled_by);

            CREATE TABLE public.stock_adjustment_lines (
                id uuid PRIMARY KEY,
                store_id uuid NOT NULL REFERENCES public.stores(id),
                adjustment_id uuid NOT NULL,
                product_id uuid NOT NULL,
                direction varchar(8) NOT NULL,
                quantity_m2 numeric(32,16) NOT NULL,
                unit_cost numeric(28,8),
                zero_cost_confirmed boolean NOT NULL DEFAULT false,
                created_at timestamptz NOT NULL,
                updated_at timestamptz NOT NULL,
                CONSTRAINT stock_adjustment_lines_store_id_id_unique UNIQUE (store_id, id),
                CONSTRAINT stock_adjustment_lines_store_id_product_unique UNIQUE (store_id, id, product_id),
                CONSTRAINT stock_adjustment_lines_product_unique UNIQUE (store_id, adjustment_id, product_id),
                CONSTRAINT stock_adjustment_lines_adjustment_fk FOREIGN KEY (store_id, adjustment_id) REFERENCES public.stock_adjustments(store_id, id),
                CONSTRAINT stock_adjustment_lines_product_fk FOREIGN KEY (store_id, product_id) REFERENCES public.products(store_id, id),
                CONSTRAINT stock_adjustment_lines_direction_check CHECK (direction IN ('in', 'out')),
                CONSTRAINT stock_adjustment_lines_quantity_check CHECK (quantity_m2 > 0),
                CONSTRAINT stock_adjustment_lines_cost_check CHECK (unit_cost IS NULL OR (direction = 'in' AND unit_cost >= 0)),
                CONSTRAINT stock_adjustment_lines_zero_confirm_check CHECK (
                    (direction = 'in' OR NOT zero_cost_confirmed)
                    AND (unit_cost IS NULL OR unit_cost <> 0 OR zero_cost_confirmed)
                )
            );
            CREATE INDEX stock_adjustment_lines_product_idx ON public.stock_adjustment_lines (store_id, product_id);

            ALTER TABLE public.inventory_operations ALTER COLUMN receipt_id DROP NOT NULL;
            ALTER TABLE public.inventory_operations ADD COLUMN adjustment_id uuid;
            ALTER TABLE public.inventory_operations ADD COLUMN inventory_count_id uuid;
            ALTER TABLE public.inventory_operations ADD CONSTRAINT inventory_ops_adjustment_fk FOREIGN KEY (store_id, adjustment_id) REFERENCES public.stock_adjustments(store_id, id);
            ALTER TABLE public.inventory_operations ADD CONSTRAINT inventory_ops_count_fk FOREIGN KEY (store_id, inventory_count_id) REFERENCES public.inventory_counts(store_id, id);
            ALTER TABLE public.inventory_operations DROP CONSTRAINT inventory_ops_type_check;
            ALTER TABLE public.inventory_operations ADD CONSTRAINT inventory_ops_type_check CHECK (operation_type IN ('purchase_confirm', 'purchase_cancel', 'adjustment_confirm', 'stocktake_approve'));
            ALTER TABLE public.inventory_operations ADD CONSTRAINT inventory_ops_source_check CHECK (
                (operation_type IN ('purchase_confirm', 'purchase_cancel') AND receipt_id IS NOT NULL AND adjustment_id IS NULL AND inventory_count_id IS NULL)
                OR (operation_type = 'adjustment_confirm' AND receipt_id IS NULL AND adjustment_id IS NOT NULL AND inventory_count_id IS NULL)
                OR (operation_type = 'stocktake_approve' AND receipt_id IS NULL AND adjustment_id IS NULL AND inventory_count_id IS NOT NULL)
            );
            CREATE INDEX inventory_ops_adjustment_idx ON public.inventory_operations (store_id, adjustment_id);
            CREATE INDEX inventory_ops_count_idx ON public.inventory_operations (store_id, inventory_count_id);

            ALTER TABLE public.stock_movements ALTER COLUMN purchase_line_id DROP NOT NULL;
            ALTER TABLE public.stock_movements ADD COLUMN adjustment_line_id uuid;
            ALTER TABLE public.stock_movements ADD CONSTRAINT stock_movements_adjustment_line_fk FOREIGN KEY (store_id, adjustment_line_id, product_id) REFERENCES public.stock_adjustment_lines(store_id, id, product_id);
            ALTER TABLE public.stock_movements DROP CONSTRAINT stock_movements_type_check;
            ALTER TABLE public.stock_movements ADD CONSTRAINT stock_movements_type_check CHECK (
                (movement_type = 'purchase_in' AND quantity_delta_m2 > 0 AND value_delta >= 0 AND reverses_movement_id IS NULL)
                OR (movement_type = 'purchase_reversal' AND quantity_delta_m2 < 0 AND value_delta <= 0 AND reverses_movement_id IS NOT NULL AND reason IS NOT NULL AND length(trim(reason)) > 0)
                OR (movement_type = 'adjustment_in' AND quantity_delta_m2 > 0 AND value_delta >= 0 AND reverses_movement_id IS NULL AND reason IS NOT NULL AND length(trim(reason)) > 0)
                OR (movement_type = 'adjustment_out' AND quantity_delta_m2 < 0 AND value_delta <= 0 AND reverses_movement_id IS NULL AND reason IS NOT NULL AND length(trim(reason)) > 0)
            );
            ALTER TABLE public.stock_movements ADD CONSTRAINT stock_movements_source_check CHECK (
                (movement_type IN ('purchase_in', 'purchase_reversal') AND purchase_line_id IS NOT NULL AND adjustment_line_id IS NULL)
                OR (movement_type IN ('adjustment_in', 'adjustment_out') AND purchase_line_id IS NULL AND adjustment_line_id IS NOT NULL)
            );
            CREATE UNIQUE INDEX stock_movements_adjustment_line_unique ON public.stock_movements (store_id, adjustment_line_id) WHERE adjustment_line_id IS NOT NULL;

            ALTER TABLE public.inventory_counts ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.inventory_count_lines ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.inventory_count_events ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.stock_adjustments ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.stock_adjustment_lines ENABLE ROW LEVEL SECURITY;
            REVOKE ALL ON TABLE public.inventory_counts, public.inventory_count_lines, public.inventory_count_events, public.stock_adjustments, public.stock_adjustment_lines FROM PUBLIC, anon, authenticated;
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION public.guard_stocktake_adjustment_headers() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                IF TG_OP = 'TRUNCATE' THEN
                    RAISE EXCEPTION 'Không được TRUNCATE lịch sử điều chỉnh hoặc kiểm kê.';
                END IF;
                IF TG_OP = 'DELETE' THEN
                    RAISE EXCEPTION 'Không được xóa chứng từ điều chỉnh hoặc kiểm kê.';
                END IF;
                IF (TG_TABLE_NAME = 'stock_adjustments' AND OLD.status IN ('confirmed', 'cancelled'))
                   OR (TG_TABLE_NAME = 'inventory_counts' AND OLD.status IN ('approved', 'cancelled')) THEN
                    RAISE EXCEPTION 'Không được sửa chứng từ đã chốt hoặc đã hủy.';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE FUNCTION public.guard_stocktake_adjustment_lines() RETURNS trigger
            LANGUAGE plpgsql AS $$
            DECLARE
                old_store uuid;
                old_parent uuid;
                new_store uuid;
                new_parent uuid;
                parent_row record;
            BEGIN
                IF TG_OP = 'TRUNCATE' THEN
                    RAISE EXCEPTION 'Không được TRUNCATE dòng điều chỉnh hoặc kiểm kê.';
                END IF;
                IF TG_OP IN ('UPDATE', 'DELETE') THEN
                    old_store := OLD.store_id;
                    IF TG_TABLE_NAME = 'stock_adjustment_lines' THEN old_parent := OLD.adjustment_id;
                    ELSE old_parent := OLD.count_id; END IF;
                END IF;
                IF TG_OP IN ('INSERT', 'UPDATE') THEN
                    new_store := NEW.store_id;
                    IF TG_TABLE_NAME = 'stock_adjustment_lines' THEN new_parent := NEW.adjustment_id;
                    ELSE new_parent := NEW.count_id; END IF;
                END IF;
                IF TG_TABLE_NAME = 'stock_adjustment_lines' THEN
                    FOR parent_row IN
                        SELECT status FROM public.stock_adjustments
                        WHERE (store_id = old_store AND id = old_parent) OR (store_id = new_store AND id = new_parent)
                        ORDER BY store_id, id FOR UPDATE
                    LOOP
                        IF parent_row.status <> 'draft' THEN RAISE EXCEPTION 'Chỉ được sửa dòng điều chỉnh nháp.'; END IF;
                    END LOOP;
                ELSE
                    FOR parent_row IN
                        SELECT status FROM public.inventory_counts
                        WHERE (store_id = old_store AND id = old_parent) OR (store_id = new_store AND id = new_parent)
                        ORDER BY store_id, id FOR UPDATE
                    LOOP
                        IF parent_row.status <> 'draft' THEN RAISE EXCEPTION 'Chỉ được sửa dòng kiểm kê nháp.'; END IF;
                    END LOOP;
                END IF;
                IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
                RETURN NEW;
            END;
            $$;

            CREATE FUNCTION public.guard_inventory_count_events() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Không được sửa, xóa hoặc TRUNCATE lịch sử kiểm kê.';
            END;
            $$;

            CREATE TRIGGER inventory_count_events_immutable BEFORE UPDATE OR DELETE ON public.inventory_count_events FOR EACH ROW EXECUTE FUNCTION public.guard_inventory_count_events();
            CREATE TRIGGER inventory_count_events_no_truncate BEFORE TRUNCATE ON public.inventory_count_events FOR EACH STATEMENT EXECUTE FUNCTION public.guard_inventory_count_events();
            CREATE TRIGGER stock_adjustments_immutable BEFORE UPDATE OR DELETE ON public.stock_adjustments FOR EACH ROW EXECUTE FUNCTION public.guard_stocktake_adjustment_headers();
            CREATE TRIGGER stock_adjustments_no_truncate BEFORE TRUNCATE ON public.stock_adjustments FOR EACH STATEMENT EXECUTE FUNCTION public.guard_stocktake_adjustment_headers();
            CREATE TRIGGER inventory_counts_immutable BEFORE UPDATE OR DELETE ON public.inventory_counts FOR EACH ROW EXECUTE FUNCTION public.guard_stocktake_adjustment_headers();
            CREATE TRIGGER inventory_counts_no_truncate BEFORE TRUNCATE ON public.inventory_counts FOR EACH STATEMENT EXECUTE FUNCTION public.guard_stocktake_adjustment_headers();
            CREATE TRIGGER stock_adjustment_lines_immutable BEFORE INSERT OR UPDATE OR DELETE ON public.stock_adjustment_lines FOR EACH ROW EXECUTE FUNCTION public.guard_stocktake_adjustment_lines();
            CREATE TRIGGER stock_adjustment_lines_no_truncate BEFORE TRUNCATE ON public.stock_adjustment_lines FOR EACH STATEMENT EXECUTE FUNCTION public.guard_stocktake_adjustment_lines();
            CREATE TRIGGER inventory_count_lines_immutable BEFORE INSERT OR UPDATE OR DELETE ON public.inventory_count_lines FOR EACH ROW EXECUTE FUNCTION public.guard_stocktake_adjustment_lines();
            CREATE TRIGGER inventory_count_lines_no_truncate BEFORE TRUNCATE ON public.inventory_count_lines FOR EACH STATEMENT EXECUTE FUNCTION public.guard_stocktake_adjustment_lines();
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Không hỗ trợ rollback phá hủy dữ liệu. Tạo migration khắc phục riêng sau review.');
    }
};
