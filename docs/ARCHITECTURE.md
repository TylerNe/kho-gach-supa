# Kiến trúc

## Luồng chính

Browser → Blade → Controller/Middleware → Service → Eloquent/pgsql → Supabase Postgres.

Laravel → Supabase Auth/Storage qua REST từ server. Token được lưu trong server-side session.

## Rủi ro

- **Mất Internet:** Không thể sử dụng các dịch vụ Supabase; ứng dụng không hỗ trợ offline.
- **Bỏ qua RLS khi dùng pgsql:** Truy vấn phải lọc `store_id` và đi qua Policy/Gate; vẫn bật RLS trên các bảng public và kiểm thử allow/deny.
- **Race condition kho:** Giao dịch đồng thời có thể gây sai lệch tồn kho; dùng transaction, khóa dữ liệu và idempotency key.
- **Làm tròn m²:** Làm tròn không phù hợp có thể gây thiếu hoặc thừa hàng; dùng NUMERIC/decimal và lưu hệ số tại thời điểm giao dịch.
