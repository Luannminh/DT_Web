-- Cập nhật thư viện đã có đủ 3 ảnh chính của các quy cách.
BEGIN;
DELETE FROM public.hinh_anh_san_pham h USING public.san_pham p
WHERE h.id_san_pham = p.id AND p.duong_dan = 'okinawa-rong-nho-tach-nuoc'
  AND h.url_hinh_anh IN (
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08821.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08822.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08823.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08824.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08825.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 240gr/DSC09611.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 240gr/DSC09612.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 240gr/DSC09614.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Túi zip 100gr/Bản sao của Bản sao của DSC00903.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Túi zip 100gr/Bản sao của Bản sao của DSC00904.jpg',
    '/image/AnhSanPham/Rong nho tách nước Okinawa/Túi zip 100gr/Bản sao của Bản sao của DSC00905.jpg'
  );

UPDATE public.hinh_anh_san_pham h
SET thu_tu = a.pos, la_anh_chinh = (a.pos = 1), van_ban_thay_the = p.ten || ' - ' || a.ten
FROM public.san_pham p, (VALUES
    (1, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 100gr/DSC08820.jpg', 'Hộp 100g (5 gói)'),
    (2, '/image/AnhSanPham/Rong nho tách nước Okinawa/Hộp 240gr/DSC08812.jpg', 'Hộp 240g (12 gói)'),
    (3, '/image/AnhSanPham/Rong nho tách nước Okinawa/Túi zip 100gr/Bản sao của Bản sao của DSC00902.jpg', 'Túi zip 100g')
) AS a(pos, url, ten)
WHERE p.duong_dan = 'okinawa-rong-nho-tach-nuoc' AND h.id_san_pham = p.id AND h.url_hinh_anh = a.url;
COMMIT;
