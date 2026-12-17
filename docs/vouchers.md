# Quản lý voucher

Đăng nhập trang quản trị và chọn **Voucher** để mở `/admin/khuyen-mai`. Tìm theo mã hoặc tên và lọc theo trạng thái bật/tắt. Mã đang bật vẫn có thể chưa bắt đầu, hết hạn hoặc hết lượt.

Chọn **Thêm voucher** hoặc **Sửa** để nhập mức giảm, điều kiện và thời gian theo giờ Việt Nam. Để trống mức giảm tối đa hoặc giới hạn lượt dùng nếu không muốn giới hạn. Với mã đã gắn vào đơn hàng, dùng **Tắt** để ngừng áp dụng. Hệ thống vẫn giữ mã trên các đơn cũ.

## API voucher

Gửi JSON với `Accept: application/json`. Các API quản trị yêu cầu Bearer token có quyền admin.

| Phương thức | Đường dẫn | Kết quả |
| --- | --- | --- |
| GET | /api/admin/khuyen-mai?q=SALE&dang_hoat_dong=1&page=1 | Tìm theo mã hoặc tên, 10 mã mỗi trang. Các bộ lọc đều tùy chọn |
| POST | /api/admin/khuyen-mai | Tạo mã, trả về 201 |
| GET | /api/admin/khuyen-mai/{id} | Xem chi tiết |
| PATCH | /api/admin/khuyen-mai/{id} | Chỉ gửi trường cần sửa |
| PATCH | /api/admin/khuyen-mai/{id}/trang-thai | Gửi `{"dang_hoat_dong":false}` để tắt, dùng true để bật |
| DELETE | /api/admin/khuyen-mai/{id} | 204 nếu đã xóa, 409 nếu đã dùng hoặc có đơn tham chiếu |

## Tạo voucher

```json
{
  "ma": "SALE10",
  "ten": "Giảm 10%",
  "loai_giam_gia": "PERCENTAGE",
  "gia_tri_giam": 10,
  "gia_tri_don_toi_thieu": 200000,
  "muc_giam_toi_da": 50000,
  "gioi_han_su_dung": 100,
  "ngay_bat_dau": "2026-12-01T00:00:00+07:00",
  "ngay_ket_thuc": "2027-01-01T00:00:00+07:00",
  "dang_hoat_dong": true
}
```

Mã được chuyển thành chữ hoa. Dùng `FIXED_AMOUNT` để giảm số tiền nguyên đồng. Mức trần và giới hạn lượt dùng toàn hệ thống có thể đặt null. Mã có hiệu lực từ lúc bắt đầu đến trước lúc kết thúc. Gửi thời gian có múi giờ như mẫu hoặc dạng UTC kết thúc bằng Z.

## Kiểm tra và đặt hàng

Giữ cookie phiên giỏ hàng và gửi CSRF token như khi đặt hàng. Gọi `POST /api/cua-hang/khuyen-mai/kiem-tra` với khóa sản phẩm trong giỏ.

```json
{"items":["1:LE"],"ma_khuyen_mai":"SALE10"}
```

`POST /api/cua-hang/dat-hang/bao-gia` nhận cùng dữ liệu và cho phép bỏ mã. Báo giá trả về `subtotal` trước giảm, `tien_giam_gia`, `discounted_subtotal` sau giảm và `shipping` theo phương thức. Điều kiện miễn phí vận chuyển dựa trên tiền hàng trước giảm.

Khi gọi `POST /api/cua-hang/dat-hang`, thêm `ma_khuyen_mai` vào dữ liệu đặt hàng và gửi `expected_total = discounted_subtotal + shipping[phương thức đã chọn]`. Mỗi đơn dùng một mã. Máy chủ tính lại giá và kiểm tra lượt dùng trong giao dịch đặt hàng. Nếu nhận 422, kiểm tra `errors.ma_khuyen_mai` hoặc `errors.expected_total` và lấy lại báo giá. Khi gửi lại cùng đơn, giữ nguyên phiên và `request_id`. Hủy đơn thành công sẽ hoàn một lượt.
