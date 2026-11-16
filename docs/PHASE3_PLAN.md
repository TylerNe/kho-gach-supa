# Kế hoạch Phase 3 — Nhập hàng và tồn kho

## Trạng thái và phạm vi

- **Phạm vi dự án (cập nhật 16/11/2026):** chỉ một owner dùng, chạy local, database Supabase. Không có staff, không có nhiều người dùng đồng thời. Ưu tiên đơn giản và số liệu kho/tiền đáng tin; không làm hardening cho đa người dùng (xem mục "Hoãn lại").
- **3A (nhập hàng):** nhà cung cấp, phiếu nhập nháp/xác nhận/hủy, `inventory_operations`, sổ `stock_movements`, màn tồn hiện tại và cảnh báo dưới mức tối thiểu. Owner báo đã chạy xong; bộ test gần nhất do owner báo: 59 passed (384 assertions). Chưa xác minh hành vi ghi trên PostgreSQL thật.
- **3B:** điều chỉnh tồn (gồm tồn đầu kỳ), kiểm kê, báo cáo, CSV. Chi tiết: `docs/PHASE3B_PLAN.md`.
- **Migration:** `000001`–`000005` đều đã `Ran` theo owner (`000004` batch 5; `000005` tạo các bảng điều chỉnh/kiểm kê và mở rộng nguồn `inventory_operations`/`stock_movements`). Không chạy lại, không sửa, không reset DB. Migration mới chỉ được `php -l`, gửi owner duyệt rồi mới chạy.
- Foundation và Catalog vẫn ở trạng thái REVIEW. Không tuyên bố production-ready.

## Quyền và phạm vi cửa hàng

- Một owner. `store_id` luôn lấy từ profile phía server, không nhận từ trình duyệt; mọi truy vấn lọc theo `store_id` và đi qua Gate/Policy hiện có (`manage-store`).
- Không thiết kế vai trò staff trong giai đoạn này. Nếu sau này có staff, bổ sung quyền và ẩn giá vốn theo phase riêng.
- Kết nối pgsql của Laravel bỏ qua RLS, nên lọc `store_id` trong code là bắt buộc. Các bảng public vẫn bật RLS và thu hồi quyền `anon`/`authenticated`.

## Phiếu nhập và giá vốn

- Mỗi sản phẩm tối đa một dòng/phiếu. Nhà cung cấp hoặc sản phẩm không hoạt động thì không được chọn mới và chặn xác nhận.
- Số phiếu do trigger `000004` cấp lại (`PN-YYYYMMDD-NNNN`); không coi UUID tạm do app gửi là số cuối.
- Khi xác nhận: mọi dòng phải có `unit_price` và `line_amount`; server tính lại thành tiền và tổng bằng decimal; cho phép giá 0; thiếu hoặc sai thì từ chối và không ghi movement.
- Số lượng gốc tối đa 4 số lẻ; đơn vị thùng/viên/m²; snapshot `square_meters_per_piece` và `pieces_per_box`. Quy đổi: m² = lượng; viên = lượng × m²/viên; thùng = lượng × viên/thùng × m²/viên. Không làm tròn m² âm thầm; tràn kiểu thì từ chối.
- Giá trị tồn mới = giá trị tồn cũ + giá trị nhập; tồn mới = tồn cũ + m² nhập; bình quân mới = giá trị tồn mới / tồn mới. Lưu 8 số lẻ, làm tròn half-up khi cần; hiển thị VND tròn đồng. Khi tồn về 0 thì giá trị tồn về đúng 0.
- Xác nhận/hủy, idempotency và ghi movement nằm trong một `DB::transaction`; khóa phiếu và sản phẩm theo thứ tự UUID tăng dần bằng `lockForUpdate`. Tồn không âm.
- Hủy phiếu đã xác nhận bằng movement đảo (lưu người hủy và lý do), chỉ khi movement của phiếu là biến động cuối của từng sản phẩm và việc đảo không làm tồn âm. Không xóa cứng lịch sử.
- Idempotency key theo store và loại thao tác: cùng key và cùng payload thì trả kết quả cũ; cùng key khác payload thì từ chối.

