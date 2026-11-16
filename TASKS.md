# Các phase

Thực hiện tuần tự. Trạng thái hợp lệ: `TODO`, `PLANNING`, `IN_PROGRESS`, `BLOCKED`, `REVIEW`, `DONE`. Chỉ đánh dấu `DONE` khi có bằng chứng test đã chạy.

**Phạm vi (cập nhật 16/11/2026):** một owner dùng, chạy local, DB Supabase. Không staff, không đa người dùng. Ưu tiên đơn giản và số liệu kho/tiền đáng tin. Các mục hardening dành cho nhiều người dùng nằm ở mục "Hoãn lại". Chưa tuyên bố production-ready.

| Phase | Trạng thái | Ghi chú |
|---|---|---|
| Foundation | REVIEW | `npm run build` thành công; đăng nhập thủ công bằng tài khoản Supabase thật đã được owner xác nhận. Xem "Tồn đọng Foundation". |
| Catalog | REVIEW | Test SQLite; migration catalog `Ran` theo owner. Xem "Tồn đọng Catalog". |
| Inventory 3A (nhập hàng) | REVIEW | Đã làm: nhà cung cấp, phiếu nhập, sổ kho, màn tồn; đã sửa khóa nhà cung cấp khi xác nhận (3A-V), test SQLite đạt. Còn owner thử tay luồng nhập kho với dữ liệu TEST; chưa kiểm chứng khóa PostgreSQL. |
| Inventory 3B (điều chỉnh, kiểm kê, báo cáo) | IN_PROGRESS | Migration `000005` đã `Ran` và schema đã kiểm tra chỉ-đọc trên PostgreSQL 17.11 (3B-0). 3B-3 đã có điều chỉnh và ledger dùng chung, test đạt; chờ owner thử tay. Kiểm kê/báo cáo chưa triển khai. |
| Sales & Payments | TODO | POS/bán hàng, thanh toán, công nợ khách và nhà cung cấp. Lập kế hoạch và owner duyệt trước khi code. |
| Printing & Reports | TODO | Phiếu A4 nội bộ, báo cáo doanh thu/lãi gộp, dashboard. |
| Hoàn thiện (thay "Hardening") | TODO | Sao lưu, dọn dẹp, README, kiểm tra cuối bằng dữ liệu TEST. |

## Kết quả kiểm tra gần nhất

- `php artisan test`: **79 passed, 0 failed (718 assertions)** — chạy lại trong task 3B-0 ngày 16/11/2026, SQLite `:memory:`/HTTP mock. Không thêm logic tiền/kho hoặc test mới; toàn bộ hồi quy đạt. Không chứng minh hành vi ghi NUMERIC/khóa/trigger PostgreSQL.
- `npm run build`: **thành công** trong task 3B-0. Không sửa PHP nên không có PHP mới để lint. Test JavaScript 11 passed theo kết quả trước đó, chưa chạy lại trong task này.
- Migration history: assistant đã SELECT chỉ-đọc trên PostgreSQL 17.11; đủ 6 bản ghi migration, `000004` batch 5, `000005` batch 6. Đủ 5 bảng mới, RLS/quyền/constraint/index/trigger đã đối chiếu metadata. Chi tiết: `docs/PHASE3B_SCHEMA_VERIFICATION.md`. Không chạy migrate, không reset hoặc ghi dữ liệu DB thật.

## Tồn đọng Foundation

- RLS thực tế chưa xác minh.
- Refresh token thật và phân quyền chéo store chưa xác minh (ít quan trọng khi chỉ một owner).
- TLS/CA hiệu lực chưa xác minh.
- `.env.example` chưa cập nhật.

## Tồn đọng Catalog

- Chưa xác minh Storage: bucket `product-images`, policy, thao tác upload/xem/xóa ảnh thực tế. Chỉ cập nhật theo kết quả thử thực tế do owner báo.
- Test `CatalogTest > post max size error is reported before upload` từng nhận 302 thay vì 413; lần chạy toàn bộ test ngày 16/11/2026 đã đạt. Chưa thử upload vượt `post_max_size` thực tế.
- Chưa thử modal tạo nhóm/thương hiệu trên trình duyệt thật; chưa thử component nhập tiền trên điện thoại.
- Chưa có retry bền vững giữa Storage và PostgreSQL (log đối soát best-effort).

## Git và môi trường

- Git hiện có baseline `00b5ef0` (`Baseline: Foundation, Catalog, Inventory 3A`), đã quan sát trong task 3B-3; assistant không tự khởi tạo repo. Commit task chỉ stage danh sách file liên quan, không stage `.env` hoặc migration.

## Phase 3 — Nhập hàng và tồn kho

