# Gạch men management (Laravel + Supabase Postgres)

## Phạm vi dự án
- Chỉ một owner dùng, chạy local trên Windows. Không staff, không nhiều người dùng đồng thời.
- Mục tiêu: hoàn thành dự án dùng được, đơn giản, số liệu kho và tiền đáng tin. Không làm quá mức bảo mật hay đồng thời; việc hardening nằm ở mục "Hoãn lại" trong TASKS.md/docs.

## Lệnh
- Test: `php artisan test`; một test: `php artisan test --filter=Tên`
- Build: `npm run build`; chạy: `php artisan serve --host=127.0.0.1 --port=8000`

## Kiến trúc
- Laravel (bản ổn định mới nhất) + Blade + Vite + Tailwind + Alpine.js.
- DB: Supabase PostgreSQL qua driver pgsql (Session pooler). Dùng Eloquent/Query Builder và `DB::transaction`.
- Supabase Auth và Storage gọi qua REST từ server Laravel; token lưu trong server-side session, không dùng localStorage.
- Không MySQL, không SPA/React, không VPS/Cloudflare/public domain. Cần Internet để dùng Supabase.
- Kết nối pgsql bỏ qua RLS, nên mọi truy vấn lọc `store_id` (lấy từ profile phía server, không tin trình duyệt) và đi qua Policy/Gate hiện có. Bảng public mới vẫn bật RLS và thu hồi quyền `anon`/`authenticated`.
- Cấu trúc: Controllers mỏng, Form Request, Services (Inventory, Sales, Purchases, Payments, Reports, Supabase); không để nghiệp vụ trong controller.

## Quy ước
- Tiếng Việt, VND (1.000.000 ₫), múi giờ Asia/Ho_Chi_Minh, ngày DD/MM/YYYY. Giao diện dùng được trên điện thoại, theo `.claude/skills/ui-ux-pro-max/SKILL.md` và `docs/UI_DESIGN_SYSTEM.md`; tiền dùng component `money-input` (hiển thị 100,000, gửi số thô).
- Tiền và số lượng dùng NUMERIC/decimal (BCMath), không float. Tồn hiển thị cố định 4 số lẻ; so sánh luôn dùng giá trị chính xác.
- Mọi bảng nghiệp vụ có `store_id`, UUID PK, timestamps, index, FK.
- Chi tiết nghiệp vụ: `docs/BUSINESS_RULES.md`; kế hoạch: `docs/PHASE3_PLAN.md`, `docs/PHASE3B_PLAN.md`.

## Bất biến cốt lõi (luôn giữ)
- Sổ kho `stock_movements` chỉ ghi thêm, không sửa/xóa; tồn chỉ đổi qua movement.
- Không cho tồn hoặc giá trị tồn âm.
- Chốt/hủy phiếu, điều chỉnh, kiểm kê, thanh toán, trừ kho: chạy trong `DB::transaction` + `lockForUpdate` (khóa sản phẩm theo UUID tăng dần) + idempotency key.
- Không xóa cứng dữ liệu có giao dịch; dùng trạng thái. Sửa sai bằng chứng từ mới hoặc movement đảo.

## Quy tắc an toàn
- Không commit/log secret; `.env` không được stage; không sửa `.env`.
- Không `DROP TABLE`, không reset/rollback/migrate:fresh, không xóa hay sửa migration đã Ran (`000001`–`000005`).
- Migration mới: chỉ `php -l` và gửi owner duyệt; không tự chạy `php artisan migrate`.
- Không ghi dữ liệu giả vào DB thật để qua nghiệm thu; thử tay dùng sản phẩm/dữ liệu đặt tên rõ là TEST.
- Không báo "pass" nếu chưa chạy test. Không tuyên bố production-ready; ghi rõ phần chưa xác minh trên PostgreSQL thật.
- Phiếu A4 nội bộ KHÔNG phải hóa đơn điện tử hợp pháp.

## Quy trình mỗi task
1. Đọc TASKS.md và docs liên quan; làm bản nhỏ nhất chạy đúng.
2. Viết test cho logic tiền/kho (làm tròn, tồn âm, idempotency, về 0, giá 0 cần xác nhận). Không cần test đồng thời hay đa người dùng.
3. Chạy `php artisan test` và `npm run build` đến khi xanh.
4. `git commit` nhỏ, thông điệp rõ, kiểm tra không có `.env` trong commit.
5. Cập nhật TASKS.md; báo cáo ngắn: tổng test pass/fail, file đã tạo/sửa, việc chưa làm, 3–5 bước thử tay với dữ liệu TEST. Dừng và chờ owner báo "tiếp".
- Thiếu credential: cập nhật `.env.example`, hướng dẫn cấu hình, làm tiếp phần độc lập.
