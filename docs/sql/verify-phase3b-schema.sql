-- 3B-0: chỉ đọc metadata; không truy vấn dữ liệu nghiệp vụ.
-- Chạy toàn bộ trong SQL Editor. ROLLBACK kết thúc transaction chỉ-đọc.
BEGIN TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY;
SET LOCAL statement_timeout = '15s';

SELECT current_setting('server_version') AS server_version,
       current_setting('transaction_read_only') AS read_only;

SELECT migration, batch FROM public.migrations ORDER BY migration;

SELECT c.relname AS table_name, c.relrowsecurity AS rls_enabled,
       c.relforcerowsecurity AS rls_forced
FROM pg_catalog.pg_class c
JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'public' AND c.relkind = 'r'
  AND c.relname IN ('inventory_counts', 'inventory_count_lines', 'inventory_count_events',
                   'stock_adjustments', 'stock_adjustment_lines', 'inventory_operations', 'stock_movements')
ORDER BY c.relname;

SELECT table_name, column_name, data_type, udt_name, is_nullable,
       numeric_precision, numeric_scale, column_default
FROM information_schema.columns
WHERE table_schema = 'public'
  AND table_name IN ('inventory_counts', 'inventory_count_lines', 'inventory_count_events',
                     'stock_adjustments', 'stock_adjustment_lines', 'inventory_operations', 'stock_movements')
ORDER BY table_name, ordinal_position;

SELECT c.relname AS table_name, con.conname AS constraint_name,
       con.contype AS constraint_type, con.convalidated AS validated,
       pg_catalog.pg_get_constraintdef(con.oid) AS definition
FROM pg_catalog.pg_constraint con
JOIN pg_catalog.pg_class c ON c.oid = con.conrelid
JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'public'
  AND c.relname IN ('inventory_counts', 'inventory_count_lines', 'inventory_count_events',
                   'stock_adjustments', 'stock_adjustment_lines', 'inventory_operations', 'stock_movements')
ORDER BY c.relname, con.conname;

SELECT c.relname AS table_name, i.relname AS index_name,
       x.indisvalid AS valid, x.indisready AS ready,
       pg_catalog.pg_get_indexdef(i.oid) AS definition
FROM pg_catalog.pg_index x
JOIN pg_catalog.pg_class c ON c.oid = x.indrelid
JOIN pg_catalog.pg_class i ON i.oid = x.indexrelid
JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'public'
  AND c.relname IN ('inventory_counts', 'inventory_count_lines', 'inventory_count_events',
                   'stock_adjustments', 'stock_adjustment_lines', 'inventory_operations', 'stock_movements')
ORDER BY c.relname, i.relname;

SELECT c.relname AS table_name, t.tgname AS trigger_name, t.tgenabled AS enabled,
       pg_catalog.pg_get_triggerdef(t.oid) AS definition,
       p.prosecdef AS security_definer, pg_catalog.pg_get_functiondef(p.oid) AS function_definition
FROM pg_catalog.pg_trigger t
JOIN pg_catalog.pg_class c ON c.oid = t.tgrelid
JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
JOIN pg_catalog.pg_proc p ON p.oid = t.tgfoid
WHERE n.nspname = 'public' AND NOT t.tgisinternal
  AND c.relname IN ('inventory_counts', 'inventory_count_lines', 'inventory_count_events',
                   'stock_adjustments', 'stock_adjustment_lines', 'inventory_operations', 'stock_movements')
ORDER BY c.relname, t.tgname;

-- Quyền hiệu lực của role gồm cả quyền kế thừa/PUBLIC; không chỉ xem ACL trực tiếp.
SELECT c.relname AS table_name, r.rolname AS role_name,
       has_schema_privilege(r.oid, n.oid, 'USAGE') AS schema_usage,
       has_table_privilege(r.oid, c.oid, 'SELECT') AS can_select,
       has_table_privilege(r.oid, c.oid, 'INSERT') AS can_insert,
       has_table_privilege(r.oid, c.oid, 'UPDATE') AS can_update,
       has_table_privilege(r.oid, c.oid, 'DELETE') AS can_delete,
       has_table_privilege(r.oid, c.oid, 'TRUNCATE') AS can_truncate,
       has_table_privilege(r.oid, c.oid, 'REFERENCES') AS can_reference,
       has_table_privilege(r.oid, c.oid, 'TRIGGER') AS can_trigger,
       has_any_column_privilege(r.oid, c.oid, 'SELECT') AS any_column_select,
       has_any_column_privilege(r.oid, c.oid, 'INSERT') AS any_column_insert,
       has_any_column_privilege(r.oid, c.oid, 'UPDATE') AS any_column_update,
       has_any_column_privilege(r.oid, c.oid, 'REFERENCES') AS any_column_reference
FROM pg_catalog.pg_class c
JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
CROSS JOIN pg_catalog.pg_roles r
WHERE n.nspname = 'public' AND c.relkind = 'r'
  AND c.relname IN ('inventory_counts', 'inventory_count_lines', 'inventory_count_events',
                   'stock_adjustments', 'stock_adjustment_lines')
  AND r.rolname IN ('anon', 'authenticated')
ORDER BY c.relname, r.rolname;

SELECT c.relname AS table_name, p.polname AS policy_name,
       pg_catalog.pg_get_expr(p.polqual, p.polrelid) AS using_expression,
       pg_catalog.pg_get_expr(p.polwithcheck, p.polrelid) AS check_expression
FROM pg_catalog.pg_policy p
JOIN pg_catalog.pg_class c ON c.oid = p.polrelid
JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'public'
  AND c.relname IN ('inventory_counts', 'inventory_count_lines', 'inventory_count_events',
                   'stock_adjustments', 'stock_adjustment_lines')
ORDER BY c.relname, p.polname;

ROLLBACK;