Kế hoạch: `docs/PHASE3_PLAN.md` (nhập hàng), `docs/PHASE3B_PLAN.md` (điều chỉnh, kiểm kê, báo cáo).

- **3A:** migration `000002`–`000004` đã `Ran`. Giá bình quân hai phiếu đã kiểm bằng BCMath (10 m² × 100.000 và 10 m² × 120.000 = 110.000 ₫/m²), chưa xác minh trên PostgreSQL. Trigger `000004` cấp số phiếu `PN-YYYYMMDD-NNNN` (tối đa 9.999 số/ngày/cửa hàng).
- **3A-V (đã sửa code, chờ thử tay):** xác nhận khóa nhà cung cấp bằng `lockForUpdate`, sau đó khóa phiếu, operation và product theo UUID tăng dần trong cùng transaction ghi movement; kiểm tra active từ dòng NCC đã khóa. Đọc ID NCC trước khóa và đối chiếu lại sau khóa phiếu; nếu nháp đổi NCC giữa hai lần đọc thì từ chối để tải lại, không ghi movement. Giữ nguyên key/hash/replay 3A, kể cả replay xác nhận đã hoàn tất sau khi NCC bị vô hiệu hóa.
- **3B schema:** `000005` (5 bảng điều chỉnh/kiểm kê, mở rộng nguồn của `inventory_operations` và `stock_movements`) đã `Ran`, batch 6. 3B-0 đã kiểm tra chỉ-đọc metadata thật: bảng, kiểu cột, RLS/quyền, trigger/function, constraint/index; chưa thử hành vi ghi/khóa PostgreSQL.
- **Quyết định đã chốt:** dung sai kiểm kê `< 0.0001 m²` không tạo movement và không làm tròn sổ; giá 0 cần owner xác nhận; chốt kiểm kê chặn khi drift; CSV tối đa 5.000 dòng và chống formula injection.
- **Giao diện:** theo `.claude/skills/ui-ux-pro-max/SKILL.md` và `docs/UI_DESIGN_SYSTEM.md`; chưa xác minh bằng trình duyệt hoặc điện thoại.

## Phase 3B — Task tuần tự

Mỗi task kết thúc bằng: `php artisan test` xanh, `npm run build`, Git commit, owner thử tay với dữ liệu TEST.

| Task | Trạng thái | Tiêu chí chính |
|---|---|---|
| 3B-0 | DONE | Đã kiểm tra chỉ-đọc PostgreSQL 17.11: 5 bảng mới, 83 constraint validated, 45 index valid/ready trên 7 bảng, 14 trigger bật, RLS và quyền bảng/cột; Git baseline sạch. 79 test/718 assertions đạt, build thành công. Xem `docs/PHASE3B_SCHEMA_VERIFICATION.md`. Không nghiệm thu hành vi ghi thật. |
| 3B-1 | REVIEW | Đã sửa 3A-V, thêm 4 test, toàn bộ 63 test đạt và build thành công; chờ owner thử tay luồng nhập kho. Chưa commit vì thư mục chưa là Git repo. |
| 3B-3 | REVIEW | Đã có opening/increase/decrease/damage owner-only, nháp/chốt/hủy nháp, idempotency, ledger dùng chung; 79 test đạt (718 assertions), build/lint đạt. Chờ owner thử tay TEST; PostgreSQL chưa xác minh. |
| 3B-4 | TODO | Ledger dùng chung đã có từ 3B-3; chưa triển khai kiểm kê. Snapshot, màn đếm không hiện tồn hệ thống, chặn duyệt khi drift, đếm lại có event, dung sai `< 0.0001 m²`, tạo điều chỉnh khi vượt dung sai. |
| 3B-5 | TODO | Báo cáo tồn, lịch sử biến động, nhập hàng theo nhà cung cấp (phiếu hủy hiển thị riêng, không vào tổng). |
| 3B-6 | TODO | Tích hợp, UI điện thoại, hồi quy toàn bộ. |
| 3B-7 | TODO | CSV cho các báo cáo: tối đa 5.000 dòng (quá thì báo, không cắt âm thầm), BOM UTF-8, chống formula injection. |

(3B-2 trước đây là "review migration `000005`"; đã hoàn thành về mặt chạy migration, phần xác minh gộp vào 3B-0.)

## 3B-0 — Xác minh schema (DONE, 16/11/2026)

