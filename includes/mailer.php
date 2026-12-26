<?php
/* Gửi email qua Gmail SMTP (cổng 465, SSL) – không cần thư viện ngoài. Cấu hình ở admin/mail.php. */

function setting_get(string $k, string $d = ''): string {
    try { $v = qv('SELECT v FROM app_settings WHERE k = ?', [$k]); } catch (Throwable $ex) { return $d; }
    return ($v === false || $v === null) ? $d : (string)$v;
}
function setting_set(string $k, string $v): void {
    q('INSERT INTO app_settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
}
// Đã cấu hình Gmail và đang bật gửi thư tự động?
const BANK_NAME = 'Vietcombank';
const BANK_HOLDER = 'LE PHUC CANG';
const BANK_ACCOUNT = '1062893734';

function mail_ready(): bool {
    return setting_get('gmail_user') !== '' && setting_get('gmail_pass') !== '' && setting_get('mail_enabled', '1') === '1';
}
function mail_b64(string $s): string { return '=?UTF-8?B?' . base64_encode(trim(preg_replace('/[\r\n]+/', ' ', $s))) . '?='; }

// Trả về [true, ''] hoặc [false, 'lý do lỗi bằng tiếng Việt'].
function smtp_deliver(string $to, string $subject, string $html, string $text, string $file = '', string $fileName = '', string $inline = ''): array {
    @set_time_limit(90);
    if (!extension_loaded('openssl')) return [false, 'PHP chưa bật extension openssl (bật extension=openssl trong php.ini rồi khởi động lại Apache).'];
    $user = setting_get('gmail_user'); $pass = setting_get('gmail_pass'); $name = setting_get('gmail_name', SITE_NAME);
    if ($user === '' || $pass === '') return [false, 'Chưa cấu hình tài khoản Gmail (mục Email).'];
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n<>,;]/', $to)) return [false, 'Địa chỉ email người nhận không hợp lệ.'];

    $ssl = ['SNI_enabled' => true, 'peer_name' => 'smtp.gmail.com', 'verify_peer' => true, 'verify_peer_name' => true];
    if (setting_get('gmail_insecure') === '1') { $ssl['verify_peer'] = false; $ssl['verify_peer_name'] = false; $ssl['allow_self_signed'] = true; }
    $fp = @stream_socket_client('ssl://smtp.gmail.com:465', $errno, $errstr, 10, STREAM_CLIENT_CONNECT, stream_context_create(['ssl' => $ssl]));
    if (!$fp) return [false, 'Không kết nối được Gmail (' . ($errstr !== '' ? $errstr : 'lỗi ' . $errno) . '). Kiểm tra Internet/tường lửa cổng 465; nếu báo lỗi chứng chỉ SSL, hãy tích ô "Không kiểm tra chứng chỉ SSL" ở mục Email.'];
    stream_set_timeout($fp, 10);

    $read = function () use ($fp): string {
        $out = '';
        while (($l = fgets($fp, 1024)) !== false) { $out .= $l; if (strlen($l) < 4 || $l[3] !== '-') break; }
        return $out;
    };
    $send = function (string $cmd, array $ok) use ($fp, $read): array {
        fwrite($fp, $cmd . "\r\n");
        $r = $read();
        return [in_array((int)substr($r, 0, 3), $ok, true), trim($r)];
    };
    $fail = function (string $m) use ($fp): array { @fwrite($fp, "QUIT\r\n"); @fclose($fp); return [false, $m]; };

    $r = $read();
    if ((int)substr($r, 0, 3) !== 220) return $fail('Máy chủ Gmail phản hồi không đúng: ' . trim($r));
    [$ok, $r] = $send('EHLO localhost', [250]);                 if (!$ok) return $fail('Bắt tay với Gmail thất bại: ' . $r);
    [$ok, $r] = $send('AUTH LOGIN', [334]);                     if (!$ok) return $fail('Gmail không cho đăng nhập: ' . $r);
    [$ok, $r] = $send(base64_encode($user), [334]);             if (!$ok) return $fail('Gmail từ chối tên tài khoản: ' . $r);
    [$ok, $r] = $send(base64_encode($pass), [235]);
    if (!$ok) return $fail('Gmail từ chối đăng nhập. Hãy dùng "Mật khẩu ứng dụng" (App Password) 16 ký tự của tài khoản đã bật xác minh 2 bước, không dùng mật khẩu Gmail thường.');
    [$ok, $r] = $send('MAIL FROM:<' . $user . '>', [250]);     if (!$ok) return $fail('Gmail từ chối người gửi: ' . $r);
    [$ok, $r] = $send('RCPT TO:<' . $to . '>', [250, 251]);     if (!$ok) return $fail('Gmail từ chối người nhận: ' . $r);
    [$ok, $r] = $send('DATA', [354]);                           if (!$ok) return $fail('Gmail không nhận nội dung thư: ' . $r);

    $b = 'qhb_' . bin2hex(random_bytes(8));
    $domain = substr((string)strrchr($user, '@'), 1);
    $headers = [
        'Date: ' . date('r'),
        'From: ' . mail_b64($name) . ' <' . $user . '>',
        'To: <' . $to . '>',
        'Subject: ' . mail_b64($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $b . '"',
    ];
    $body = '--' . $b . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text), 76, "\r\n")
          . '--' . $b . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html), 76, "\r\n")
          . '--' . $b . "--\r\n";
    // Ảnh nhúng trong thư (mã QR), gọi trong HTML bằng cid:qr
    if ($inline !== '' && is_file($inline)) {
        $rel = 'qhbr_' . bin2hex(random_bytes(8));
        array_pop($headers);
        $headers[] = 'Content-Type: multipart/related; boundary="' . $rel . '"';
        $body = '--' . $rel . "\r\nContent-Type: multipart/alternative; boundary=\"" . $b . "\"\r\n\r\n" . $body
              . '--' . $rel . "\r\nContent-Type: image/png\r\nContent-ID: <qr>\r\nContent-Disposition: inline; filename=\"qr.png\"\r\nContent-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode((string)file_get_contents($inline)), 76, "\r\n")
              . '--' . $rel . "--\r\n";
    }
    // Có file đính kèm: bọc phần nội dung trong multipart/mixed
    if ($file !== '' && is_file($file)) {
        $m = 'qhbm_' . bin2hex(random_bytes(8));
        array_pop($headers);
        $headers[] = 'Content-Type: multipart/mixed; boundary="' . $m . '"';
        $body = '--' . $m . "\r\nContent-Type: multipart/alternative; boundary=\"" . $b . "\"\r\n\r\n" . $body
              . '--' . $m . "\r\nContent-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document; name=\"" . $fileName . "\"\r\n"
              . 'Content-Disposition: attachment; filename="' . $fileName . "\"\r\nContent-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode((string)file_get_contents($file)), 76, "\r\n")
              . '--' . $m . "--\r\n";
    }
    fwrite($fp, implode("\r\n", $headers) . "\r\n\r\n" . $body . ".\r\n");
    $r = $read();
    if ((int)substr($r, 0, 3) !== 250) return $fail('Gmail không chấp nhận thư: ' . trim($r));
    @fwrite($fp, "QUIT\r\n"); @fclose($fp);
    return [true, ''];
}

