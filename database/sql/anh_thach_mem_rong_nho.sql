BEGIN;
WITH anh AS (
    SELECT p.id AS id_san_pham, a.pos, a.url, p.ten || ' - ' || a.ten AS alt
    FROM public.san_pham p, (VALUES
        (1, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC00069.jpg', 'Hộp kèm túi xoài và dâu'),
        (2, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC00070.jpg', 'Mặt trước hộp'),
        (3, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC01985.jpg', 'Vị cam'),
        (4, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC01995.jpg', 'Vị dâu'),
        (5, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/vi-vai.jpg', 'Vị vải'),
        (6, '/image/AnhSanPham/OKINAWA Thạch mềm rong nho 4 vị/Bản sao của Bản sao của DSC01990.jpg', 'Vị xoài')
    ) AS a(pos, url, ten)
    WHERE p.duong_dan = 'thach-mem-rong-nho-4-vi'
), da_cap_nhat AS (
    UPDATE public.hinh_anh_san_pham h
    SET thu_tu = a.pos, la_anh_chinh = (a.pos = 1), van_ban_thay_the = a.alt
    FROM anh a
    WHERE h.id_san_pham = a.id_san_pham AND h.url_hinh_anh = a.url
    RETURNING h.url_hinh_anh
)
INSERT INTO public.hinh_anh_san_pham (id_san_pham, url_hinh_anh, van_ban_thay_the, la_anh_chinh, thu_tu)
SELECT id_san_pham, url, alt, pos = 1, pos FROM anh
WHERE NOT EXISTS (SELECT 1 FROM da_cap_nhat WHERE url_hinh_anh = anh.url);
COMMIT;