- Tạo `docs/sql/verify-phase3b-schema.sql` và báo cáo `docs/PHASE3B_SCHEMA_VERIFICATION.md`; cập nhật tiến độ. Không sửa code ứng dụng, migration hoặc `.env`.
- Thực hiện SELECT metadata và migration history trong transaction `REPEATABLE READ READ ONLY`, timeout 15 giây/statement, kết thúc `ROLLBACK`. Không đọc/ghi dữ liệu nghiệp vụ, không gọi thử trigger bằng ghi dữ liệu.
- Chưa phát hiện sai khác trong phạm vi kiểm tra; không cần migration khắc phục. Kết quả này giải quyết phần schema metadata còn mở trong ghi chú 3B-3 bên dưới, không thay kết quả thử tay owner.
- Hồi quy: `php artisan test` 79 passed / 0 failed (718 assertions); `npm run build` thành công. Không thêm test tiền/kho vì không đổi logic.
- Owner kiểm tra lại bằng 4 bước chỉ-đọc trong báo cáo; không cần tạo dữ liệu TEST cho task metadata. Thử tay điều chỉnh vẫn theo 5 bước TEST 3B-3 bên dưới.

## 3B-1 — Kết quả và kiểm tra tay chờ owner

- File sửa: `app/Services/Inventory/Inventory.php`, `tests/Feature/Inventory/DraftTest.php`, `TASKS.md`. Đã đọc `Purchases.php`; ledger hiện vẫn là `Inventory::last()`/`movement()`, chưa tách ledger trong task này.
- Test mới: NCC inactive từ chối và rollback cả operation/movement; NCC active xác nhận hai dòng, kiểm tra thứ tự gọi khóa và transaction; replay/hash cũ và hủy vẫn đúng sau khi NCC inactive; mô phỏng nháp đổi NCC trước khóa phiếu thì từ chối. Marker SQL trong test SQLite chỉ chứng minh lời gọi `lockForUpdate`, không mô phỏng khóa PostgreSQL thật.
- Không tạo/sửa migration, không chạy migrate, không sửa `.env`, không truy cập/ghi DB thật. `git status --short` báo `fatal: not a git repository`; không tự khởi tạo repo hoặc tạo commit. Build đã tạo lại artifact trong `public/build`.
- Chưa xác minh: thử tay trình duyệt và khóa/đồng thời/trigger/NUMERIC PostgreSQL. Không đánh dấu task DONE trước khi owner thử tay.

**Bốn bước owner thử tay (chưa thực hiện):**

1. Tạo NCC `TEST-NCC-3B1` đang hoạt động. Dùng hai sản phẩm TEST riêng đang active; ghi lại tồn, giá trị tồn và giá bình quân trước thử. Ví dụ dưới đây dành cho hai sản phẩm TEST chưa từng có movement.
2. Tạo một phiếu nhập nháp cho NCC trên: `TEST-A`, 10 m², đơn giá 100,000 ₫/m²; `TEST-B`, 5 m², đơn giá 120,000 ₫/m². Tổng dự kiến 1,600,000 ₫; nháp không đổi tồn.
3. Xác nhận phiếu một lần. Với tồn đầu bằng 0: A có 10 m², giá trị 1,000,000 ₫, bình quân 100,000 ₫/m²; B có 5 m², giá trị 600,000 ₫, bình quân 120,000 ₫/m². Nếu dùng sản phẩm có tồn trước, đối chiếu `(giá trị trước + giá trị nhập) / (tồn trước + lượng nhập)` thay vì các bình quân ví dụ. Kiểm tra lịch sử có hai movement nhập, không nhập thêm giao dịch cho hai sản phẩm trước bước 4.
4. Hủy phiếu với lý do `Kiểm tra TEST 3B-1`. Kiểm tra hai movement đảo và tồn/giá trị/bình quân trở về đúng mức trước thử (đều 0 nếu hai sản phẩm mới), phiếu chuyển đã hủy và lịch sử nhập vẫn còn. Không xóa cứng lịch sử TEST.

## 3B-3 — Điều chỉnh tồn (REVIEW)

