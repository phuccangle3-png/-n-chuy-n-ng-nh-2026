<?php
/* Danh sách giấy tờ gửi cho sinh viên khi hồ sơ được duyệt.
   Nếu sửa nội dung ở đây, nhớ sửa cả file assets/ho_so_can_chuan_bi.docx (file đính kèm email). */
const CHECKLIST_FILE = __DIR__ . '/../assets/ho_so_can_chuan_bi.docx';
const CHECKLIST_NAME = 'Ho_so_can_chuan_bi.docx';

const SUBMIT_PLACE = 'Nộp hồ sơ tại: Phòng 123, Khu A, Đại học Trà Vinh (TVU).';

const DOC_CHECKLIST = [
    '1. Giấy tờ nhân thân' => [
        'CCCD (bản photo/scan rõ nét).',
        'Hộ chiếu (bắt buộc nếu xin học bổng du học; nên còn hạn tối thiểu 6 tháng).',
        'Ảnh thẻ (thường là 3×4 hoặc 4×6, chuẩn bị cả file mềm và ảnh in).',
    ],
    '2. Giấy tờ học tập & thành tích' => [
        'Bảng điểm các học kỳ/năm học có xác nhận của trường (hoặc học bạ THPT/giấy báo trúng tuyển nếu là sinh viên năm nhất).',
        'Giấy xác nhận đang là sinh viên (nếu đơn vị cấp học bổng yêu cầu).',
        'Chứng chỉ ngoại ngữ (IELTS, TOEFL, TOEIC, HSK...) và chứng chỉ tin học/kỹ năng nếu có.',
        'Giấy chứng nhận hoạt động ngoại khóa, tình nguyện, nghiên cứu khoa học, giải thưởng hoặc giấy khen.',
    ],
    '3. Hồ sơ cá nhân & bổ sung (tùy học bổng)' => [
        'CV / Sơ yếu lý lịch (tiếng Việt hoặc tiếng Anh).',
        'Bài luận / Thư động lực (SOP) hoặc kế hoạch học tập.',
        'Thư giới thiệu từ giảng viên hoặc người hướng dẫn (thường 1–3 thư).',
        'Giấy tờ chứng minh hoàn cảnh (nếu là học bổng hỗ trợ tài chính/khuyến học).',
        'Giấy khám sức khỏe hoặc Phiếu lý lịch tư pháp (thường gặp ở học bổng du học hoặc chương trình dài hạn).',
    ],
];
