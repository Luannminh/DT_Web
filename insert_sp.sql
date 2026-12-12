-- PostgreSQL seed: 17 products, 43 SKUs; no barcode.
-- Based on Dac_ta_database_rut_gon.docx, not verified against dt_webshop_schema.
BEGIN;

INSERT INTO danh_muc (ten, duong_dan, thu_tu) VALUES
('Yến chưng', 'yen-chung', 1),
('Sữa yến', 'sua-yen', 2),
('Yến tươi', 'yen-tuoi', 3),
('Rong nho', 'rong-nho', 4),
('Thạch rong nho', 'thach-rong-nho', 5),
('Chè yến', 'che-yen', 6),
('Nước trái cây yến sào', 'nuoc-trai-cay-yen-sao', 7)
ON CONFLICT (duong_dan) DO NOTHING;

CREATE TEMP TABLE seed_sp (nhom integer PRIMARY KEY, ten text, slug text, dm text, thuong_hieu text) ON COMMIT DROP;
INSERT INTO seed_sp VALUES
(1,'KhaNest - Yến chưng đường phèn 70ml','khanest-yen-chung-duong-phen','yen-chung','KhaNest'),
(2,'KhaNest - Yến chưng dành cho trẻ em Taurine + Lysine','khanest-yen-tre-em-taurine-lysine','yen-chung','KhaNest'),
(3,'KhaNest - Yến chưng dành cho trẻ em Canxi','khanest-yen-tre-em-canxi','yen-chung','KhaNest'),
(4,'DTNest - Yến chưng đường phèn 70ml','dtnest-yen-chung-duong-phen','yen-chung','DTNest'),
(5,'DTNest - Hộp quà yến chưng đường phèn','dtnest-hop-qua-yen-duong-phen','yen-chung','DTNest'),
(6,'DTNest - Yến chưng dành cho trẻ em 70ml','dtnest-yen-tre-em','yen-chung','DTNest'),
(7,'DTNest - Yến chưng không đường 70ml','dtnest-yen-khong-duong','yen-chung','DTNest'),
(8,'DTNest - Yến chưng đường phèn tứ vị 70ml','dtnest-yen-tu-vi','yen-chung','DTNest'),
(9,'DTNest - Yến chưng đông trùng hạ thảo 70ml','dtnest-yen-dong-trung-ha-thao','yen-chung','DTNest'),
(10,'DTNest - TPBS Sữa yến dành cho trẻ em 70ml','dtnest-sua-yen-tre-em','sua-yen','DTNest'),
(11,'DTNest - Yến tươi','dtnest-yen-tuoi','yen-tuoi','DTNest'),
(12,'Okinawa - Rong nho tách nước','okinawa-rong-nho-tach-nuoc','rong-nho','Okinawa'),
(13,'Thạch thanh rong nho','thach-thanh-rong-nho','thach-rong-nho',NULL),
(14,'Chè yến','che-yen-chen','che-yen',NULL),
(15,'Hộp chè yến cao cấp','hop-che-yen-cao-cap','che-yen',NULL),
(16,'Thạch mềm rong nho 4 vị','thach-mem-rong-nho-4-vi','thach-rong-nho',NULL),
(17,'Baby Joy - Nước trái cây yến sào rong nho','baby-joy-nuoc-trai-cay-yen-sao-rong-nho','nuoc-trai-cay-yen-sao','Baby Joy');

INSERT INTO san_pham (id_danh_muc, ten, duong_dan, thuong_hieu)
SELECT d.id, s.ten, s.slug, s.thuong_hieu FROM seed_sp s JOIN danh_muc d ON d.duong_dan=s.dm ORDER BY s.nhom
ON CONFLICT (duong_dan) DO NOTHING;