- Backend: `app/Services/Inventory/Ledger.php`, `Adjustments.php`; `Inventory.php` dùng lại ledger, không đổi hash/replay/công thức purchase. Routes `/dieu-chinh-kho`, `AdjustmentController`, các request `AdjustmentRequest`, `AdjustmentLineRequest`, `AdjustmentActionRequest`. `bootstrap/app.php` bỏ trim số giá vốn/số lượng mới để không hợp thức hóa input whitespace.
- UI: `adjustments.blade.php`, `adjustment-form.blade.php`, `adjustment-show.blade.php`, navigation app-shell; lịch sử nhận adjustment_in/out và màn tồn hiển thị 4 lẻ, cảnh báo tồn dưới 0.0001 không coi còn hàng. Không làm kiểm kê/CSV/báo cáo mới.
- Quy tắc: số lượng thủ công tối đa 4 lẻ, giá 8 lẻ; opening chỉ trước mọi movement; tăng thiếu bình quân cần giá tay, giá hiệu lực 0 cần xác nhận; giảm theo `value_before × quantity / quantity_before` (tích đủ 24 lẻ, chia 9 lẻ rồi half-up 8), xuất hết lấy hết phần dư, không âm/overflow.
- Chốt một transaction, khóa header → operation → product UUID; baseline SHA-256 canonical của header/dòng giúp chặn form cũ, request hash có actor/action/baseline. Replay cùng key không ghi lại; khác payload hoặc key mới trên phiếu đã chốt bị từ chối. Dòng fallback giữ unit_cost NULL để hash không đổi, giá trị/giá vốn thực tế nằm trong movement.
- Hủy chỉ dành cho nháp, không tạo movement. Schema 000005 không có operation_type hủy adjustment; không giả làm operation xác nhận. Dùng key xác định theo store/phiếu/actor/action và kết quả bền vững `cancelled_by/cancellation_reason` dưới khóa header: cùng key/cùng lý do trả kết quả cũ, đổi lý do từ chối, không sửa lại timestamp. Phiếu đã chốt chỉ đọc, sửa sai bằng phiếu mới.
- Test: `tests/Feature/Inventory/AdjustmentTest.php`, `tests/Unit/LedgerTest.php`. Bao phủ giá 0/thiếu giá, bốn loại điều chỉnh, precision/overflow, rollback nhiều dòng, replay/conflict, immutable, source/product/sequence, tỷ lệ/half-up/phần dư về 0, marker thứ tự khóa và hồi quy purchase → adjustment → chặn hủy purchase, adjustment → purchase → đảo về số dư trước. SQLite/mock không chứng minh constraint/trigger/RLS/NUMERIC PostgreSQL.
- Không tạo/sửa/chạy migration, không sửa `.env`, không ghi DB thật. Build tạo lại `public/build` (artifact bị Git ignore). UI mới chỉ render qua feature test, chưa thử trình duyệt/điện thoại. 3B-0/schema thật và thử tay owner vẫn chưa hoàn tất; không tuyên bố production-ready.

**Owner thử tay với dữ liệu TEST (assistant chưa thực hiện):**

1. Chọn sản phẩm mới `TEST-3B3` đang active và chưa từng có movement. Vào Điều chỉnh kho, tạo `Tồn đầu kỳ`, lý do `TEST 3B-3`; thêm 10 m² giá 100,000 ₫/m². Khi còn nháp, tồn không đổi; chốt thì tồn 10 m², giá trị 1,000,000 ₫, bình quân 100,000 ₫/m².
2. Tạo phiếu tăng 10 m² giá 120,000 ₫/m². Chốt: tồn 20 m², giá trị 2,200,000 ₫, bình quân 110,000 ₫/m². Kiểm tra lịch sử có hai movement tăng, đúng sản phẩm/lý do; không thể sửa hoặc hủy phiếu đã chốt.
3. Tạo giảm 5 m² (không nhập giá). Chốt: còn 15 m², giá trị 1,650,000 ₫; tạo hư hỏng 15 m² rồi chốt: tồn, giá trị và bình quân đều 0. Thử giảm thêm phải bị từ chối, thử opening lại cũng bị từ chối vì đã có lịch sử.
4. Tạo nháp tăng cho TEST-3B3: bỏ trống giá thì chốt bị từ chối vì tồn 0; nhập giá 0 mà không tích xác nhận thì bị từ chối; tích xác nhận và lưu dòng rồi chốt được với giá trị 0. Tải lại/gửi lại thao tác không nhân đôi movement.
5. Tạo nháp khác, thêm dòng rồi hủy kèm lý do TEST. Kiểm tra phiếu đã hủy, tồn không đổi; giữ lịch sử TEST, không xóa cứng. Báo kết quả thử tay trước khi chuyển task.

## Phase tiếp theo (dự kiến, chưa lập kế hoạch)

- **Sales & Payments:** đơn bán (quy đổi thùng/viên/m², snapshot giá vốn, chốt trừ kho idempotent, hủy bằng movement đảo), thanh toán một phần/nhiều lần, công nợ khách và nhà cung cấp.
- **Printing & Reports:** phiếu A4 nội bộ (không phải hóa đơn điện tử hợp pháp), doanh thu và lãi gộp, dashboard.
- **Hoàn thiện:** sao lưu và khôi phục, sửa test lỗi tồn đọng, README, kiểm tra cuối.

## Hoãn lại (không làm khi chỉ một owner dùng local)

- Quyền staff, ẩn giá vốn theo vai trò, kiểm tra projection/HTML/JSON/log cho staff.
- Retry deadlock, test đồng thời, môi trường test PostgreSQL cô lập, test RLS allow/deny nâng cao.
- Quản lý tồn theo lô; VAT và chi phí vận chuyển.
