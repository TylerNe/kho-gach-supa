# Phase 3B — Kế hoạch điều chỉnh, kiểm kê và báo cáo

> **CẬP NHẬT 16/11/2026:** migration `000005` đã Ran (batch 6); assistant đã xác minh metadata chỉ-đọc trên PostgreSQL 17.11 trong task 3B-0. Điều chỉnh 3B-3 đã triển khai, đang REVIEW chờ owner thử tay; kiểm kê/báo cáo chưa triển khai. Xem [tiến độ](../TASKS.md) và [báo cáo schema](PHASE3B_SCHEMA_VERIFICATION.md). Các nhãn “bản nháp/chưa chạy/chờ duyệt” và nội dung migration bên dưới là bối cảnh thiết kế ban đầu, không phải trạng thái thực thi hiện tại. Không chạy lại migration; chưa chứng minh hành vi ghi/khóa PostgreSQL, không tuyên bố production-ready.

> **Bối cảnh lúc lập kế hoạch:** PLANNING / BẢN NHÁP CHỜ REVIEW KỸ THUẬT. Owner đã chốt các quyết định nghiệp vụ ngày 14/11/2026; ở bước lập kế hoạch không tạo/chạy migration, sửa code ứng dụng hoặc ghi database thật.

## 1. Cơ sở và điều kiện trước khi triển khai

- Phạm vi: điều chỉnh tồn, kiểm kê, báo cáo. Không làm công nợ NCC, VAT, POS, bán hàng/chốt giá vốn, quản lý tồn theo lô.
- Owner báo đã chạy preflight SELECT trên DB thật: tên constraint/index và kiểu cột của `stock_movements`, `inventory_operations` khớp bản nháp 000005; `quantity_*_m2` là `numeric(32,16)`, `value_*` là `numeric(32,8)`, `average_cost_*` là `numeric(28,8)`. Owner cũng báo `migrate:status`: cả 5 migration đều `Ran`, 000004 thuộc batch 5. Đây là **kết quả do owner cung cấp**; assistant không chạy lại truy vấn/trạng thái trong lượt này. Kết quả không chứng minh bản nháp 000005 đã được duyệt, chạy hoặc kiểm thử hành vi/đồng thời PostgreSQL.
- 3A-V và 3A-M cần được giải quyết và owner duyệt trước khi thực hiện 3B. Rủi ro 3A còn mở gồm đua xác nhận với vô hiệu hóa supplier, khóa/đồng thời/NUMERIC/RLS/trigger PostgreSQL và UI thực tế chưa xác minh.
- Tồn và giá trị phát sinh **chỉ** qua `stock_movements`; lấy store từ profile phía server, Gate/Policy và lọc `store_id` ở mọi truy vấn. Kết nối Laravel pgsql có thể bypass RLS: không coi RLS là thay thế authorization. Actor FK tới `profiles.id` chưa bảo đảm cùng store; service phải kiểm tra profile active, store và role trong từng thao tác.
- Số là chuỗi decimal/BCMath, không float; locale `Asia/Ho_Chi_Minh`, ngày `DD/MM/YYYY`, tiền `100,000 ₫`. Mã và nội dung migration trong tài liệu là **đề xuất có giả định**, không tạo file migration thật.

## 2. Điều chỉnh tồn — owner

### 2.1 Phạm vi và chứng từ

Owner tạo/chốt phiếu loại `opening` (tồn đầu kỳ), `increase`, `decrease`, `damage`; mọi phiếu bắt buộc lý do có chữ, mỗi sản phẩm một dòng. Nháp không tạo movement. Chỉ owner tạo, sửa, chốt hoặc hủy nháp; staff không được gọi các endpoint hoặc service này. Phiếu đã chốt không sửa/xóa/hủy cứng; nếu cần sửa sai thì tạo phiếu điều chỉnh mới có lý do. Việc có cho phép đảo phiếu điều chỉnh theo quy tắc movement cuối là quyết định tương lai, **không** âm thầm áp dụng quy tắc hủy phiếu nhập cho adjustment.

Nhập thủ công theo m²: số lượng > 0, tối đa 4 chữ số thập phân; giá nhập tay không âm, tối đa 8. `stock_adjustment_lines.quantity_m2` dự thảo dùng `NUMERIC(32,16)` vì dòng sinh từ kiểm kê có thể chênh lẻ đến 16 số. Service phải phân biệt nguồn: đầu vào người dùng vẫn giới hạn 4 chữ số, kiểm tra độ rộng/overflow trước khi ghi; không dựa vào PostgreSQL ép kiểu để làm tròn.

