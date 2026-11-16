# Hệ thống giao diện — Quản lý kho gạch

## Định hướng

Giao diện vận hành hằng ngày: nền sáng, bề mặt phẳng, đường viền nhẹ và màu xanh ngọc đậm làm điểm nhấn. Ưu tiên mật độ thông tin vừa phải, chữ rõ và thao tác bằng bàn phím; không dùng bố cục quảng cáo, số liệu giả, hiệu ứng kính hoặc gradient trang trí. Mô-típ gạch chỉ nên xuất hiện tiết chế, không lấn át nội dung.

Định hướng tham khảo UI UX Pro Max: flat design, bảng dữ liệu mật độ cao và bảo toàn dữ liệu nhập của Laravel. Đề xuất hero/CTA quảng cáo từ kết quả tra cứu không phù hợp ứng dụng nội bộ nên không áp dụng.

## Token

| Vai trò | Giá trị |
| --- | --- |
| Nền trang | `#f5f7f6` |
| Bề mặt | `#ffffff` |
| Bề mặt phụ | `#eef3f1` |
| Chữ chính | `#172e2e` |
| Chữ phụ | `#4b6261` |
| Viền | `#cbd8d4` |
| Nhấn / nút chính | `#145c58` |
| Nhấn khi hover | `#104b48` |
| Lỗi | `#a32222`, nền `#fff1f0` |
| Cảnh báo | `#805600`, nền `#fff7df` |
| Thành công | `#176345`, nền `#eaf7ef` |
| Vòng focus | `#b7791f`, dày 3px |

Font giao diện: `Segoe UI`, sau đó `Arial`, sans-serif; hỗ trợ tiếng Việt trên Windows, không phụ thuộc tải font bên ngoài. Nội dung 14–16px, line-height khoảng 1,5; tiêu đề trang 24–30px, nhãn 14px đậm vừa. Dùng số tabular cho bảng, giá và số lượng. Khoảng cách theo thang 4, 8, 12, 16, 24, 32px; nhóm liên quan gần nhau, phân tách các vùng lớn rõ ràng.

## Thành phần và trạng thái

- **Button:** nút chính nền nhấn chữ trắng; nút phụ nền trắng viền trung tính; nút nguy hiểm chỉ dùng khi cần. Cao tối thiểu 40px, có hover, focus rõ và disabled; loading hiển thị bằng chữ, không đổi ý nghĩa thao tác.
- **Input:** nhãn hiển thị phía trên, chiều cao tối thiểu 44px, viền rõ; focus có outline; lỗi hiển thị cạnh trường, liên kết bằng `aria-describedby` và `aria-invalid`. Giữ `old()` sau lỗi, không giữ mật khẩu. Không dựa riêng vào màu để báo lỗi.
- **Bảng:** tiêu đề cột rõ, hàng gọn 44–48px khi phù hợp, số và tiền căn phải, mã căn trái; hỗ trợ cuộn ngang trên màn hình hẹp, phân trang và lọc khi dữ liệu thực có. Định dạng tiền VND và ngày theo quy ước dự án.
- **Badge:** màu nền nhạt, chữ đậm đủ tương phản và nhãn trạng thái bằng chữ; không dùng màu làm tín hiệu duy nhất.
- **Modal:** chỉ dùng khi cần xác nhận hoặc tập trung thao tác; có tiêu đề, nút đóng, quản lý focus, Escape khi phù hợp và trả focus về nơi mở. Không thay thế xác nhận nghiệp vụ phía server.
- **Thông báo:** lỗi có `role=alert`, thành công/thông tin dùng vùng thông báo phù hợp; nội dung giải thích việc cần làm, không tiết lộ thông tin nhạy cảm.
- **Loading:** giữ bố cục ổn định, ghi rõ đang xử lý và tránh gửi lặp; không giả vờ giao dịch thành công. **Empty:** giải thích chưa có dữ liệu hoặc không có kết quả lọc, đưa hành động thực sự có sẵn khi phù hợp. **Lỗi:** nêu nguyên nhân có thể công bố và hướng khắc phục.
- **POS tương lai:** ưu tiên ảnh sản phẩm thật, mã, tên, đơn vị và giá rõ; ảnh thiếu có placeholder trung tính. Đơn vị thùng/viên/m² và hệ số do nghiệp vụ quyết định; giao diện không tự tính lại tiền hoặc tồn để thay backend.

## Áp dụng login và layout chung

Login giữ endpoint, CSRF, validation, autocomplete, khôi phục email và ẩn/hiện mật khẩu; bố cục sáng, gọn, thích ứng điện thoại. Layout sau đăng nhập gồm sidebar điều hướng thực sự có route, topbar có tài khoản và đăng xuất, vùng nội dung linh hoạt; màn nhỏ có nút mở/đóng menu. Không tạo menu giả hoặc màn nghiệp vụ chưa tồn tại. Component Blade tái sử dụng cho button, input và thông báo; giữ Alpine cho tương tác nhỏ. Các giao diện bảng, badge, modal và POS ở trên là quy ước cho phase tương lai, không phải tính năng đã có.

Kiểm tra sau triển khai: test Laravel, build Vite, các trạng thái lỗi/keyboard và responsive khi có trình duyệt. Không thay DB, xác thực, phân quyền hay nghiệp vụ tiền/kho.
