-- Chạy trong phpMyAdmin (chọn đúng CSDL của website, tab SQL). Hãy Export sao lưu trước.
-- Xóa TOÀN BỘ khoản tài trợ và khoản chi, kể cả dữ liệu bạn đã tự nhập.
START TRANSACTION;
DELETE FROM expenses;
DELETE FROM donations;
UPDATE donation_requests SET donation_id = NULL;
DELETE FROM awards;
INSERT INTO app_settings (k, v) VALUES ('awards_backfill', '1') ON DUPLICATE KEY UPDATE v = '1';
COMMIT;