### 2.2 Giá vốn và làm tròn — quyết định đã chốt

- **Tăng/đầu kỳ:** nếu owner nhập giá theo m², `value_delta = round_half_up(quantity × unit_cost, 8)`; nếu không nhập, dùng giá bình quân hiện tại. Khi chưa có giá bình quân (bao gồm tồn trước bằng 0), bắt buộc nhập giá tay. Giá 0 chỉ được dùng khi owner tích xác nhận rõ ràng, kể cả khi giá 0 được suy ra từ bình quân hiện tại; không dùng `0` làm sentinel cho thiếu giá. `zero_cost_confirmed` trên dòng là bằng chứng ý định, còn actor/thời điểm chốt lấy từ header; service phải xác thực checkbox ở thời điểm chốt.
- **Giảm/hư hỏng:** theo bình quân hiện tại, tính giá trị giảm từ tỷ lệ **chính xác** `value_before / quantity_before` với đủ chữ số trung gian, làm tròn half-up 8 số, không tính ngược từ bình quân đã làm tròn 8 số. Khi xuất hết lượng, lấy đúng toàn bộ `value_before` để `value_after = average_cost_after = 0`. Với xuất một phần, chặn/kiểm soát kết quả vượt `value_before`; không để tồn hoặc giá trị âm. Sau thay đổi: `quantity_after = quantity_before + quantity_delta`, `value_after = value_before + value_delta`; nếu lượng sau > 0 thì bình quân sau là `round_half_up(value_after / quantity_after, 8)`.
- Ví dụ phần dư: tồn 3 m², giá trị 1 ₫; giảm 1 m² theo tỷ lệ chính xác trừ 0.33333333 ₫, còn 0.66666667 ₫; lần giảm hết cuối cùng trừ đúng phần còn lại. Không khẳng định đây là quy tắc đã chạy trong 3A.
- `opening` chỉ được chốt khi product chưa từng có movement; sau đó dùng tăng/giảm. Phải kiểm tra sau khi khóa product, không dựa vào giá trị tồn bằng 0. Tồn ứng dụng bằng 0 khi chưa có movement **không** là xác nhận tồn vật lý.

### 2.3 Transaction, khóa và idempotency

Chốt một phiếu trong một `DB::transaction`: Gate owner + kiểm tra store; khóa header; tạo/khóa `inventory_operations` với unique `(store_id, operation_type, idempotency_key)` và hash payload canonical; hash gồm nguồn, actor, action, lý do, các decimal đã chuẩn hóa và phiên bản/baseline nếu có. Cùng key/cùng payload trả kết quả cũ, khác payload từ chối. Đề xuất kết quả replay ổn định là ID chứng từ nguồn, trạng thái hoàn tất và ID movement, tra theo operation/source đã đóng và bất biến; không trả số dư hiện tại như thể là kết quả cũ. Khóa tất cả product theo UUID tăng dần, kể cả product chưa có movement. Sau khóa, đọc movement cuối theo `(store_id, product_id, sequence_no)`, xác thực status/product active/nguồn/các dòng, tính bằng decimal, ghi movement tuần tự rồi hoàn tất operation/chứng từ cùng transaction. Chặn tồn âm, lỗi bất kỳ rollback toàn bộ. Retry khi deadlock chỉ thực hiện ngoài transaction với cùng idempotency key và giới hạn lần; không nuốt lỗi constraint không liên quan.

Các loại adjustment sau đây dùng movement `adjustment_in` hoặc `adjustment_out`; loại nghiệp vụ và lý do nằm ở chứng từ. Không sửa/xóa movement cũ. Kế hoạch cần bao phủ race giữa adjustment, purchase confirmation/cancellation và stocktake approval; mọi đường ghi phải dùng cùng thứ tự khóa product.

## 3. Kiểm kê

### 3.1 Luồng và snapshot

Trạng thái `draft → submitted → approved`; `draft/submitted → cancelled`; owner có thể đưa `submitted → draft` để đếm lại. Staff/owner nhập số đếm khi draft; chỉ owner mở phiên, mở lại, duyệt hoặc hủy. Không xóa cứng dữ liệu đã phát sinh. Mọi lần mở lại, làm mới snapshot và đếm lại đều ghi sự kiện append-only `inventory_count_events` trong cùng transaction: ai, khi nào, lý do, phiên/dòng liên quan và trước/sau khi phù hợp.

