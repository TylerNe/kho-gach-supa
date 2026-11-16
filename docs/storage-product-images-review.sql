-- BẢN NHÁP REVIEW: KHÔNG TỰ ĐỘNG THỰC THI. Không phải migration.
-- CHẶN DUYỆT: chưa kiểm tra được trạng thái Auth user bị ban/xóa theo thời gian thực.
-- JWT hợp lệ + profile hoạt động KHÔNG chứng minh Auth user đang hoạt động.
-- Cần duyệt riêng giải pháp kiểm tra trạng thái Auth trước khi hoàn thiện policy.
-- Đọc docs/SETUP.md trước khi duyệt. Policy khác có thể mở rộng quyền do OR.
-- Dựa trên schema và pg_policies đã kiểm tra chỉ đọc; phải kiểm tra lại trước khi áp dụng.
-- Path ứng dụng: <store UUID>/<product UUID>/<image UUID>.(jpg|png|webp).
-- Không kiểm tra product_images khi INSERT vì ứng dụng upload trước khi tạo dòng DB.
-- Không tạo helper, không thay RLS/grant bảng public, không dùng service role.

-- SELECT cho ký URL: owner/staff chỉ ký ảnh đang hoạt động có dòng DB tương ứng.
-- SELECT cho delete_many: owner cần thấy cả object mồ côi sau upload lỗi.
-- Không cấp SELECT cho list hay các operation khác. Tên operation phải kiểm thử
-- trên phiên bản Storage đang chạy; nếu không khớp thì thao tác bị từ chối.
CREATE POLICY product_images_storage_select ON storage.objects
FOR SELECT TO authenticated
USING (
    bucket_id = 'product-images'
    AND name ~ '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.(jpg|png|webp)$'
    AND (auth.jwt()->>'is_anonymous') IS DISTINCT FROM 'true'
    AND EXISTS (
        SELECT 1 FROM public.profiles p
        JOIN public.stores s ON s.id = p.store_id AND s.is_active
        JOIN public.products product ON product.store_id = s.id
        WHERE p.auth_user_id = (SELECT auth.uid()) AND p.is_active
          AND p.store_id::text = split_part(storage.objects.name, '/', 1)
          AND product.id::text = split_part(storage.objects.name, '/', 2)
          AND (
              (storage.allow_only_operation('storage.object.sign')
               AND p.role IN ('owner', 'staff')
               AND EXISTS (SELECT 1 FROM public.product_images i
                   WHERE i.store_id = s.id AND i.product_id = product.id
                     AND i.storage_path = storage.objects.name AND i.is_active))
              OR (storage.allow_only_operation('storage.object.delete_many') AND p.role = 'owner')
          )
    )
);

CREATE POLICY product_images_storage_insert ON storage.objects
FOR INSERT TO authenticated
WITH CHECK (
    bucket_id = 'product-images'
    AND name ~ '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.(jpg|png|webp)$'
    AND (auth.jwt()->>'is_anonymous') IS DISTINCT FROM 'true'
    AND EXISTS (
        SELECT 1 FROM public.profiles p
        JOIN public.stores s ON s.id = p.store_id AND s.is_active
        JOIN public.products product ON product.store_id = s.id
        WHERE p.auth_user_id = (SELECT auth.uid()) AND p.is_active AND p.role = 'owner'
          AND p.store_id::text = split_part(storage.objects.name, '/', 1)
          AND product.id::text = split_part(storage.objects.name, '/', 2)
    )
);

CREATE POLICY product_images_storage_delete ON storage.objects
FOR DELETE TO authenticated
USING (
    bucket_id = 'product-images'
    AND name ~ '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.(jpg|png|webp)$'
    AND storage.allow_only_operation('storage.object.delete_many')
    AND (auth.jwt()->>'is_anonymous') IS DISTINCT FROM 'true'
    AND EXISTS (
        SELECT 1 FROM public.profiles p
        JOIN public.stores s ON s.id = p.store_id AND s.is_active
        JOIN public.products product ON product.store_id = s.id
        WHERE p.auth_user_id = (SELECT auth.uid()) AND p.is_active AND p.role = 'owner'
          AND p.store_id::text = split_part(storage.objects.name, '/', 1)
          AND product.id::text = split_part(storage.objects.name, '/', 2)
    )
);
-- Không có UPDATE: upload không upsert.
--
-- KẾ HOẠCH KIỂM THỬ SAU KHI policy được hoàn thiện, duyệt và người quản trị áp dụng:
-- Chỉ dùng môi trường thử, tài khoản và sản phẩm thử được phép; không gửi token
-- hoặc signed URL trong báo cáo. Kiểm tra policy khác trước vì permissive kết hợp OR.
-- owner active + store active: upload mới đúng store/product => allow; ký URL
-- ảnh active có dòng product_images tương ứng => allow; delete => allow.
-- staff active cùng store: ký URL ảnh active => allow; upload/delete => deny.
-- user ẩn danh, không có profile, profile inactive, store inactive => deny tất cả.
-- owner store A với đường dẫn store B hoặc product B nằm dưới prefix A => deny.
-- đường dẫn sai định dạng, bucket khác, ảnh không có dòng DB/inactive khi ký => deny.
-- list và update/upsert => deny; thử delete cả object mồ côi thuộc cùng product
-- dưới owner => allow theo thiết kế, nhưng chỉ với object thử được duyệt riêng.
-- Signed URL đã cấp còn dùng được đến hết hạn; thử thu hồi/ban user riêng sau khi
-- có thiết kế kiểm tra Auth. Policy dự thảo hiện KHÔNG bảo đảm trạng thái Auth tức thời.
-- Cần thử trực tiếp REST endpoints trong ProductStorage với token user, không dùng
-- service-role; ghi status/code và kết quả, không ghi token, key hay signed URL.
-- Việc tạo/xóa dữ liệu thử hoặc thay đổi trạng thái tài khoản cần được phê duyệt;
-- đối soát object/DB thử sau test, không xóa dữ liệu thật hoặc dọn mồ côi hàng loạt.