// Gửi và ghi nhật ký (bảng email_log).
function send_mail_logged(string $to, string $subject, string $html, string $text, string $file = '', string $fileName = '', string $inline = ''): array {
    [$ok, $err] = smtp_deliver($to, $subject, $html, $text, $file, $fileName, $inline);
    try {
        q('INSERT INTO email_log (to_email, subject, status, error) VALUES (?,?,?,?)',
          [mb_substr($to, 0, 150), mb_substr($subject, 0, 200), $ok ? 'sent' : 'failed', mb_substr($err, 0, 255)]);
    } catch (Throwable $ex) { /* bỏ qua lỗi ghi log */ }
    return [$ok, $err];
}

// Thông báo kết quả xét duyệt hồ sơ cho người nộp. Trả về câu mô tả kết quả gửi để nối vào thông báo cho quản trị.
function notify_application(string $email, string $fullName, string $program, string $decision, string $note): string {
    if (!mail_ready()) return ' (Chưa gửi email vì chưa cấu hình Gmail ở mục Email.)';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ' (Chưa gửi email vì tài khoản người dùng chưa có địa chỉ email hợp lệ.)';
    if ($decision === 'approve') {
        $subject = 'Hồ sơ học bổng của bạn đã được duyệt';
        $lines = ['Hồ sơ xin học bổng "' . $program . '" của bạn đã được quản trị viên DUYỆT.'];
    } else {
        $subject = 'Kết quả xét duyệt hồ sơ học bổng';
        $lines = ['Bạn không đủ điều kiện xét duyệt.', 'Hồ sơ xin học bổng: "' . $program . '".'];
    }
    if ($note !== '') $lines[] = ($decision === 'approve' ? 'Ghi chú của quản trị viên: ' : 'Lý do: ') . $note;
    $file = ''; $listText = ''; $listHtml = '';
    if ($decision === 'approve') {
        $hasFile = is_file(CHECKLIST_FILE);
        if ($hasFile) $file = CHECKLIST_FILE;
        $lines[] = 'Bạn vui lòng chuẩn bị các giấy tờ dưới đây' . ($hasFile ? ' (có file đính kèm để tải về hoặc in).' : '.');
        foreach (DOC_CHECKLIST as $title => $items) {
            $listText .= "\n\n" . $title . "\n- " . implode("\n- ", $items);
            $listHtml .= '<h3 style="margin:16px 0 6px">' . e($title) . '</h3><ul style="margin:0">';
            foreach ($items as $i) $listHtml .= '<li>' . e($i) . '</li>';
            $listHtml .= '</ul>';
        }
        $listText .= "\n\n" . SUBMIT_PLACE;
        $listHtml .= '<p style="margin-top:16px"><strong>' . e(SUBMIT_PLACE) . '</strong></p>';
    }
    $lines[] = 'Bạn có thể đăng nhập tài khoản người dùng để xem lại trạng thái hồ sơ.';
    $text = 'Chào ' . $fullName . ",\n\n" . implode("\n", $lines) . $listText . "\n\n" . SITE_NAME;
    $html = '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#1f2a37"><p>Chào <strong>' . e($fullName) . '</strong>,</p>';
    foreach ($lines as $l) $html .= '<p>' . e($l) . '</p>';
    $html .= $listHtml . '<p style="color:#6b7785">' . e(SITE_NAME) . '</p></div>';
    [$ok, $err] = send_mail_logged($email, $subject, $html, $text, $file, CHECKLIST_NAME);
    return $ok ? ' Đã gửi email thông báo tới ' . $email . '.' : ' (Không gửi được email: ' . $err . ')';
}

