# Các phase

Thực hiện tuần tự. Trạng thái hợp lệ: `TODO`, `PLANNING`, `IN_PROGRESS`, `BLOCKED`, `REVIEW`, `DONE`. Chỉ đánh dấu `DONE` khi có bằng chứng test đã chạy.

**Phạm vi (cập nhật 16/11/2026):** một owner dùng, chạy local, DB Supabase. Không staff, không đa người dùng. Ưu tiên đơn giản và số liệu kho/tiền đáng tin. Các mục hardening dành cho nhiều người dùng nằm ở mục "Hoãn lại". Chưa tuyên bố production-ready.

| Phase | Trạng thái | Ghi chú |
|---|---|---|
| Foundation | REVIEW | `npm run build` thành công; đăng nhập thủ công bằng tài khoản Supabase thật đã được owner xác nhận. Xem "Tồn đọng Foundation". |
| Catalog | REVIEW | Test SQLite; migration catalog `Ran` theo owner. Xem "Tồn đọng Catalog". |
| Inventory 3A (nhập hàng) | REVIEW | Đã làm: nhà cung cấp, phiếu nhập, sổ kho, màn tồn; đã sửa khóa nhà cung cấp khi xác nhận (3A-V), test SQLite đạt. Còn owner thử tay luồng nhập kho với dữ liệu TEST; chưa kiểm chứng khóa PostgreSQL. |
| Inventory 3B (điều chỉnh, kiểm kê, báo cáo) | IN_PROGRESS | Migration `000005` đã `Ran` theo owner; schema chưa được kiểm tra chỉ-đọc sau khi chạy. Chưa có code ứng dụng cho 3B. |
| Sales & Payments | TODO | POS/bán hàng, thanh toán, công nợ khách và nhà cung cấp. Lập kế hoạch và owner duyệt trước khi code. |
| Printing & Reports | TODO | Phiếu A4 nội bộ, báo cáo doanh thu/lãi gộp, dashboard. |
| Hoàn thiện (thay "Hardening") | TODO | Sao lưu, dọn dẹp, README, kiểm tra cuối bằng dữ liệu TEST. |

## Kết quả kiểm tra gần nhất

- `php artisan test`: **63 passed, 0 failed (447 assertions)** — assistant chạy ngày 16/11/2026, SQLite `:memory:`/HTTP mock; bao gồm hồi quy 3A và 4 test mới cho 3B-1. Chạy riêng `php artisan test --filter=DraftTest`: **19 passed, 0 failed (223 assertions)**. Không chứng minh hành vi PostgreSQL (khóa, trigger, NUMERIC).
- `npm run build`: **thành công**, assistant chạy ngày 16/11/2026. Test JavaScript 11 passed theo kết quả đã ghi trước đó, không chạy lại trong task này.
- `migrate:status`: `000001`–`000005` đều `Ran` theo owner (`000004` batch 5). Không chạy lại, không reset DB.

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

- Project trước đó chưa là Git repo. Việc cần làm: tạo baseline, `.gitignore` đúng, bảo đảm `.env` không được stage; commit sau mỗi task.

## Phase 3 — Nhập hàng và tồn kho

Kế hoạch: `docs/PHASE3_PLAN.md` (nhập hàng), `docs/PHASE3B_PLAN.md` (điều chỉnh, kiểm kê, báo cáo).

