-- shop-sql 2026-12-18
-- Winner Lottery tables and the current shop rows.
-- In phpMyAdmin, select the database, then Import this file.
-- From the cPanel terminal: php deploy/install.php

CREATE TABLE IF NOT EXISTS records (
    bucket VARCHAR(32) NOT NULL,
    row_id INT UNSIGNED NOT NULL,
    body LONGTEXT NOT NULL,
    PRIMARY KEY (bucket, row_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS documents (
    name VARCHAR(32) NOT NULL,
    body LONGTEXT NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS store_meta (
    name VARCHAR(64) NOT NULL,
    value VARCHAR(255) NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELETE FROM records WHERE bucket = 'customers';
INSERT INTO records (bucket, row_id, body) VALUES ('customers', 1, '{"id":1,"name":"abrha gebreamlak","phone":"251949751094","city":"","photo":null,"created_at":"2026-12-15 14:23"}');

DELETE FROM records WHERE bucket = 'numbers';
INSERT INTO records (bucket, row_id, body) VALUES ('numbers', 1, '{"id":29,"pattern_id":4,"number":"00445","status":"available","buyer_name":null,"buyer_phone":null,"method":null,"reference":null,"receipt":null,"receipt_mime":null,"bought_at":null,"approved_at":null}');
INSERT INTO records (bucket, row_id, body) VALUES ('numbers', 2, '{"id":30,"pattern_id":4,"number":"04459","status":"available","buyer_name":null,"buyer_phone":null,"method":null,"reference":null,"receipt":null,"receipt_mime":null,"bought_at":null,"approved_at":null}');
INSERT INTO records (bucket, row_id, body) VALUES ('numbers', 3, '{"id":31,"pattern_id":4,"number":"05445","status":"available","buyer_name":null,"buyer_phone":null,"method":null,"reference":null,"receipt":null,"receipt_mime":null,"bought_at":null,"approved_at":null}');
INSERT INTO records (bucket, row_id, body) VALUES ('numbers', 4, '{"id":32,"pattern_id":4,"number":"09445","status":"pending","buyer_name":"abrha gebreamlak","buyer_phone":"251949751094","method":"manual","reference":null,"receipt":"1797424010_872810cc96eadfa4d09f.png","receipt_mime":"image/png","bought_at":"2026-12-16 15:26","approved_at":null,"customer_id":1}');

DELETE FROM records WHERE bucket = 'patterns';
INSERT INTO records (bucket, row_id, body) VALUES ('patterns', 1, '{"id":4,"digits":5,"pattern":"445","prize":15000,"prize_place":"3rd","prize_description":"Car","prize_image":"assets/images/prize-car.jpg","price":15,"deadline":"2026-12-31 18:30","telebirr":"0911000001","cbe":"1000123456789","status":"open","created_at":"2026-12-15 11:23"}');

DELETE FROM records WHERE bucket = 'news';
INSERT INTO records (bucket, row_id, body) VALUES ('news', 1, '{"id":1,"title":"Saturday jackpot is ETB 18.4 million","name":"Winner Jackpot","slug":"saturday-jackpot","description":"Draw WJ-1843 is scheduled for Saturday 19 December at 20:00. The apartment and the car remain the pictures on the prize board. Check a line here after the numbers are published.","image":"assets/images/prize-apartment.jpg","published":false,"created_at":"2026-12-14 09:00","updated_at":"2026-12-14 09:00"}');
INSERT INTO records (bucket, row_id, body) VALUES ('news', 2, '{"id":2,"title":"How a paid ticket is recorded","name":"Desk note","slug":"paid-ticket-recorded","description":"A taken ticket stays unpaid until the desk marks it paid. Paid tickets keep the holder, the numbers, and the time of payment.","image":"","published":false,"created_at":"2026-12-13 16:30","updated_at":"2026-12-13 16:30"}');
INSERT INTO records (bucket, row_id, body) VALUES ('news', 3, '{"id":3,"title":"A new picture on the board","name":"Prize board","slug":"a-new-picture-on-the-board","description":"The desk added a picture for this update. It shows on the public news page.","image":"uploads/news/1797254111_a5084c84fef785a778f1.png","published":false,"created_at":"2026-12-14 16:15","updated_at":"2026-12-14 16:15"}');
INSERT INTO records (bucket, row_id, body) VALUES ('news', 4, '{"id":4,"title":"Winner","name":"News","slug":"winner","description":"Stories  StoriesStoriesStoriesStoriesStoriesStoriesStoriesStoriesStoriesStoriesStoriesStoriesStoriesStories","image":"uploads/news/1797428016_46e1182b7ad51892f711.png","published":true,"created_at":"2026-12-16 16:33","updated_at":"2026-12-16 16:33"}');
INSERT INTO records (bucket, row_id, body) VALUES ('news', 5, '{"id":5,"title":"How to book a number","name":"Desk note","slug":"how-to-book-a-number","description":"Search the ticket number, sign in with your phone, and open the number. Pay to the Telebirr, CBE, or Bank of Abyssinia account, then attach the receipt. The desk confirms the booking after it approves the file.","image":"assets/images/prize-car.jpg","published":true,"created_at":"2026-12-17 10:00","updated_at":"2026-12-17 10:00"}');
INSERT INTO records (bucket, row_id, body) VALUES ('news', 6, '{"id":6,"title":"Attach the payment receipt","name":"Payments","slug":"telebirr-and-cbe","description":"Send the ticket price to the Telebirr, CBE, or Bank of Abyssinia account on the homepage. Attach the receipt photo or PDF. The ticket stays pending until the desk approves the file. The site does not take money from a wallet.","image":"assets/images/prize-house.jpg","published":true,"created_at":"2026-12-17 14:00","updated_at":"2026-12-17 14:00"}');
INSERT INTO records (bucket, row_id, body) VALUES ('news', 7, '{"id":7,"title":"The car draw closes on 31 December","name":"Draw","slug":"car-draw-closes","description":"Numbers for the 3rd prize, the car, close on 31 December 2026 at 18:30. Booked numbers stay masked on the public list. The desk types each winner after the draw.","image":"assets/images/prize-apartment.jpg","published":true,"created_at":"2026-12-18 09:00","updated_at":"2026-12-18 09:00"}');

DELETE FROM records WHERE bucket = 'users';
INSERT INTO records (bucket, row_id, body) VALUES ('users', 1, '{"id":1,"name":"Desk Admin","phone":"0911000001","email":"desk@winnerlottery.et","city":"Addis Ababa","role":"admin","status":"active","password":"$2y$10$PiKZoMcEUdX4Sn0AmtRILeQ/nZKI4wPhJcAaMeJPqby4kFhFE3ZHi","created_at":"2026-12-01 10:00"}');
INSERT INTO records (bucket, row_id, body) VALUES ('users', 2, '{"id":2,"name":"A. Bekele","phone":"0911222333","email":"bekele@example.com","city":"Addis Ababa","role":"player","status":"active","password":"$2y$10$IIru16mX3iv9j5tVqYqBkesJLqrnGfr3Cg5bs2pfY3WccwWCouWx2","created_at":"2026-12-01 10:00"}');
INSERT INTO records (bucket, row_id, body) VALUES ('users', 3, '{"id":3,"name":"M. Tadesse","phone":"0911444555","email":"tadesse@example.com","city":"Dire Dawa","role":"player","status":"active","password":"$2y$10$9lGWOSNasGpSHl8EwjfMYuy2IldCwU4O7rStzWtAKobAMfenNJk3i","created_at":"2026-12-01 10:00"}');
INSERT INTO records (bucket, row_id, body) VALUES ('users', 4, '{"id":4,"name":"S. Alemu","phone":"0911666777","email":"alemu@example.com","city":"Bahir Dar","role":"player","status":"active","password":"$2y$10$GVV11g7QP/eodPRCHFou9ua38BeIMTCi0mMWS4VLgPCY1gSfVHiJO","created_at":"2026-12-01 10:00"}');
INSERT INTO records (bucket, row_id, body) VALUES ('users', 5, '{"id":5,"name":"H. Worku","phone":"0911888999","email":"worku@example.com","city":"Hawassa","role":"player","status":"active","password":"$2y$10$avW/iIs9oeBt73/0i9p45.YBZDU6XSxY6YwUWS9wxQZNSSQq0nQxe","created_at":"2026-12-14 16:15"}');

DELETE FROM records WHERE bucket = 'tickets';
INSERT INTO records (bucket, row_id, body) VALUES ('tickets', 1, '{"id":1,"code":"WL-24081","game":"winner-jackpot","draw":"WJ-1842","numbers":"4 11 19 23 36 44","price":50,"user_id":2,"status":"paid","created_at":"2026-12-12 11:00","taken_at":"2026-12-12 12:00","paid_at":"2026-12-12 12:20"}');
INSERT INTO records (bucket, row_id, body) VALUES ('tickets', 2, '{"id":2,"code":"WL-24082","game":"lucky-five","draw":"LF-904","numbers":"1 11 18 25 33","price":20,"user_id":3,"status":"unpaid","created_at":"2026-12-12 11:00","taken_at":"2026-12-12 12:00","paid_at":null}');
INSERT INTO records (bucket, row_id, body) VALUES ('tickets', 3, '{"id":3,"code":"WL-24083","game":"daily-fortune","draw":"DF-4413","numbers":"4 9 12 23","price":10,"user_id":4,"status":"unpaid","created_at":"2026-12-12 11:00","taken_at":"2026-12-12 12:00","paid_at":null}');
INSERT INTO records (bucket, row_id, body) VALUES ('tickets', 4, '{"id":4,"code":"WL-24084","game":"mega-gold","draw":"MG-311","numbers":"8 13 21 34 46 / 9","price":30,"user_id":2,"status":"paid","created_at":"2026-12-12 11:00","taken_at":"2026-12-12 12:00","paid_at":"2026-12-12 12:20"}');
INSERT INTO records (bucket, row_id, body) VALUES ('tickets', 5, '{"id":5,"code":"WL-24085","game":"winner-jackpot","draw":"WJ-1843","numbers":"2 8 15 27 31 46","price":50,"user_id":null,"status":"available","created_at":"2026-12-12 11:00","taken_at":null,"paid_at":null}');
INSERT INTO records (bucket, row_id, body) VALUES ('tickets', 6, '{"id":6,"code":"WL-24086","game":"lucky-five","draw":"LF-905","numbers":"3 7 14 20 28","price":20,"user_id":4,"status":"unpaid","created_at":"2026-12-12 11:00","taken_at":"2026-12-12 12:00","paid_at":null}');
INSERT INTO records (bucket, row_id, body) VALUES ('tickets', 7, '{"id":7,"code":"WL-24087","game":"daily-fortune","draw":"DF-4414","numbers":"1 5 9 18","price":10,"user_id":null,"status":"available","created_at":"2026-12-12 11:00","taken_at":null,"paid_at":null}');
INSERT INTO records (bucket, row_id, body) VALUES ('tickets', 8, '{"id":8,"code":"WL-24088","game":"mega-gold","draw":"MG-312","numbers":"6 12 19 33 41 / 4","price":30,"user_id":3,"status":"paid","created_at":"2026-12-12 11:00","taken_at":"2026-12-12 12:00","paid_at":"2026-12-12 12:20"}');

DELETE FROM documents WHERE name = 'settings';
INSERT INTO documents (name, body) VALUES ('settings', '{"prices":[{"id":1,"name":"Standard","amount":15},{"id":2,"name":"Regular","amount":50},{"id":3,"name":"Premium","amount":100}],"images":[{"id":1,"file":"assets/images/prize-apartment.jpg","caption":"Apartment","alt":"A modern apartment building in warm evening light"},{"id":2,"file":"assets/images/prize-house.jpg","caption":"House","alt":"A stone house behind a garden wall"},{"id":3,"file":"assets/images/prize-car.jpg","caption":"Car","alt":"A dark green sedan on a tree-lined street"}],"telebirr":"0911000001","cbe":"1000123456789","boa":""}');