// Xác nhận khoản tài trợ đã duyệt cho nhà tài trợ. $r là dòng trong donation_requests.
function notify_donation(array $r, string $status, string $note): string {
    if (!mail_ready()) return ' (Chưa gửi email vì chưa cấu hình Gmail hoặc đang tắt gửi thư ở mục Email.)';
    if (!filter_var($r['email'], FILTER_VALIDATE_EMAIL)) return ' (Chưa gửi email vì thông tin này không có email hợp lệ.)';
    $program = $r['program_id'] ? (string)qv('SELECT name FROM programs WHERE id=?', [$r['program_id']]) : 'Quỹ chung';
    $received = $status === 'da_nhan';
    $subject = $received ? 'Xác nhận đã nhận khoản tài trợ ' . money($r['amount'])
                         : 'Khoản tài trợ ' . money($r['amount']) . ' đã được duyệt (chờ nhận tiền)';
    $intro = $received
        ? 'Quản trị viên đã xác nhận quỹ NHẬN ĐƯỢC khoản tài trợ của bạn qua chuyển khoản QR.'
        : 'Quản trị viên đã duyệt thông tin tài trợ của bạn. Khoản này đang ở trạng thái cam kết, quỹ CHƯA ghi nhận tiền về.';
    $rows = [
        'Mã thông tin'     => '#' . (int)$r['id'],
        'Nhà tài trợ'      => $r['donor_name'],
        'Khoản tài trợ'    => $program,
        'Nội dung'         => $r['content'] !== '' ? $r['content'] : '—',
        'Số tiền'          => money($r['amount']),
        'Hình thức'        => 'Chuyển khoản qua mã QR',
        'Ngày nhận đã khai' => fdate($r['received_date']),
        'Trạng thái'       => ST_DONATION[$status],
    ];
    if ($note !== '') $rows['Ghi chú của quản trị viên'] = $note;

    $phone = (string)($r['phone'] ?? $r['sdt'] ?? '');
    $rows = ['Mã tài trợ' => $rows['Mã thông tin'], 'Số điện thoại' => $phone !== '' ? $phone : '—', 'Email' => $r['email']] + $rows;
    unset($rows['Mã thông tin']);
    $code = 'Tai tro ' . (int)$r['id'];
    $qr = dirname(__DIR__) . '/assets/qr_vietcombank.png';
    $blue = '#1565c0';

    $text = 'Kính chào ' . $r['donor_name'] . ",\n\n" . $intro . "\n\n";
    $html = '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#10233f;max-width:640px;margin:auto;border:1px solid #cfe0f5;border-radius:12px;overflow:hidden">'
          . '<div style="background:' . $blue . ';color:#fff;padding:18px 24px"><div style="font-size:22px;font-weight:bold">' . e(mb_strtoupper(SITE_NAME)) . '</div><i>Kết nối yêu thương - Kiến tạo tương lai</i></div>'
          . '<div style="padding:20px 24px"><h2 style="margin:0 0 12px">✅ Khoản tài trợ <span style="color:#14995a">' . e(money($r['amount'])) . '</span> ' . ($received ? 'đã nhận được!' : 'đã được duyệt!') . '</h2>'
          . '<p>Kính chào <strong style="color:' . $blue . '">' . e($r['donor_name']) . '</strong>,<br>' . e($intro) . '</p>'
          . '<div style="background:' . $blue . ';color:#fff;padding:8px 14px;font-weight:bold">Thông tin khoản tài trợ</div>'
          . '<table width="100%" style="border-collapse:collapse;background:#f5f9ff">';
    foreach ($rows as $k => $v) {
        $text .= $k . ': ' . $v . "\n";
        $html .= '<tr><td style="padding:6px 14px;color:#5a7090">' . e($k) . '</td><td style="padding:6px 14px"><strong>' . e($v) . '</strong></td></tr>';
    }
    $html .= '</table>';
    if (!$received) {
        $bank = ['Ngân hàng' => BANK_NAME, 'Số tài khoản' => BANK_ACCOUNT, 'Chủ tài khoản' => BANK_HOLDER, 'Nội dung CK' => $code];
        $html .= '<div style="margin-top:16px;border:1px solid #cfe0f5;border-radius:10px;text-align:center;padding:14px"><strong style="color:' . $blue . '">Mã QR chuyển khoản</strong><br>'
               . (is_file($qr) ? '<img src="cid:qr" width="220" alt="Mã QR"><br>' : '');
        $text .= "\nThông tin chuyển khoản\n";
        foreach ($bank as $k => $v) { $html .= e($k) . ': <strong>' . e($v) . '</strong><br>'; $text .= $k . ': ' . $v . "\n"; }
        $html .= '</div>';
    }
    $steps = ['Đăng ký tài trợ' => true, 'Đã duyệt' => true, 'Chờ nhận tiền' => $received, 'Đã ghi nhận vào quỹ' => $received];
    $html .= '<h3 style="color:' . $blue . '">Tiến trình khoản tài trợ</h3><table width="100%" style="text-align:center;font-size:13px"><tr>';
    foreach ($steps as $name => $done) $html .= '<td width="25%" style="color:' . ($done ? '#14995a' : '#7a8ca8') . '"><div style="font-size:22px">' . ($done ? '●' : '○') . '</div>' . e($name) . '</td>';
    $html .= '</tr></table>';
    if (!$received) {
        $warn = 'Khoản tài trợ mới được duyệt, chưa được ghi nhận là tiền đã vào quỹ. Khi nhận được tiền, quỹ sẽ gửi email xác nhận cho Quý nhà tài trợ.';
        $html .= '<p style="background:#eaf3ff;border-radius:8px;padding:12px 14px"><strong>Lưu ý quan trọng:</strong> ' . e($warn) . '</p>';
        $text .= "\nLưu ý: " . $warn . "\n";
    }
    $sign = "Ban quản lý " . SITE_NAME;
    $html .= '<p>Trân trọng,<br><strong>' . e($sign) . '</strong><br>' . e(SUBMIT_PLACE) . '<br>Cần hỗ trợ, Quý vị vui lòng trả lời email này.</p></div></div>';
    $text .= "\nTrân trọng,\n" . $sign . "\n" . SUBMIT_PLACE;
    [$ok, $err] = send_mail_logged($r['email'], $subject, $html, $text, '', '', $received ? '' : $qr);
    return $ok ? ' Đã gửi email xác nhận tới ' . $r['email'] . '.' : ' (Không gửi được email: ' . $err . ')';
}