-- ml: per individual jar; grams: total stated package weight.
-- so_luong_dong_goi: number of inner units in a retail pack; 1 when sold as one unit or count unknown.
-- Missing carton information is NULL. No invented stock or images.
CREATE TEMP TABLE seed_bt (stt integer PRIMARY KEY, nhom integer REFERENCES seed_sp(nhom), sku text UNIQUE, ten text, dvt text, vi text, gram numeric, ml numeric, sl integer, qc text, thung numeric, le numeric, chua_vat numeric) ON COMMIT DROP;
INSERT INTO seed_bt VALUES
(1,1,'KN-YDP70','Hũ 70ml','Hũ',NULL,NULL,70,1,'90 Hũ/Thùng',3330000,37000,34259),
(2,1,'KN-YDP70L6','Lốc 6 hũ','Lốc',NULL,NULL,70,6,'16 Lốc/Thùng',3456000,216000,200000),
(3,1,'KN-YDP70HQ','Hộp quà 6 hũ','Hộp',NULL,NULL,70,6,'8 Hộp/Thùng',1920000,240000,222222),
(4,2,'KN-YKT70','Hũ','Hũ',NULL,NULL,NULL,1,'90 Hũ/Thùng',3420000,38000,35185),
(5,2,'KN-YKT70L6','Lốc 6 hũ','Lốc',NULL,NULL,NULL,6,'16 Lốc/Thùng',3648000,228000,211111),
(6,3,'KN-YKC70','Hũ','Hũ',NULL,NULL,NULL,1,'90 Hũ/Thùng',3420000,38000,35185),
(7,3,'KN-YKC70L6','Lốc 6 hũ','Lốc',NULL,NULL,NULL,6,'16 Lốc/Thùng',3648000,228000,211111),
(8,4,'DT-YDP70','Hũ 70ml','Hũ',NULL,NULL,70,1,'60 Hũ/Thùng',2700000,45000,41667),
(9,4,'DT-YDP70C','Khay màng co 6 hũ','Khay',NULL,NULL,70,6,'18 Khay/Thùng',4572000,254000,235185),
(10,4,'DT-YDP70L6','Lốc 6 hũ','Lốc',NULL,NULL,70,6,'20 Lốc/Thùng',5280000,264000,244444),
(11,5,'DT-YDP70HQ','Hộp quà 6 hũ','Hộp',NULL,NULL,70,6,'6 Hộp/Thùng',1740000,290000,268519),
(12,6,'DT-YK70','Hũ 70ml','Hũ',NULL,NULL,70,1,'60 Hũ/Thùng',2760000,46000,42593),
(13,6,'DT-YK70C','Khay màng co 6 hũ','Khay',NULL,NULL,70,6,'18 Khay/Thùng',4788000,266000,246296),
(14,6,'DT-YK70L6','Lốc 6 hũ','Lốc',NULL,NULL,70,6,'20 Lốc/Thùng',5520000,276000,255556),
(15,6,'DT-YK70HQ','Hộp quà 6 hũ','Hộp',NULL,NULL,70,6,'6 Hộp/Thùng',1776000,296000,274074),
(16,7,'DT-YKD70','Hũ 70ml','Hũ',NULL,NULL,70,1,'60 Hũ/Thùng',2700000,45000,41667),
(17,7,'DT-YKD70HQ','Hộp quà 6 hũ','Hộp',NULL,NULL,70,6,'6 Hộp/Thùng',1740000,290000,268519),
(18,8,'DT-YTV70','Hũ 70ml','Hũ','Tứ vị',NULL,70,1,'60 Hũ/Thùng',3000000,50000,46296),
(19,8,'DT-YTV70L6','Lốc 6 hũ','Lốc','Tứ vị',NULL,70,6,'20 Lốc/Thùng',6000000,300000,277778),
(20,8,'DT-YTV70HQ','Hộp quà 6 hũ','Hộp','Tứ vị',NULL,70,6,'6 Hộp/Thùng',1920000,320000,296296),
(21,9,'DT-YDT70','Hũ 70ml','Hũ',NULL,NULL,70,1,'60 Hũ/Thùng',3600000,60000,55556),
(22,9,'DT-YDT70L6','Lốc 6 hũ','Lốc',NULL,NULL,70,6,'20 Lốc/Thùng',7200000,360000,333333),
(23,9,'DT-YDT70HQ','Hộp quà 6 hũ','Hộp',NULL,NULL,70,6,'6 Hộp/Thùng',2280000,380000,351852),
(24,10,'DT-STK70','Hũ 70ml','Hũ',NULL,NULL,70,1,'60 Hũ/Thùng',3600000,60000,55556),
(25,10,'DT-STK70C4','Khay màng co 4 hũ','Khay',NULL,NULL,70,4,'27 Khay/Thùng',6210000,230000,212963),
(26,11,'DT-YT800','Thố 800g','Thố',NULL,800,NULL,1,'18 Thố/Thùng',21600000,1200000,1111111),
(27,12,'DT-RT100','Túi zip 100g','Túi',NULL,100,NULL,1,'50 Túi/Thùng',3500000,70000,64815),
(28,12,'DT-RH100','Hộp 100g (5 gói)','Hộp',NULL,100,NULL,5,'60 Hộp/Thùng',5100000,85000,78704),
(29,12,'DT-RH240','Hộp 240g (12 gói)','Hộp',NULL,240,NULL,12,'40 Hộp/Thùng',7600000,190000,175926),
(30,13,'TTRN','Hộp 15 cây','Hộp',NULL,NULL,NULL,15,'28 Hộp/Thùng',1960000,70000,64815),
(31,13,'TTRN500','500g','Phần',NULL,500,NULL,1,NULL,NULL,60000,55556),
(32,13,'TTRN1000','1000g','Phần',NULL,1000,NULL,1,NULL,NULL,120000,111111),
(33,14,'CYRN','Chén rong nho','Chén','Rong nho',NULL,NULL,1,'45 Chén/Thùng',4950000,110000,101852),
(34,14,'CYNV','Chén ngũ vị','Chén','Ngũ vị',NULL,NULL,1,'45 Chén/Thùng',4950000,110000,101852),
(35,15,'HCYTT','Hộp Premium 4 chén (2 rong nho, 2 ngũ vị)','Hộp',NULL,NULL,NULL,4,'6 Hộp/Thùng',3600000,600000,555556),
(36,15,'CYH4','Hộp cao cấp 4 chén (2 rong nho, 2 ngũ vị)','Hộp',NULL,NULL,NULL,4,'6 Hộp/Thùng',2880000,480000,444444),
(37,15,'CYH2','Hộp 2 chén (1 rong nho, 1 ngũ vị)','Hộp',NULL,NULL,NULL,2,'12 Hộp/Thùng',3000000,250000,231481),
(38,16,'TM4V','Hộp 4 vị','Hộp','4 vị',NULL,NULL,1,'12 Hộp/Thùng',2592000,216000,200000),
(39,17,'BJVD','Hộp vị dâu','Hộp','Dâu',NULL,NULL,1,'10 Hộp/Thùng',3000000,300000,277778),
(40,17,'BJVDL','Hộp vị dưa lưới','Hộp','Dưa lưới',NULL,NULL,1,'10 Hộp/Thùng',3000000,300000,277778),
(41,17,'BJVX','Hộp vị xoài','Hộp','Xoài',NULL,NULL,1,'10 Hộp/Thùng',3000000,300000,277778),
(42,17,'BJVV','Hộp vị vải','Hộp','Vải',NULL,NULL,1,'10 Hộp/Thùng',3000000,300000,277778),
(43,17,'BJVVQ','Hộp vị việt quất','Hộp','Việt quất',NULL,NULL,1,'10 Hộp/Thùng',3000000,300000,277778);