Lúc bắt đầu, trong transaction khóa tập product dự kiến theo UUID và đọc movement cuối; lưu `snapshot_sequence_no` (0 nếu chưa có movement), `snapshot_quantity_m2` và thời điểm theo từng dòng. Đây là ảnh chụp **sổ**, không phải bằng chứng đếm thực. Số đếm thực >= 0, đầu vào tối đa 4 số lẻ; phân biệt `NULL` chưa đếm và `0` đã đếm. Staff không chỉnh snapshot.

Duyệt: khóa phiên và product cùng thứ tự; kiểm tra đủ dòng, quyền, store và `current_sequence_no = snapshot_sequence_no` sau khóa. **Chặn toàn bộ lần duyệt nếu bất kỳ dòng thay đổi**; không chốt một phần hay dùng snapshot cũ cộng trừ ngầm. Owner mở lại kèm lý do; trong transaction khóa product bị ảnh hưởng, lưu sự kiện `snapshot_refreshed` có snapshot/sequence trước–sau, cập nhật snapshot và đặt `recount_required = true` chỉ cho các dòng stale. Số đếm cũ được lưu trong lịch sử; dòng bị ảnh hưởng bắt buộc được đếm lại, kèm lý do và sự kiện `recounted` trước khi xóa cờ. Các dòng không stale giữ nguyên. Khi duyệt lại vẫn so sequence của **mọi** dòng; nếu có movement mới lại chặn toàn phiên. Service và quyền DB phải bảo đảm cập nhật snapshot/flag và ghi event cùng transaction; không dựa vào giao diện.

Khi không drift, tính **nguyên trạng** `delta = counted_m2 - snapshot_quantity_m2` bằng decimal 16 chữ số lẻ. Nếu `abs(delta) < 0.0001 m²`, coi là không chênh để duyệt, không ghi movement và **không sửa/làm tròn tồn sổ**; nếu `abs(delta) >= 0.0001 m²`, tạo adjustment/movement đúng delta đầy đủ 16 lẻ. `0.0001` và `-0.0001` không nằm trong dung sai. Mỗi dòng được ghi event `variance_evaluated` bất biến chứa delta chính xác và kết quả `unchanged`, `within_tolerance` hoặc `adjusted`, kể cả không tạo movement. Ví dụ sổ 10.0000900000000000, đếm 10.0000: delta -0.0000900000000000 được ghi vào audit, duyệt không movement, sổ vẫn 10.0000900000000000. Chặn tồn âm và rollback toàn bộ khi bất kỳ dòng lỗi.

Idempotency `stocktake_approve`: cùng key/hash trả kết quả cũ; một session không thể duyệt hai lần bằng key khác để nhân đôi, kiểm tra state dưới khóa. Nếu phát sinh adjustment, một chứng từ `count` tham chiếu session; movement tham chiếu dòng adjustment, operation tham chiếu session. Service phải đối chiếu nguồn cùng session/product/store, vì FK đơn thuần không chứng minh quan hệ này.

Thứ tự đề xuất trong **một transaction**: khóa phiên, tạo/khóa operation `stocktake_approve` ở trạng thái xử lý, khóa product theo UUID và kiểm tra drift; nếu hợp lệ, tạo header adjustment `count` trạng thái `draft`, tạo các dòng chênh ngoài dung sai, ghi movement, chuyển adjustment sang `confirmed`, phiên sang `approved`, rồi operation sang hoàn tất. Toàn bộ commit cùng lúc; lỗi bất kỳ rollback, không có header đã chốt tồn tại độc lập với movement. Nếu không có dòng ngoài dung sai thì không tạo adjustment hay movement; vẫn ghi event chênh và hoàn tất phiên/operation. Nếu drift, rollback lần duyệt; việc mở lại, refresh snapshot và đếm lại có audit thực hiện theo luồng riêng nêu trên.

### 3.2 Quyết định về màn đếm

**Màn nhập số đếm không hiển thị tồn hệ thống/snapshot hoặc chênh** cho người nhập; response dùng cho màn này cũng không trả các trường đó. Các màn khác, kể cả màn tồn hiện tại của staff, không thay đổi theo quyết định owner. Vì vậy đây là **ẩn tồn trên màn đếm**, không phải kiểm kê mù toàn hệ thống: staff vẫn có thể xem số lượng ở nơi khác. Owner được xem snapshot/chênh và thông tin drift tại màn duyệt có phân quyền. Giá vốn/giá trị vẫn chỉ owner; phải kiểm tra projection, HTML, JSON, export và log thay vì chỉ ẩn CSS.

