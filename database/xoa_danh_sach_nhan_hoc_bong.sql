-- phpMyAdmin > chọn CSDL > tab SQL. Hãy Export sao lưu trước.
START TRANSACTION;
DELETE FROM awards;
INSERT INTO app_settings (k, v) VALUES ('awards_backfill', '1') ON DUPLICATE KEY UPDATE v = '1';
COMMIT;
