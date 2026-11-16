# Thiết lập Foundation

Ứng dụng cần PHP 8.3 trở lên (bao gồm `pdo_pgsql`, `pgsql`, `curl`, `openssl`, `mbstring`), Composer, Node.js và Internet. Laravel dùng kết nối PostgreSQL trực tiếp qua **Session pooler**, không dùng MySQL. Mất Internet thì không hoạt động.

## Cấu hình local

Chưa xác minh được tệp `.env.example` trong phiên này. Không dùng nguyên mẫu chưa được kiểm tra để kết nối; tự tạo hoặc chỉnh `.env` cục bộ với các biến sau, tuyệt đối không gửi mật khẩu hoặc khóa trong hội thoại và không commit `.env`:

```dotenv
APP_NAME="Quản lý kho gạch"
APP_ENV=local
APP_KEY=
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Ho_Chi_Minh
LOG_CHANNEL=single
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=<host-session-pooler>
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=<user-session-pooler>
DB_PASSWORD=<mat-khau>
DB_SSLMODE=verify-full
DB_SSLROOTCERT=<duong-dan-CA>

SUPABASE_URL=https://<project-ref>.supabase.co
SUPABASE_PUBLISHABLE_KEY=<publishable-hoac-anon-key>

SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=false
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Lấy các thông số tại Supabase Connect → Session pooler; tên người dùng pooler thường có project ref. Cấu hình CA theo hướng dẫn Supabase/libpq để `verify-full` xác thực hostname và chứng chỉ. `DB_URL` nếu được đặt cũng có thể ghi đè các biến DB riêng lẻ; xóa biến đó khỏi cấu hình khi dùng các biến trên. Không dùng service-role/secret key cho Auth ở đây. `SESSION_SECURE_COOKIE=false` chỉ cho HTTP loopback; khi dùng HTTPS đặt `true`. Chỉ dùng driver session server-side (không dùng `cookie`); bảo vệ thư mục `storage` và khóa ứng dụng khỏi người dùng khác.

Sau khi tự tạo `.env`, chạy `php artisan key:generate` để ghi APP_KEY vào `.env`, sau đó `php artisan supabase:check-db`. Không bật APP_DEBUG khi dùng dữ liệu thật. Nếu có thay đổi cấu hình từng cache, xóa cache bằng lệnh Laravel phù hợp.

## Migration và owner đầu tiên

Migration thay đổi database: trước tiên sao lưu, xác nhận đúng project/database và quyền của tài khoản. Tình trạng chưa có bảng `migrations` không đảm bảo các bảng khác chưa tồn tại; nếu bảng nền đã có hoặc có xung đột, dừng lại để kiểm tra, không xóa dữ liệu. Sau đó người quản trị tự chạy `php artisan migrate` và kiểm tra bằng `php artisan migrate:status`. Migration này không hỗ trợ rollback vì không được xóa dữ liệu. Không dùng `migrate:fresh` hoặc `db:wipe` trên database thật. Kiểm tra Security Advisor và chính sách RLS sau migrate. Mẫu RLS chỉ cho phép authenticated đọc dữ liệu của cửa hàng tương ứng; mọi ghi trực tiếp qua Data API đều bị từ chối. Kết nối pgsql của Laravel có thể bỏ qua RLS, vì vậy các chức năng bổ sung phải lọc store ở truy vấn và kiểm tra Gate/Policy.

Tạo user đăng nhập trong Supabase Auth bằng quy trình quản trị Supabase. Từ kết nối quản trị đáng tin cậy, tạo một dòng `stores` và một dòng `profiles` với UUID mới cho từng `id`, `profiles.store_id` là UUID cửa hàng, `profiles.auth_user_id` chính xác là UUID user trong Supabase Auth, `role='owner'`, `is_active=true`; `stores.is_active=true`. Thực hiện trong transaction, tự xác minh UUID trước commit. Không lấy role/store từ metadata do user chỉnh được. Tạo các tài khoản staff tương tự qua quản trị được ủy quyền; UI quản trị chưa có trong phase này.

Đăng xuất xóa session cục bộ ngay cả khi Supabase không thể truy cập; trong tình huống đó việc thu hồi session phía Supabase không được đảm bảo. Access token đã cấp cũng có thể còn hiệu lực đến khi hết hạn. Không chia sẻ máy hoặc thư mục session.

## Chạy và kiểm thử

```sh
composer install
npm install
npm run build
php artisan serve --host=127.0.0.1 --port=8000
php artisan test
```

Kiểm thử RLS integration tự động đã được owner loại khỏi phạm vi Phase 1. RLS trên database thực tế chưa được xác minh; đây là rủi ro còn tồn tại. Không coi kết quả test Laravel là bằng chứng RLS đã hoạt động.

## Catalog đang triển khai

Trên database phát triển hiện tại, người dùng đã tự chạy migration catalog; `migrate:status` ghi `[2] Ran` và các cột, constraint, index đã được kiểm tra chỉ đọc. Việc chạy trên database khác vẫn cần kiểm tra và phê duyệt riêng. Migration thêm thuộc tính sản phẩm, thông tin sắp xếp/đại diện ảnh và unique index tên nhóm/thương hiệu theo cửa hàng, không phân biệt chữ hoa/thường sau khi bỏ khoảng trắng hai đầu. Kiểm tra các tên trùng hiện có trước khi duyệt vì chúng sẽ làm tạo index thất bại. Không reset hoặc rollback database để xử lý lỗi.

### Storage ảnh: bản nháp chờ review

Ứng dụng gọi REST bằng publishable key và access token người dùng: `POST /object/product-images/<path>` (không upsert), `POST /object/sign/product-images/<path>` (URL sống 300 giây), `DELETE /object/product-images` với `prefixes` chứa đúng một path. Không dùng service-role. Path là `<store UUID>/<product UUID>/<image UUID>.<jpg|png|webp>`. Gate ứng dụng cho owner quản lý ảnh, owner/staff xem ảnh trong store.

Đã truy vấn chỉ đọc database đang cấu hình: bucket `product-images` **đã tồn tại**, private, giới hạn `5242880` byte và MIME `image/jpeg`, `image/png`, `image/webp`, khớp validation `5mb` và MIME ứng dụng. `pg_policies` không trả policy nào trên `storage.objects` tại thời điểm kiểm tra; cần kiểm tra lại trước khi áp dụng vì các policy permissive kết hợp bằng OR. Trên project khác, người quản trị tự tạo bucket private tên trên, cài giới hạn 5 MiB (5.242.880 byte) và ba MIME trên trong Storage dashboard; không bật public. Không cần tạo lại bucket hiện có. Kiểm tra thêm giới hạn upload chung của project và PHP/web server.

File `docs/storage-product-images-review.sql` chỉ là **bản nháp, chưa thực thi và chưa đủ điều kiện duyệt**. Schema thực tế có `profiles.auth_user_id` FK đến `auth.users.id`, unique; `profiles.role` là owner/staff, `profiles.is_active` và `stores.is_active`; products có `store_id`. Policy dự thảo đối chiếu cả store và product, chỉ owner insert/delete, owner/staff ký URL của ảnh active đã ghi DB; cho owner thấy object phù hợp khi xóa để có thể xử lý object mồ côi. INSERT không thể yêu cầu đã có dòng ảnh vì upload xảy ra trước insert DB. Không cho UPDATE/upsert; SELECT giới hạn operation ký URL hoặc xóa nhiều theo API hiện tại, không cho list. Supabase Storage yêu cầu INSERT cho upload, SELECT để ký URL và SELECT + DELETE để xóa; tên operation dùng trong dự thảo cần kiểm thử trên phiên bản đang chạy. Truy vấn bảng public trong policy vẫn chịu RLS của các bảng đó; authenticated có SELECT trên các bảng cần thiết, nhưng allow/deny thực tế chưa được thử.

**Điểm chặn Auth:** `authenticated` không có SELECT trên `auth.users`; JWT hợp lệ và profile/store active không đảm bảo user chưa bị ban hoặc soft-delete sau khi cấp token. Schema thực tế có `auth.users.banned_until`, `deleted_at`. Nếu bắt buộc kiểm tra trạng thái Auth tức thời, cần duyệt riêng thiết kế helper tối thiểu ở schema không public, có kiểm tra `auth.uid()`, quyền EXECUTE hạn chế và kiểm thử bảo mật; không tự thêm helper hay grant. Cũng cần xác định yêu cầu thu hồi session: kiểm tra ban/xóa không tự chứng minh session chưa bị thu hồi. Signed URL đã cấp vẫn có thể dùng đến khi hết hạn. Không chạy bản nháp trước khi thống nhất cách xử lý và review lại policy. Tham khảo [Storage access control](https://supabase.com/docs/guides/storage/security/access-control), [Storage helper functions](https://supabase.com/docs/guides/storage/schema/helper-functions), [operation identifiers](https://github.com/supabase/storage/blob/master/src/http/routes/operations.ts).

### Giới hạn upload PHP

Ảnh sản phẩm được phép tối đa **5 MB (5 MiB = 5.242.880 byte)**, định dạng JPEG, PNG hoặc WebP. PHP có thể từ chối tệp trước khi Laravel kiểm tra hoặc gọi Storage:

- `upload_max_filesize` giới hạn từng tệp. Nên đặt ít nhất `5M`.
- `post_max_size` giới hạn toàn bộ request, bao gồm tệp và dữ liệu multipart; đặt lớn hơn `upload_max_filesize`, ví dụ `8M`. Nếu vượt giới hạn này PHP có thể bỏ toàn bộ dữ liệu biểu mẫu và Laravel trả trang lỗi 413.
- Trên Windows, chạy `php --ini` để tìm php.ini của PHP CLI; chạy `php -i | findstr /i "Loaded Configuration File upload_max_filesize post_max_size"` để xem cấu hình và giá trị CLI. Nếu dùng Apache/FastCGI hoặc PHP khác với lệnh `php artisan serve`, CLI có thể dùng php.ini khác: kiểm tra cấu hình của đúng tiến trình web đang chạy, không công khai trang `phpinfo()`.
- Chỉnh php.ini của tiến trình đó, ví dụ `upload_max_filesize = 5M` và `post_max_size = 8M`, rồi khởi động lại server/PHP và kiểm tra lại. Đồng thời kiểm tra giới hạn body của web server/proxy nếu có; nó có thể từ chối request trước PHP. Không cần chỉnh `.env` cho hai thông số này.

### Chẩn đoán một lần upload

Lỗi validation và Gate xảy ra trước lời gọi Storage; `product_storage.request_failed` chỉ xuất hiện nếu đã vào service Storage. Sau khi chạy đúng bản code hiện tại, thử upload **một lần** bằng owner và một ảnh JPEG/PNG/WebP hợp lệ dưới 5 MiB cho sản phẩm được phép; ghi lại thời điểm và thông báo, không lặp lại khi kết quả chưa rõ. Nếu dùng process PHP lâu sống hoặc đang chạy thư mục khác, khởi động lại đúng ứng dụng trước khi thử. Không tự sửa policy để thử.

Kiểm tra log cục bộ theo thời điểm: `product_storage.request_failed` ghi `operation`, `image_id`, `kind`, `http_status`, `error_code`, `message`. `http_response` là có HTTP response; `connection` là không nhận response do lỗi kết nối; `configuration` là URL/key/token thiếu hoặc không hợp lệ về hình thức; `local_error` là lỗi nội bộ khác; `response_invalid` là response thành công nhưng thiếu dữ liệu cần thiết. `product_image.upload_metadata_unconfirmed` nghĩa là Storage đã trả thành công nhưng bước DB/commit chưa được xác nhận. `signed_url` là bước xem ảnh, khác với upload. Không có event không chứng minh bước đó đã không xảy ra: log có thể bị lọc, lỗi hoặc app đang chạy bản khác.

Chỉ các mã và thông báo Supabase khớp danh sách an toàn mới được ghi nguyên văn; nội dung lạ ghi `[redacted]`, và status có thể null khi không có response. Không ghi response thô, request, URL, API key, token, Authorization hoặc chi tiết exception. Nếu message bị ẩn, người quản trị có thể xem Storage Logs trên Dashboard theo thời điểm rồi chỉ chia sẻ HTTP status, mã và thông báo đã tự che hoàn toàn dữ liệu nhạy cảm. Không sao chép toàn bộ log. Lần upload không xác nhận có thể tạo object mồ côi, cần đối soát theo phần dưới.

### Đối soát ảnh

Storage và PostgreSQL không thể cùng transaction. Upload xảy ra trước insert DB. Nếu upload hoặc commit không xác nhận, không tự xóa object: commit có thể đã thành công dù kết nối mất. Xóa gọi Storage trong transaction khóa product, sau đó cập nhật DB; nếu Storage thành công nhưng DB/commit lỗi, ảnh có thể vẫn active trong DB nhưng object đã mất. Lỗi mạng cũng có thể làm kết quả xóa không rõ; API trả danh sách rỗng bị coi là lỗi, không coi là bằng chứng object không tồn tại. Ứng dụng trả lỗi, không báo thành công trong các trường hợp không xác nhận được.

Log `product_image.upload_started`, `upload_completed`, `upload_unconfirmed` và `delete_started`, `delete_completed`, `delete_unconfirmed` gồm store/product/image UUID và path chuẩn, không ghi token, signed URL hoặc nội dung exception. Path không đúng mẫu được thay bằng `[invalid]`. Bảo vệ log vì UUID/path là thông tin nội bộ; cấu hình kênh log cục bộ bền vững và mức ít nhất `warning` (xem mẫu cấu hình ở trên), kiểm tra quyền ghi, dung lượng và lưu giữ. Log là best-effort, không phải hàng đợi bền vững: process chết, log bị lọc/mất hoặc lỗi ghi log có thể bỏ sót sự kiện. Giữ cả sự kiện bắt đầu và hoàn tất, đối soát các `started` không có `completed` và mọi `unconfirmed`; kể cả khi có completed, nếu người dùng nhận lỗi do log lỗi thì vẫn phải kiểm tra.

Người vận hành có quyền xem log tìm theo image UUID, kiểm tra **chỉ đọc** dòng `product_images` đúng store/product/id và object đúng path bằng công cụ quản trị Storage đáng tin cậy; không gửi token/URL trong ticket. Phân biệt object có/không/không xác định và DB active/inactive/không có dòng, kiểm tra lại sau khi kết nối ổn định. Không tự động retry mù, không xóa hàng loạt; trước bất kỳ xóa object, khôi phục ảnh hay sửa DB nào cần xác nhận từng trường hợp và phê duyệt thao tác riêng. Với path `[invalid]`, điều tra dữ liệu DB trước khi thao tác. Muốn retry tự động đáng tin cậy/đối soát sau crash cần đề xuất riêng về bảng trạng thái/outbox, migration và quyền; chưa triển khai.

Phiếu A4 nội bộ khi được bổ sung ở phase sau không phải hóa đơn điện tử hợp pháp.