### 3.3 Độ chính xác m² của 3A và khuyến nghị

Theo code hiện tại, **không làm tròn m² về 4 chữ số lẻ khi xác nhận phiếu nhập**. `purchase_receipt_lines.quantity` nhập tối đa 4 lẻ, nhưng `quantity_m2` và các cột lượng của `stock_movements` là `NUMERIC(32,16)` (`database/migrations/2026_11_12_000002_create_purchase_inventory_tables.php:58`, `:62`, `:111`). `Inventory::confirm()` tính lại theo hệ số sản phẩm và lưu kết quả (`app/Services/Inventory/Inventory.php:48`–`:59`); `Decimal::area()` nhân trung gian 12 lẻ, kết quả thùng 16 lẻ và `fit` kiểm tra/lưu theo scale 16 (`app/Services/Inventory/Decimal.php:21`, `:44`). Ví dụ BCMath: `0.0001 thùng × 0.12345678 m²/viên × 1.0001 viên/thùng = 0.0000123469125678 m²`. Đơn vị m² nhập trực tiếp vẫn bị giới hạn 4 lẻ; viên có thể tới 12 lẻ, thùng tới 16. Đây là kết luận từ code/schema và ví dụ BCMath, **chưa kiểm chứng giao dịch trên PostgreSQL thật**.

**Khuyến nghị:** không chuẩn hóa/làm tròn sổ 3A xuống 4 lẻ. Làm vậy sẽ thay đổi lượng thực tế đã ghi, gây chênh cộng dồn và có thể phá đối soát/đảo movement bất biến. Giữ đầy đủ 16 lẻ trong tính toán, lưu trữ, đối soát và audit; chỉ dùng ngưỡng kiểm kê `< 0.0001 m²` như quyết định ở trên, không làm tròn sổ. Nếu về sau muốn chuẩn hóa đơn vị thì lập thiết kế/migration điều chỉnh riêng và owner duyệt, không sửa code 3A trong bước này.

## 4. Báo cáo và giao diện

- **Tồn:** sản phẩm, nhóm, thương hiệu, tồn m², cảnh báo dưới `minimum_stock`; owner thêm bình quân và giá trị tồn. Hiển thị số tồn cố định 4 chữ số lẻ; với cảnh báo trạng thái còn hàng, tồn thực tế không âm `< 0.0001 m²` được coi là không còn hàng, kể cả khi số hiển thị làm tròn thành `0.0001`. So sánh bằng decimal chính xác trước khi định dạng; mức bằng `0.0001` vẫn được coi là còn hàng. Cảnh báo dưới mức tối thiểu vẫn so sánh theo tồn sổ chính xác, không thay đổi phép tính hay dữ liệu sổ; không dùng quy tắc hiển thị để cho phép xuất vượt tồn. Phân trang 25, filter sản phẩm/nhóm/thương hiệu/trạng thái, luôn lấy store từ profile server, sắp ổn định. Bản đầu chỉ báo cáo **tồn hiện tại**, không có as-of lịch sử.
- **Nhập hàng theo NCC:** chỉ owner được truy cập báo cáo, API, query và export; filter NCC và khoảng ngày. Phiếu đã hủy hiển thị riêng với trạng thái rõ ràng, không cộng số lượng hoặc giá trị vào tổng nhập; tổng chỉ tính phiếu `confirmed` chưa hủy. Staff bị từ chối hoàn toàn, kể cả tổng số lượng theo NCC.
- **Biến động:** mở rộng lịch sử theo loại, người thực hiện và ngày, tên loại mới, phân trang; staff chỉ được query/nhận các cột số lượng được phép, owner mới query giá, `value_*`, `average_cost_*`, tổng tiền. Không để lộ giá qua aggregate, response JSON, dữ liệu nhúng, log, validation, exception hoặc CSV.
- **CSV — task cuối, chỉ owner:** cùng query filter/Gate/store như màn hình, xuất toàn bộ kết quả phù hợp, giới hạn **5.000 dòng dữ liệu**; nếu vượt giới hạn trả lỗi tiếng Việt yêu cầu lọc hẹp hơn, không cắt im lặng. Chạy đếm và xuất trên snapshot nhất quán, kiểm tra phân quyền trước stream, UTF-8 BOM nếu cần Excel, `fputcsv`, chống công thức spreadsheet trong trường người dùng kiểm soát (`=`, `+`, `-`, `@`, tab/CR và biến thể có whitespace); không sửa ý nghĩa số âm decimal một cách mù quáng. Staff bị từ chối toàn bộ endpoint CSV. Test Unicode, dấu phẩy/nháy/xuống dòng và cross-store.
- Màn dự kiến: `/dieu-chinh-kho` (danh sách/tạo/chốt), `/kiem-ke` (phiên/nhập đếm/duyệt), `/bao-cao/ton-kho`, `/bao-cao/nhap-hang`, lịch sử mở rộng. Controller mỏng, Form Request, service riêng. Kế thừa shell hiện tại, dùng `.claude/skills/ui-ux-pro-max/SKILL.md`, `resources/views/components/money-input.blade.php` và `Decimal::vnd()`; nhãn, lỗi, trạng thái rõ ràng, touch >= 44px, keyboard, 375px/landscape, không horizontal scroll. Tiếng Việt, `DD/MM/YYYY`, `100,000 ₫`; không xây UI trong bước này.

