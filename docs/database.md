# Đối chiếu `database/sql/data_mau.sql` với các migration

Tài liệu này ghi lại kết quả so sánh schema trong bản dump [`data_mau.sql`](../database/sql/data_mau.sql)
(pg_dump PostgreSQL 19) với thư mục [`database/migrations`](../database/migrations) và các migration
được bổ sung để `php artisan migrate` có thể dựng đủ schema cửa hàng trên database trống.

## 1. Kết quả trước khi bổ sung

Trước khi có các migration `2026_12_09_*`, migration chỉ tạo được các bảng khung của Laravel và ba
bảng nghiệp vụ. Toàn bộ schema còn lại chỉ tồn tại trong `data_mau.sql` hoặc trong các script SQL
chạy tay ở `database/sql/`, nên một database trống không thể chạy được ứng dụng.

| Có trong `data_mau.sql` | Trước khi bổ sung | Sau khi bổ sung |
| --- | --- | --- |
| 7 kiểu ENUM (`kieu_vai_tro`, `kieu_trang_thai_don_hang`, `kieu_trang_thai_hoa_don`, `kieu_giao_dich_kho`, `loai_giam_gia`, `phuong_thuc_thanh_toan`, `trang_thai_thanh_toan`) | Không có migration | `2026_12_09_010000_create_store_enum_types` |
| `quan_tri_vien` | Không có migration | `2026_12_09_020000_create_quan_tri_vien_table` |
| `danh_muc`, `san_pham`, `bien_the_san_pham`, `hinh_anh_san_pham` | Không có migration | `2026_12_09_030000_create_catalog_tables` |
| `khach_hang`, `dia_chi_khach_hang`, `gio_hang`, `chi_tiet_gio_hang`, `danh_gia` | Không có migration | `2026_12_09_040000_create_customer_tables` |
| `khuyen_mai`, `don_hang`, `chi_tiet_don_hang`, `lich_su_trang_thai_don_hang` | Không có migration | `2026_12_09_050000_create_promotion_and_order_tables` |
| `hoa_don`, `chi_tiet_hoa_don` | Không có migration | `2026_12_09_060000_create_invoice_tables` |
| `lo_hang`, `giao_dich_kho` | Không có migration | `2026_12_09_070000_create_inventory_tables` |
| `dia_chi_khach_hang`/`don_hang` có cột GHN (`tinh_thanh`, `phuong_xa`, `ghn_*`) | Chỉ có `database/sql/bo_sung_thong_tin_ghn.sql` chạy tay | Có trong hai migration bảng khách hàng và đơn hàng |
| `thanh_toan`, `giao_dich_thanh_toan`, `don_hang.ngay_thanh_toan` | `2026_12_17_130000_create_payments` | Không đổi |
| `khuyen_mai.pham_vi_ap_dung`, `don_hang.id_khuyen_mai_van_chuyen`, `ma_khuyen_mai_van_chuyen`, `tien_giam_van_chuyen` | `2026_12_17_150000_add_shipping_vouchers` | Không đổi |
| `bien_the_san_pham.id_anh_chinh` | `2026_12_23_120000_add_variant_primary_image` | Không đổi |
| Bảng khung: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens`, `migrations`, `products` | Migration Laravel mặc định | Không đổi |

## 2. Phần có trong migration nhưng không có trong `data_mau.sql`

Bản dump được tạo tại batch 5, trước bốn migration dưới đây, nên các phần này **không** được khai báo
lại trong migration mới (tránh tạo trùng cột/bảng):

| Đối tượng | Migration tạo ra |
| --- | --- |
| `banners` | `2026_12_24_090000_create_banners_table` |
| `khuyen_mai.hien_thi_tai_khoan` | `2026_12_24_100000_create_customer_vouchers` |
| `voucher_da_luu` | `2026_12_24_100000_create_customer_vouchers` |
| `bien_the_san_pham.id_anh_chinh` | `2026_12_23_120000_add_variant_primary_image` |

Vì vậy khi dựng database mới bằng `php artisan migrate`, schema cuối cùng là **hợp** của
`data_mau.sql` và bốn migration trên.

## 3. Quy ước của các migration mới

- **Chỉ PostgreSQL.** Các migration dùng DDL gốc của PostgreSQL (`CREATE TYPE`, cột sinh
  `GENERATED ALWAYS AS ... STORED`, `timestamptz`, ràng buộc `CHECK`). Bộ kiểm thử dùng SQLite in-memory
  và tự dựng bảng trong `tests/Concerns`, không chạy các migration này.
- **Chạy được khi đối tượng đã tồn tại.** Mọi migration trong dự án (kể cả các migration khung của
  Laravel và các migration nâng cấp trước đây) đều kiểm tra trước khi tạo:
  - bảng: `CREATE TABLE IF NOT EXISTS ...` hoặc `Schema::hasTable()`;
  - chỉ mục: `CREATE INDEX IF NOT EXISTS ...`;
  - cột: `Schema::hasColumn()` trước khi `ADD COLUMN`;
  - kiểu ENUM: khối `DO $$ ... CREATE TYPE ... END $$` kiểm tra `pg_type`;
  - ràng buộc `CHECK`: khối `DO $$ ... END $$` kiểm tra `pg_constraint`;
  - bảng `banners` kèm dữ liệu mẫu: bỏ qua toàn bộ khi bảng đã có, không chèn trùng banner.
  Vì vậy `php artisan migrate` trên database khôi phục từ `data_mau.sql` (kể cả khi bảng
  `migrations` bị xoá) chỉ ghi nhận lịch sử migration và tạo phần còn thiếu, không báo lỗi
  "already exists" và không ghi đè dữ liệu đang có.

  Lưu ý: bỏ qua nghĩa là **không sửa** cấu trúc đã tồn tại. Nếu database cũ thiếu cột GHN thì vẫn
  chạy [`bo_sung_thong_tin_ghn.sql`](../database/sql/bo_sung_thong_tin_ghn.sql) một lần.
- **Đúng thứ tự phụ thuộc.** Timestamp `2026_12_09_010000` … `2026_12_09_070000` nằm trước
  `2026_12_17_130000_create_payments` vì migration thanh toán `ALTER TABLE don_hang` và tạo bảng
  tham chiếu tới `don_hang`. Bảng `quan_tri_vien` được tạo sớm vì `hoa_don`, `giao_dich_kho` và
  `lich_su_trang_thai_don_hang` tham chiếu tới nó.
- **Giữ nguyên cột sinh và ràng buộc.** `don_hang.tong_tien`, `chi_tiet_don_hang.thanh_tien`,
  `hoa_don.tong_thanh_toan`, `chi_tiet_hoa_don.tien_truoc_thue/tien_thue/thanh_tien` và toàn bộ
  `CHECK` (SĐT `^0[0-9]{9}$`, hóa đơn ISSUED/CANCELLED, đơn vị tiền tệ VND, `quan_tri_vien` chỉ ADMIN,
  đơn vị giỏ hàng `LE`/`THUNG`) được giữ như bản dump để số liệu không lệch.
- **`id` dùng `GENERATED ALWAYS AS IDENTITY`** giống bản dump. Ứng dụng chèn dữ liệu bằng
  `insertGetId()` nên không truyền `id`; khi cần nhập lại dữ liệu có `id` cố định thì dùng
  `OVERRIDING SYSTEM VALUE` như `data_mau.sql`.
- **Rollback có bảo vệ.** `down()` chỉ xoá bảng khi bảng rỗng; nếu còn dữ liệu, migration ném
  `LogicException` thay vì xoá âm thầm. Kiểu ENUM chỉ bị xoá khi không còn cột nào sử dụng.

## 4. Chạy trên database đã có dữ liệu

Không cần xoá database hay bảng `migrations`; chỉ cần chạy:

```powershell
php artisan migrate --pretend
php artisan migrate
```

Migration nào có đối tượng rồi thì bỏ qua, migration nào còn thiếu thì tạo. `down()` của các
migration mới chỉ xoá bảng rỗng; các migration nâng cấp cũ vẫn giữ nguyên hành vi cũ (ví dụ
`create_payments` luôn từ chối rollback để bảo toàn lịch sử thanh toán).

## 5. Kiểm tra sau khi migrate

```powershell
php artisan migrate:status
php artisan db:show
```

Trên pgAdmin 4, tại **Schemas > public** cần thấy 18 bảng nghiệp vụ mới, 7 kiểu ENUM trong
**Types**, cùng các bảng Laravel và bốn bảng của migration sau (`banners`, `voucher_da_luu`,
`thanh_toan`, `giao_dich_thanh_toan`).

Với database cũ đã có sẵn bảng nhưng thiếu cột GHN, vẫn chạy
[`bo_sung_thong_tin_ghn.sql`](../database/sql/bo_sung_thong_tin_ghn.sql) một lần; script bỏ qua cột đã có.
