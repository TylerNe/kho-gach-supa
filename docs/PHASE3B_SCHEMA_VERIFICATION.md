# 3B-0 — Kiểm tra chỉ-đọc schema PostgreSQL

Ngày thực hiện: **16/11/2026**. Phạm vi: xác minh metadata sau migration `000005`, không nghiệm thu nghiệp vụ ghi kho.

## Cách thực hiện

- Dùng kết nối `pgsql` đang cấu hình của Laravel, không đọc/in credential và không sửa `.env`.
- Chạy [SQL kiểm tra](sql/verify-phase3b-schema.sql) trong transaction `REPEATABLE READ READ ONLY`, timeout mỗi statement 15 giây, kết thúc bằng `ROLLBACK`.
- Chỉ đọc catalog PostgreSQL, `information_schema` và danh sách migration; không đọc dữ liệu sản phẩm, profile hoặc giao dịch.
- PostgreSQL trả phiên bản **17.11**, `transaction_read_only = on`.
- Git trước thay đổi: nhánh `main`, working tree sạch; có baseline `00b5ef0` và commit điều chỉnh `eeb3eef`.

## Kết quả đã quan sát

| Hạng mục | Kết quả |
|---|---|
| Migration history | 6 bản ghi: foundation batch 1, catalog batch 2, purchase `000002` batch 3, trigger `000003` batch 4, counter `000004` batch 5, adjustment/stocktake `000005` batch 6. Hai file đầu cùng hậu tố `000001`, không phải thiếu migration. |
| Bảng | Đủ `inventory_counts`, `inventory_count_lines`, `inventory_count_events`, `stock_adjustments`, `stock_adjustment_lines`; hai bảng sổ/operation hiện hữu vẫn còn. |
| Cột | Truy vấn trả 104 cột trên 7 bảng. Snapshot, variance, lượng adjustment và movement dùng `numeric(32,16)`; số đếm dùng `numeric(20,4)`; giá trị movement dùng `numeric(32,8)`; unit cost và bình quân dùng `numeric(28,8)`. `receipt_id` của operation và `purchase_line_id` của movement cho NULL; các cột nguồn 3B hiện diện. |
| Constraint | 83 constraint trên 7 bảng, tất cả `convalidated = true`. Các CHECK nguồn/loại mở rộng giữ purchase và thêm adjustment/stocktake; FK adjustment movement có `(store_id, adjustment_line_id, product_id)`, FK event có `(store_id, count_id, count_line_id)`. |
| Bất biến sổ cũ | Có balance/nonnegative CHECK, not-self-reversal CHECK, reversal FK, unique `(store_id, product_id, sequence_no)`, unique purchase type và idempotency `(store_id, operation_type, idempotency_key)`. |
| Index | 45 index trên 7 bảng đều valid và ready; có partial unique adjustment line và reversal, index liên kết nguồn 3B. |
| Trigger | Đủ 10 trigger mới trên 5 bảng và 4 trigger lịch sử cũ trên movement/operation; tất cả `tgenabled = O` (bật ở chế độ origin thông thường). Định nghĩa đúng bảng, sự kiện và row/statement scope. |
| Trigger function | 4 function được 14 trigger tham chiếu đều không dùng `SECURITY DEFINER`. So sánh thân function với migration sau chuẩn hóa whitespace: khớp cả 14 tham chiếu. Không gọi thử function/trigger. |
| RLS | Cả 7 bảng bật RLS. `FORCE ROW LEVEL SECURITY` tắt; không coi RLS là rào cản cho role owner/bypass của Laravel. |
| Quyền Data API | 10 cặp bảng mới × role `anon`/`authenticated`: quyền hiệu lực SELECT/INSERT/UPDATE/DELETE/TRUNCATE/REFERENCES/TRIGGER đều false; kiểm tra quyền cột SELECT/INSERT/UPDATE/REFERENCES cũng false. Hai role có USAGE schema public nhưng không có các quyền bảng/cột nói trên, kể cả quyền kế thừa/PUBLIC. |
| Policy | Không có policy trên 5 bảng mới, phù hợp thiết kế không truy cập trực tiếp qua Data API. |

**Kết luận:** chưa phát hiện thiếu/sai metadata trong phạm vi đối chiếu 3B-0. Không cần chạy lại hoặc sửa migration. SQL này trả metadata để đối chiếu, **không** là bộ test tự động kết luận pass/fail.

## Hồi quy sau kiểm tra

- `php artisan test`: **79 passed, 0 failed, 718 assertions**; SQLite/HTTP mock, không phải test ghi PostgreSQL thật.
- `npm run build`: thành công (Vite 7.3.8).
- Không sửa logic ứng dụng/PHP, không thêm test tiền/kho hoặc chạy lại JavaScript test riêng.

## Chưa xác minh

- Không thực hiện INSERT/UPDATE/DELETE/TRUNCATE, kể cả rồi rollback, nên chưa chứng minh hành vi trigger, CHECK, FK hoặc làm tròn NUMERIC khi ghi thật.
- Không thử khóa, đồng thời, idempotency với giao dịch PostgreSQL thật; không thử RLS/Data API bằng JWT thật.
- Không nghiệm thu UI hoặc luồng điều chỉnh 3B-3; các bước TEST trong TASKS.md vẫn chờ owner.
- Không triển khai kiểm kê 3B-4, báo cáo hoặc CSV trong task này. Không tuyên bố production-ready.

## Owner kiểm tra lại (không ghi DB)

1. Mở SQL Editor đúng dự án Supabase đang dùng; không tạo sản phẩm/giao dịch TEST cho riêng kiểm tra schema này.
2. Chạy **toàn bộ** `docs/sql/verify-phase3b-schema.sql`; không bỏ BEGIN/ROLLBACK. Nếu công cụ dừng giữa chừng do lỗi, kết thúc transaction bằng ROLLBACK.
3. Đối chiếu migration `000005` batch 6, đủ 7 bảng, 83 constraint validated, 45 index valid/ready và 14 trigger bật.
4. Đối chiếu RLS bật, 10 dòng quyền role không có quyền bảng/cột đã liệt kê, kết quả policy rỗng. Nếu khác kết quả trên thì dừng và báo, không tự sửa dữ liệu/schema.

## Nguồn tham khảo

- [Kết nối PostgreSQL / session pooler](https://supabase.com/docs/guides/database/connecting-to-postgres)
- [Supabase changelog](https://supabase.com/changelog)