## Tồn, điều chỉnh và kiểm kê

- Tồn chỉ thay đổi qua movement; không có thao tác sửa trực tiếp cột tồn. Mỗi movement có delta m²/giá trị và snapshot trước/sau, thứ tự theo `(store_id, product_id, sequence_no)`.
- **Điều chỉnh (3B-3):** loại opening/increase/decrease/damage, mỗi sản phẩm một dòng, lý do bắt buộc. `opening` chỉ khi sản phẩm chưa có movement. Tăng dùng giá nhập tay hoặc bình quân hiện tại; chưa có bình quân thì bắt nhập giá; giá 0 cần owner xác nhận rõ. Giảm dùng giá bình quân chính xác (giá trị tồn / tồn), half-up 8 số lẻ; xuất hết thì lấy đúng toàn bộ giá trị tồn.
- **Kiểm kê (3B-4):** owner tạo phiên, chụp snapshot, nhập số đếm, duyệt. Nếu sản phẩm có movement sau snapshot (drift) thì chặn duyệt và phải mở lại/đếm lại. Chênh tuyệt đối `< 0.0001 m²` không tạo movement và không làm tròn sổ; vẫn ghi event đánh giá chênh lệch.
- Điều chỉnh và duyệt kiểm kê đều dùng khóa sản phẩm và idempotency chung với nhập hàng (service ledger dùng chung, cùng thứ tự khóa).

## Schema và migration

- Bảng 3A: `purchase_receipts`, `purchase_receipt_lines`, `inventory_operations`, `stock_movements` (UUID PK, FK kép `(store_id, id)`).
- Bảng 3B (`000005`): `inventory_counts`, `inventory_count_lines`, `inventory_count_events`, `stock_adjustments`, `stock_adjustment_lines`; `inventory_operations` và `stock_movements` nới nguồn (`receipt_id`, `purchase_line_id` cho phép NULL, thêm `adjustment_id`, `inventory_count_id`, `adjustment_line_id`).
- Kiểu số: `quantity NUMERIC(18,4)`, `quantity_m2 NUMERIC(32,16)`, giá/bình quân `NUMERIC(28,8)`, giá trị `NUMERIC(32,8)`. PostgreSQL có thể làm tròn khi ép kiểu nên app phải kiểm tra trước khi ghi.
- Không có `DROP` hay rollback phá hủy; khắc phục bằng migration mới sau khi owner duyệt.
- Trigger `000003`/`000005` chặn sửa/xóa movement và chứng từ đã chốt; không thay thế kiểm tra trong service.

## Thứ tự thực hiện

1. Nhà cung cấp (`/nha-cung-cap`) và phiếu nhập (`/phieu-nhap`) — đã làm (3A). Còn việc nhỏ: sửa khóa nhà cung cấp khi xác nhận phiếu.
2. 3B-3 điều chỉnh tồn (`/dieu-chinh-kho`).
3. 3B-4 kiểm kê (`/kiem-ke`).
4. 3B-5/6 báo cáo tồn, lịch sử biến động, nhập hàng theo NCC, CSV (tối đa 5.000 dòng, chống formula injection).
5. Mỗi task: test → `npm run build` → Git commit → thử tay với dữ liệu TEST → báo cáo ngắn, chờ owner báo "tiếp".

## Hoãn lại (không làm khi chỉ một owner dùng local)

- Quyền staff và ẩn giá vốn theo vai trò; kiểm tra projection/HTML/JSON/log cho staff.
- Retry deadlock, kiểm thử khóa/đồng thời trên PostgreSQL, môi trường test PostgreSQL cô lập.
- Test RLS allow/deny nâng cao, kiểm tra role BYPASSRLS.
- Công nợ và thanh toán nhà cung cấp (Phase sau); VAT/chi phí vận chuyển; quản lý theo lô.
