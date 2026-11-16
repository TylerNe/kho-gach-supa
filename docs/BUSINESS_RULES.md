1. Đơn vị: thùng, viên, m². Hệ số cấu hình riêng từng sản phẩm (m²/viên, viên/thùng). Ví dụ minh họa: 1 viên = 0,36 m²; 4 viên = 1 thùng = 1,44 m².
2. Tồn kho cơ sở lưu theo m² (NUMERIC). Mỗi giao dịch lưu: số lượng gốc, đơn vị, hệ số tại thời điểm giao dịch, m² quy đổi. Không làm tròn gây thiếu/thừa hàng.
3. Giá vốn bình quân gia quyền di động, đơn vị VND/m²: giá vốn mới = (giá trị tồn cũ + giá trị nhập mới) / (m² tồn cũ + m² nhập mới). Khi bán lưu snapshot giá vốn; đơn cũ không đổi khi giá nhập đổi.
4. Lợi nhuận gộp = doanh thu thuần - giá vốn hàng bán. Phân biệt doanh thu, lợi nhuận gộp, chi phí, lợi nhuận sau chi phí.
5. Phiếu nhập: Draft/Confirmed/Cancelled. Chỉ tăng tồn khi Confirmed. Hủy phải đảo đúng tồn và giá vốn; không cho hủy nếu làm tồn âm.
6. Bán hàng: backend tính lại giá/tổng; kiểm tra tồn; chống đơn trùng bằng idempotency key; lưu snapshot giá vốn.
7. Thanh toán: đủ/một phần/nhiều lần; tiền mặt/chuyển khoản. Không sửa/xóa lịch sử; hoàn tiền là giao dịch liên kết giao dịch gốc. Công nợ theo khách và nhà cung cấp.
8. Lô/shade/caliber: tùy chọn, không bắt buộc cho mọi sản phẩm.
9. Giao hàng: chưa giao, đang giao, đã giao, giao thất bại, hủy giao.
10. Phiếu A4: giao hàng (ẩn giá mặc định) và bán hàng; A4 portrait, nhiều trang, font tiếng Việt, print CSS.