## 5. Dự thảo schema và migration 000005 — CHƯA DUYỆT, CHƯA CHẠY

### 5.1 Phạm vi và giới hạn của DB

000002 ràng buộc `inventory_operations.receipt_id` NOT NULL và `inventory_ops_type_check` chỉ hỗ trợ purchase; `stock_movements.purchase_line_id` cũng NOT NULL và `stock_movements_type_check` chỉ hỗ trợ purchase. Chỉ đổi nullable mà không mở rộng các CHECK/nguồn sẽ không đủ. Dự thảo 000005 dưới đây tạo năm bảng mới (bao gồm sự kiện kiểm kê append-only), sau đó mở rộng nguồn operation và movement trong cùng migration. Không cần 000006 theo thiết kế hiện tại.

- Một operation có đúng một trong `receipt_id`, `adjustment_id`, `inventory_count_id`, phù hợp loại; unique idempotency hiện tại giữ nguyên.
- Một movement có đúng một trong `purchase_line_id` hoặc `adjustment_line_id`, phù hợp loại. FK adjustment `(store_id, adjustment_line_id, product_id)` buộc cùng store và product; FK purchase `(store_id,purchase_line_id)` cũ được giữ. PostgreSQL cho nhiều NULL trong unique hiện hữu nên movement điều chỉnh không va nhau do `purchase_line_id = NULL`.
- `stock_movements_balance_check`, `stock_movements_not_self_reversal_check`, `stock_movements_reversal_fk`, `stock_movements_reversal_unique`, unique sequence và các trigger bất biến 000003 **không bị bỏ**. CHECK loại được thay bằng phiên bản mở rộng giữ nguyên nhánh `purchase_in`/`purchase_reversal` và thêm adjustment; CHECK nguồn không cho adjustment giả làm purchase. Dự thảo giữ FK purchase cũ; service vẫn phải đối chiếu product, receipt, operation và source movement trong cùng store.
- Các bảng mới bật RLS, thu hồi quyền `PUBLIC`, `anon`, `authenticated`; không tạo policy Data API và không thay quyền của `profiles`, `stores`, `products`, `product_images`, Auth hoặc Storage. Laravel DB role có thể bypass RLS; Gate/Policy/store filter vẫn bắt buộc.
- Dự thảo bổ sung trigger bảo vệ lịch sử adjustment/count: không xóa/TRUNCATE, header confirmed/approved/cancelled bất biến, dòng chỉ sửa khi header draft; bảng `inventory_count_events` append-only, chặn UPDATE/DELETE/TRUNCATE. Event gồm mở lại, snapshot mới, đếm đầu/đếm lại, đánh giá dung sai; lý do là bắt buộc khi mở lại/snapshot lại/đếm lại. Service phải ghi event cùng transaction với thay đổi tương ứng; trigger không chứng minh mọi cập nhật đã có event, cũng không thay thế kiểm tra state transition, actor cùng store, đúng operation/source, chuỗi snapshot/average, permission, drift và idempotency. Direct SQL đặc quyền vẫn có thể vượt giới hạn bằng cách thay schema/disable trigger.
- `DROP CONSTRAINT` bên dưới **chỉ** thay CHECK loại cũ bằng CHECK mới trong transaction DDL; không `DROP TABLE`, không sửa migration cũ, không UPDATE/DELETE dữ liệu nghiệp vụ. Laravel PostgreSQL migration dự kiến chạy transactional; trước triển khai phải kiểm tra engine/config thực tế và thử trên DB cô lập. Thay CHECK/ALTER và validate quét/khóa bảng, cần đánh giá thời gian và kế hoạch dừng ghi.
- Preflight do owner cung cấp đã xác nhận tên constraint/index và kiểu cột hai bảng hiện hữu khớp bản nháp; vẫn phải review bản nháp đầy đủ, dữ liệu/nguồn 3A và volume trong môi trường được phép trước khi chạy. Nếu khác dự kiến thì **dừng**, không tự sửa dữ liệu. Các quyết định nghiệp vụ 1–9 đã được owner chốt; migration và môi trường test vẫn cần được review/duyệt riêng trước mọi triển khai.

