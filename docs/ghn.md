# Tính phí GHN khi đặt hàng

## Cấu hình

Đặt các biến sau trong `.env` của Laravel và chạy `php artisan config:clear` sau khi thay đổi.

```dotenv
GHN_ENABLED=true
GHN_SANDBOX=true
GHN_TOKEN=
GHN_SHOP_ID=
GHN_DEFAULT_UNIT_WEIGHT_GRAMS=0
```

Điền token và ID cửa hàng cùng môi trường. Địa chỉ lấy hàng mặc định là địa chỉ đăng ký của shop trên GHN. Dùng tài khoản thử nghiệm trước. Khi vận hành, đặt `GHN_SANDBOX=false` và thay bằng thông tin production. Không đưa token vào biến VITE hoặc commit file .env.

Lấy `GHN_SHOP_ID` từ trường `_id` của cửa hàng đang hoạt động trong [danh sách shop GHN](https://developer.ghn.vn/vi/docs/shop/get-shop). Trường `client_id` là mã tài khoản. Nếu gặp 401, kiểm tra token và môi trường. Nếu tải được khu vực nhưng báo phí trả `SHOP_INFO_ERROR`, kiểm tra và cập nhật địa chỉ lấy hàng của cửa hàng trên GHN.

Khi `GHN_ENABLED=false`, cửa hàng vẫn dùng bảng phí cũ. Khi đã bật, nếu GHN gặp lỗi hoặc thiếu cấu hình, hệ thống dừng báo giá và cho khách thử lại. Chưa tạo vận đơn GHN.

## Dữ liệu hàng hóa

Trước khi triển khai lên database mới, chạy [SQL địa chỉ và GHN](../database/sql/bo_sung_thong_tin_ghn.sql) trên PostgreSQL đã có các bảng cửa hàng. Form cần các cột tên và mã khu vực kể cả khi tắt GHN. Script bỏ qua cột đã có.

Kiểm tra khối lượng trong trang quản trị biến thể. Cân một đơn vị bán lẻ gồm cả bao bì, ví dụ cả lốc nếu bán theo lốc. Hệ thống nhân gram với số lượng và hệ số quy đổi thùng của giỏ hàng. Không suy ra gram từ ml.

```sql
SELECT id, ma_sku, ten_bien_the, don_vi_tinh, khoi_luong_gram
FROM bien_the_san_pham
WHERE COALESCE(khoi_luong_gram, 0) <= 0
ORDER BY ma_sku;
```

Giá trị dự phòng 0 chặn báo giá khi thiếu khối lượng. Chỉ đặt số gram dương nếu cửa hàng chấp nhận ước tính chung cho mỗi đơn vị bán lẻ thiếu cân nặng. Phí hiện tính theo một kiện, chưa xét kích thước quy đổi, khai giá hay phụ phí COD. Cần kiểm tra thực tế với kiện cồng kềnh và hàng từ 20 kg.

## Địa chỉ giao hàng

- GET `tai-khoan` trả về `ghn` và danh sách địa chỉ. Checkout chọn địa chỉ có `la_mac_dinh`, điền tên người nhận và số điện thoại, rồi báo phí khi đủ địa chỉ. Khách có thể chọn địa chỉ khác hoặc nhập mới.
- POST `dia-chi` và PATCH `dia-chi/{id}` nhận `ten_nguoi_nhan`, `so_dien_thoai`, `dia_chi` (số nhà, tên đường), `la_mac_dinh`. Khi bật GHN, gửi thêm `ghn_province_id` và `ghn_ward_id`. Máy chủ tra tên tỉnh/thành và phường/xã từ mã đã kiểm tra. Khi tắt GHN, form gửi tên `tinh_thanh`, `phuong_xa` nhập tay. Đổi khu vực bằng tay sẽ xóa mã GHN cũ.
- Khi bật GHN, địa chỉ cũ thiếu mã cần chọn lại khu vực. Kiểm tra phần địa chỉ chi tiết để tránh lặp địa danh. Sửa trong sổ địa chỉ nếu muốn cập nhật bản cũ.
- Khi đặt đơn, checkout dùng `address`, `province_id`, `ward_id` khi bật GHN hoặc `address`, `tinh_thanh`, `phuong_xa` khi tắt. Đơn lưu địa chỉ đầy đủ ở `dia_chi_giao_hang` kèm tên và mã khu vực nếu có. Các thay đổi trong sổ địa chỉ sau đó không sửa đơn cũ.
- Khách đã đăng nhập có thể gửi `save_address=true` để thêm địa chỉ mới khi đặt đơn thành công, kèm `make_default=true` nếu muốn thay địa chỉ mặc định. Mặc định cả hai đều tắt.

## API cửa hàng

Các đường dẫn dưới đây có tiền tố `/api/cua-hang`.

1. POST `dat-hang/bao-gia` với `items` trả tiền hàng. Khi `ghn=true` và chưa có địa chỉ, `shipping=[]` nghĩa là chưa báo phí.
2. GET `dat-hang/khu-vuc` lấy tỉnh/thành. Thêm `?province_id=1000001` để lấy phường/xã. Danh mục được lưu đệm 24 giờ.
3. POST lại `dat-hang/bao-gia` với địa chỉ như ví dụ dưới. Máy chủ ghép tên phường và tỉnh theo mã GHN, gửi địa chỉ cùng khối lượng để tính phí. Phí khách trả ở `shipping.standard`, bằng 0 nếu tiền hàng trước giảm từ 1.000.000 đồng.
4. Gửi cùng thông tin địa chỉ khi yêu cầu OTP và đặt hàng. Dùng `shipping=standard` và `expected_total = discounted_subtotal + shipping.standard`. Nếu tổng thay đổi, lấy báo giá mới và để khách xác nhận lại. Giữ nguyên request_id khi thử lại cùng đơn.

```json
{
  "items": ["1:LE"],
  "province_id": 1000001,
  "ward_id": 1003646,
  "address": "15 Thùy Vân"
}
```

Tài liệu GHN về [tỉnh/thành](https://developer.ghn.vn/vi/docs/master-data/get-province-new), [phường/xã](https://developer.ghn.vn/vi/docs/master-data/get-ward-new) và [tính phí](https://developer.ghn.vn/vi/docs/order/calculate-fee).
