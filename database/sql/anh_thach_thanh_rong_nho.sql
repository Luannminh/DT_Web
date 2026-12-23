BEGIN;
DELETE FROM public.hinh_anh_san_pham h USING public.san_pham p
WHERE h.id_san_pham = p.id AND p.duong_dan = 'thach-thanh-rong-nho'
  AND h.url_hinh_anh IN (
    '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00899.jpg',
    '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00901.jpg',
    '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/f57d3bea-0e55-4001-9871-76473fd07bc6.jfif'
  );

UPDATE public.hinh_anh_san_pham h
SET thu_tu = a.pos, la_anh_chinh = (a.pos = 1), van_ban_thay_the = p.ten || ' - ' || a.ten
FROM public.san_pham p, (VALUES
    (1, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/DSC01975.jpg', 'Hộp kèm ba vị'),
    (2, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00896.jpg', 'Hộp 15 cây'),
    (3, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00894.jpg', 'Vị dâu'),
    (4, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00897.jpg', 'Vị táo xanh'),
    (5, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/Bản sao của Bản sao của DSC00900.jpg', 'Vị xoài'),
    (6, '/image/AnhSanPham/OKINAWA Thạch rong nho 3 vị/DSC01706.jpg', 'Túi lưới')
) AS a(pos, url, ten)
WHERE p.duong_dan = 'thach-thanh-rong-nho' AND h.id_san_pham = p.id AND h.url_hinh_anh = a.url;
COMMIT;