### 5.2 Nội dung đề xuất — chỉ nằm trong tài liệu

Dự thảo tương ứng file Laravel `000005`; **không tạo file và không chạy**. Nhánh SQLite trả về để tránh SQL PostgreSQL trên test SQLite, nhưng nếu một test runner chạy migration đó thì có thể đánh dấu đã chạy mà không có schema 3B; test SQLite phải dựng fixture riêng và không coi nhánh skip là bằng chứng tương đương.

```php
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
```

### 5.3 Những gì bản nháp chưa bảo đảm

1. CHECK không truy vấn bảng khác: chưa chứng minh `direction` khớp loại header, movement có cùng operation–adjustment–count, movement purchase khớp product/receipt nguồn, snapshot sequence/quantity thật sự liên tục, hoặc `average_cost = value / quantity`. Phải bảo đảm ở service trong transaction và kiểm thử negative. Composite FK mới chỉ buộc adjustment line/movement cùng store/product.
2. Trigger header chặn thay đổi sau đóng nhưng không thay thế state machine; trigger dòng chỉ cho ghi khi header draft, nên workflow gửi lại để đếm phải chuyển `submitted → draft` trước khi ghi. Tất cả caller phải khóa header trước dòng; SQL trực tiếp lock ngược có thể deadlock và bị PostgreSQL hủy transaction. Không hứa sẽ không bao giờ deadlock.
3. `inventory_count_events` có schema và trigger append-only cho lịch sử mở lại/đếm lại, nhưng DB chưa tự sinh event hoặc buộc mỗi cập nhật snapshot/số đếm có event tương ứng. Service phải khóa phiên/dòng, ghi event và cập nhật snapshot/`recount_required` trong cùng transaction; test âm tính, phân quyền và rollback là bắt buộc. Trigger ngăn sửa/xóa thường không ngăn role đặc quyền disable trigger hoặc INSERT giả; cần kiểm soát quyền DB.
4. Các FK tới `profiles.id` không bảo đảm actor cùng store; service phải xác thực. RLS không giới hạn role có `BYPASSRLS` hoặc owner. Không thử RLS bằng quyền postgres rồi kết luận allow/deny.
5. DDL chưa chạy, chưa `php -l`, chưa parse/validate PostgreSQL, chưa thử upgrade dữ liệu cũ. Các constraint mới có thể làm migration dừng nếu dữ liệu cũ không phù hợp. Cần DB test tách biệt, bản sao/schema được phép, preflight/backup theo quy trình; không tạo hay làm sạch dữ liệu trên DB thật.
6. Số đếm 4 lẻ và tồn 16 lẻ có thể lệch dưới ngưỡng; quyết định đã chốt là không tạo movement khi `abs(delta) < 0.0001`, lưu delta/outcome trong audit, không làm tròn sổ. DB CHECK của event bảo vệ phân loại, nhưng service vẫn phải chứng minh delta thực sự bằng số đếm trừ snapshot và kiểm tra drift sau khóa. Với `unit_cost = 0`, CHECK yêu cầu `zero_cost_confirmed`; nếu dùng bình quân hiện tại bằng 0 mà `unit_cost` NULL, service phải xác thực checkbox owner, vì CHECK không đọc được giá bình quân từ bảng khác.

## 6. Ảnh hưởng code và hồi quy 3A