INSERT INTO bien_the_san_pham (id_san_pham, ma_sku, ten_bien_the, don_vi_tinh, huong_vi, khoi_luong_gram, the_tich_ml, so_luong_dong_goi, quy_cach_dong_goi, gia_thung, gia_ban_le, gia_ban_le_chua_vat)
SELECT p.id,b.sku,b.ten,b.dvt,b.vi,b.gram,b.ml,b.sl,b.qc,b.thung,b.le,b.chua_vat
FROM seed_bt b JOIN seed_sp s ON s.nhom=b.nhom JOIN san_pham p ON p.duong_dan=s.slug ORDER BY b.stt
ON CONFLICT (ma_sku) DO NOTHING;

-- Verify this seed's products/SKUs, not totals of unrelated existing data.
SELECT s.nhom,p.ten,count(b.id) AS so_bien_the
FROM seed_sp s JOIN san_pham p ON p.duong_dan=s.slug
JOIN seed_bt t ON t.nhom=s.nhom
LEFT JOIN bien_the_san_pham b ON b.ma_sku=t.sku AND b.id_san_pham=p.id
GROUP BY s.nhom,p.ten ORDER BY s.nhom;

DO $$ BEGIN
 IF (SELECT count(*) FROM seed_bt t JOIN seed_sp s ON s.nhom=t.nhom JOIN san_pham p ON p.duong_dan=s.slug JOIN bien_the_san_pham b ON b.ma_sku=t.sku AND b.id_san_pham=p.id) <> 43 THEN
 RAISE EXCEPTION 'Seed validation failed: missing SKU or SKU belongs to another product';
 END IF;
END $$;
COMMIT;