- **3A:** migration `000002`–`000004` đã `Ran`. Giá bình quân hai phiếu đã kiểm bằng BCMath (10 m² × 100.000 và 10 m² × 120.000 = 110.000 ₫/m²), chưa xác minh trên PostgreSQL. Trigger `000004` cấp số phiếu `PN-YYYYMMDD-NNNN` (tối đa 9.999 số/ngày/cửa hàng).
- **3A-V (đã sửa code, chờ thử tay):** xác nhận khóa nhà cung cấp bằng `lockForUpdate`, sau đó khóa phiếu, operation và product theo UUID tăng dần trong cùng transaction ghi movement; kiểm tra active từ dòng NCC đã khóa. Đọc ID NCC trước khóa và đối chiếu lại sau khóa phiếu; nếu nháp đổi NCC giữa hai lần đọc thì từ chối để tải lại, không ghi movement. Giữ nguyên key/hash/replay 3A, kể cả replay xác nhận đã hoàn tất sau khi NCC bị vô hiệu hóa.
- **3B schema:** `000005` (5 bảng điều chỉnh/kiểm kê, mở rộng nguồn của `inventory_operations` và `stock_movements`) đã `Ran`. Cần kiểm tra chỉ-đọc: bảng, RLS, trigger, constraint.
- **Quyết định đã chốt:** dung sai kiểm kê `< 0.0001 m²` không tạo movement và không làm tròn sổ; giá 0 cần owner xác nhận; chốt kiểm kê chặn khi drift; CSV tối đa 5.000 dòng và chống formula injection.
- **Giao diện:** theo `.claude/skills/ui-ux-pro-max/SKILL.md` và `docs/UI_DESIGN_SYSTEM.md`; chưa xác minh bằng trình duyệt hoặc điện thoại.

## Phase 3B — Task tuần tự

Mỗi task kết thúc bằng: `php artisan test` xanh, `npm run build`, Git commit, owner thử tay với dữ liệu TEST.

| Task | Trạng thái | Tiêu chí chính |
|---|---|---|
| 3B-0 | TODO | Kiểm tra chỉ-đọc schema sau `000005` và Git baseline. |
| 3B-1 | REVIEW | Đã sửa 3A-V, thêm 4 test, toàn bộ 63 test đạt và build thành công; chờ owner thử tay luồng nhập kho. Chưa commit vì thư mục chưa là Git repo. |
| 3B-3 | TODO | Điều chỉnh tồn (opening/increase/decrease/damage), owner-only: giá 0 cần xác nhận, không âm, tồn đầu kỳ chỉ khi chưa có movement, giá vốn bình quân chính xác, về 0 thì giá trị về đúng 0, idempotency; tách ledger dùng chung; hồi quy 3A. |
| 3B-4 | TODO | Kiểm kê: snapshot, màn đếm không hiện tồn hệ thống, chặn duyệt khi drift, đếm lại có event, dung sai `< 0.0001 m²`, tạo điều chỉnh khi vượt dung sai. |
| 3B-5 | TODO | Báo cáo tồn, lịch sử biến động, nhập hàng theo nhà cung cấp (phiếu hủy hiển thị riêng, không vào tổng). |
| 3B-6 | TODO | Tích hợp, UI điện thoại, hồi quy toàn bộ. |
| 3B-7 | TODO | CSV cho các báo cáo: tối đa 5.000 dòng (quá thì báo, không cắt âm thầm), BOM UTF-8, chống formula injection. |

(3B-2 trước đây là "review migration `000005`"; đã hoàn thành về mặt chạy migration, phần xác minh gộp vào 3B-0.)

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

## Phase tiếp theo (dự kiến, chưa lập kế hoạch)

- **Sales & Payments:** đơn bán (quy đổi thùng/viên/m², snapshot giá vốn, chốt trừ kho idempotent, hủy bằng movement đảo), thanh toán một phần/nhiều lần, công nợ khách và nhà cung cấp.
- **Printing & Reports:** phiếu A4 nội bộ (không phải hóa đơn điện tử hợp pháp), doanh thu và lãi gộp, dashboard.
- **Hoàn thiện:** sao lưu và khôi phục, sửa test lỗi tồn đọng, README, kiểm tra cuối.

## Hoãn lại (không làm khi chỉ một owner dùng local)

- Quyền staff, ẩn giá vốn theo vai trò, kiểm tra projection/HTML/JSON/log cho staff.
- Retry deadlock, test đồng thời, môi trường test PostgreSQL cô lập, test RLS allow/deny nâng cao.
- Quản lý tồn theo lô; VAT và chi phí vận chuyển.