- `app/Services/Inventory/Inventory.php`: hiện `perform` chỉ nhận purchase receipt, `last()`/`movement()` private và hard-code purchase line. Tách ledger/lock/sequence/idempotency thành service dùng chung; giữ transaction boundary và cùng thứ tự khóa; không làm thay đổi hash/key hay hành vi replay 3A. Thêm services điều chỉnh/kiểm kê riêng, không để nghiệp vụ trong controller.
- `app/Services/Inventory/Purchases.php`: kiểm tra lại luồng nháp, xác nhận/hủy, trigger 000004, UUID số phiếu app bị trigger cấp lại; không thay số phiếu cũ. Khi có movement điều chỉnh sau purchase, hủy purchase cũ phải từ chối đúng. Rủi ro hiện có supplier active race cần xử lý riêng trước nghiệm thu 3A.
- `app/Services/Inventory/StockQueries.php`: lọc movement mới, owner/staff projection và báo cáo; tránh `SELECT *` cho staff. `Decimal.php`: tái dùng input/fit/round/vnd; mở rộng hàm tính khi cần, không float. `routes/web.php`, Gate/Policy, Form Request, Blade/Alpine và test sẽ cần mở rộng sau duyệt; không làm ở bước này.
- Hồi quy bắt buộc: purchase confirm 2 lần không nhân đôi; nhiều phiếu cùng product; hủy purchase chỉ nếu movement cuối; hủy/đảo đúng snapshot; confirmed purchase immutability; số phiếu mới/cũ; staff/cross-store, validation và hiển thị tiền. Kiểm tra trigger 000003/000004 vẫn bật sau schema mới.

## 7. Kiểm thử dự kiến

### SQLite/mock — nhanh nhưng không chứng minh PostgreSQL

- Decimal string, overflow, 4/8/16 scale, giá 0/thiếu giá, tăng/giảm, rounding và phần dư khi về 0; không float.
- State/permission: owner vs staff; store giả/cross-store; số đếm NULL/0; sửa sau submit/chốt/hủy; lý do; không sửa/xóa history; idempotency cùng/khác payload; rollback lỗi nhiều dòng.
- Mô phỏng hai movement, snapshot sequence thay đổi trước duyệt; chặn toàn phiên, mở lại và chỉ đếm lại các dòng stale. Xác minh event append-only có actor/thời điểm/lý do và before/after; không cho UPDATE/DELETE/TRUNCATE event ở PostgreSQL, rollback sự kiện cùng transaction khi lỗi. Test delta 0, ±0.0000999999999999, ±0.0001 và giá trị lớn hơn ngưỡng: chỉ tạo movement khi `abs(delta) >= 0.0001`, sổ không đổi với delta trong ngưỡng, event vẫn giữ delta chính xác. Kiểm tra count adjustment đúng product/phiếu/store, owner xác nhận giá 0 và thiếu xác nhận bị từ chối. SQL projection, HTML/JSON màn đếm không lộ snapshot, staff không nhận giá; các màn tồn khác giữ nguyên.
- Reports filter, phạm vi ngày theo timezone, pagination; phiếu NCC đã hủy hiển thị riêng và không vào tổng, staff bị chặn toàn bộ báo cáo NCC/CSV. CSV owner đúng filter/store, 5.000 dòng được phép, 5.001 dòng trả lỗi không cắt; CSV escaping và formula injection, số âm hợp lệ. Hồi quy 3A toàn suite.
- Dựng fixture SQLite riêng theo schema test phù hợp; không chạy migrate production. SQLite/mock không chứng minh locking, RLS, partial FK/index, trigger PL/pgSQL hoặc chính xác `NUMERIC` PostgreSQL.

### PostgreSQL thật — chỉ trên môi trường test tách biệt, sau phê duyệt

- Xác minh/áp dụng migration bản được owner duyệt trên database cô lập được chỉ định; kiểm tra preflight, DDL transactional, index/constraint/FK, RLS và quyền trực tiếp/thừa hưởng; test role `anon`/`authenticated` allow/deny và Laravel bypass role có store filter.
- Kiểm tra numeric biên/scale/round, sai nguồn/loại/cross-store, không tồn âm, snapshot trước/sau, giá vốn và phần dư; test mọi trigger INSERT/UPDATE/DELETE/TRUNCATE và tính bất biến 000003/000004, confirmed → cancelled hợp lệ của purchase.
- Hai kết nối: cùng product, ngược thứ tự product, cùng idempotency key cùng/khác payload, adjustment vs purchase, movement giữa lúc đếm và duyệt; không double movement/lost update, deadlock có rollback/retry đúng, sequence duy nhất.
- Không test bằng dữ liệu sản phẩm/cửa hàng thật; movement bất biến không thể dọn bằng DELETE. Cần người dùng chỉ định và cho phép riêng môi trường/scope; không làm trong giai đoạn lập kế hoạch.
- Kiểm thử trình duyệt/điện thoại, keyboard và role; CSV Excel/LibreOffice với dữ liệu test cô lập; test upload `post_max_size` thật là tồn đọng 3A, không tự suy ra từ mock.

## 8. Task tuần tự và tiêu chí hoàn thành

Các quyết định 1–9 đã được owner chốt; đây **không** phải phép chạy migration hay triển khai code. Thực hiện tuần tự sau khi cổng 3A được giải quyết và có phê duyệt tương ứng.

| Task | Nội dung | Tiêu chí hoàn thành | Rủi ro |
|---|---|---|---|
| 3B-1 | Hoàn tất cổng 3A-V/3A-M và review kỹ thuật | Kiểm tra tồn 16 lẻ, rủi ro supplier race, trigger/idempotency; xác nhận schema thực tế và phạm vi DB test trước triển khai | Cao |
| 3B-2 | Review migration 000005 và schema audit | Owner review/duyệt riêng; kiểm tra composite FK, XOR, CHECK, RLS, trigger event append-only, upgrade dữ liệu 3A; kiểm chứng trên PostgreSQL tách biệt khi được phép; không sửa lịch sử | Cao |
| 3B-3 | Điều chỉnh tồn và sổ kho | Owner-only; 4/8 lẻ; giá 0 phải xác nhận; chặn tồn đầu kỳ sau movement, không tồn âm, giá trị giảm tỷ lệ và phần dư; transaction/idempotency, test rollback/race và hồi quy 3A | Cao |
| 3B-4 | Kiểm kê và audit mở lại/đếm lại | Màn đếm không trả tồn; stale chặn toàn phiên, chỉ đếm lại dòng ảnh hưởng; event append-only đầy đủ actor/thời điểm/lý do/before/after; test biên dung sai và khóa đồng thời PostgreSQL cô lập | Cao |
| 3B-5 | Báo cáo không CSV | Tồn hiện tại và lịch sử đúng projection; NCC chỉ owner, phiếu hủy riêng không cộng tổng; filter/timezone/store/pagination, HTML/JSON/query không lộ giá | Cao về bảo mật |
| 3B-6 | Tích hợp, bảo mật và UI | Suite SQLite/mock, build, UI mobile/keyboard; kiểm chứng PostgreSQL cô lập khi được phép, báo rõ gap và hồi quy; chưa làm CSV | Cao |
| 3B-7 | CSV — task cuối | Chỉ owner, cùng filter/store, tối đa 5.000 dòng, vượt ngưỡng báo lỗi không cắt, chống formula injection; test biên 5.000/5.001, role/encoding/CSV và chạy lại suite liên quan | Cao về bảo mật |

## 9. Quyết định đã chốt và việc còn mở

Owner đã chốt: màn đếm ẩn tồn nhưng màn khác không đổi; drift chặn duyệt toàn phiên và đếm lại dòng bị ảnh hưởng; tăng khi chưa có bình quân bắt nhập giá, giá 0 phải xác nhận; chặn đầu kỳ nếu đã có movement; giảm theo tỷ lệ chính xác/half-up 8 lẻ/trừ hết phần dư khi tồn về 0; báo cáo tồn hiện tại, lịch sử và NCC owner-only (phiếu hủy riêng, loại khỏi tổng); CSV owner-only tối đa 5.000 dòng, task cuối; dung sai tuyệt đối `< 0.0001 m²` không làm tròn sổ; lịch sử mở lại/đếm lại append-only.

**Câu hỏi/việc còn mở, không phải yêu cầu chốt lại 1–9:**

1. Owner có duyệt bản nháp 000005 sau khi review kỹ thuật hay yêu cầu sửa thêm? Bản nháp chưa chạy/chưa xác minh; approval tài liệu nghiệp vụ không đồng nghĩa approval migration.
2. Khi đến bước thực thi/kiểm chứng PostgreSQL, môi trường test tách biệt nào và phạm vi ghi nào được phép? Hiện không có phép ghi DB thật. Không thử movement bất biến cho đến khi môi trường được chỉ định và phê duyệt riêng.
3. Nếu cần hủy một adjustment đã chốt thay vì dùng chứng từ bù, có đưa chức năng đảo adjustment vào phase sau không? Bản đầu chỉ cho chứng từ bù; chưa có yêu cầu tạo movement đảo adjustment.
