<?php
// ตั้งค่าการแสดงผลข้อผิดพลาด (สามารถปิดได้เมื่อใช้งานจริงบนโฮสต์)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// ------------------------------------------------------------------
// ส่วนตั้งค่าสำหรับคุณครู (กรุณาแก้ไขอีเมลปลายทางตรงนี้)
// ------------------------------------------------------------------
$teacher_email = "asiiyahusen@gmail.com"; // <-- เปลี่ยนเป็นอีเมลของคุณครู
$from_email    = "noreply@yourdomain.com"; // <-- เปลี่ยนเป็นอีเมลของโดเมนโฮสติ้ง (ช่วยให้ส่งไม่ลงถังขยะ)
$quiz_title    = "แบบทดสอบออนไลน์ วิชาภาษาอังกฤษ ชั้นประถมศึกษาปีที่ 1";

// ------------------------------------------------------------------
// ชุดคำถามและเฉลย จำนวน 10 ข้อ (เหมาะสำหรับเด็ก ป.1)
// ------------------------------------------------------------------
$questions = [
    1 => [
        'question' => '1. "Apple" แปลว่าอะไร?',
        'options'  => ['A' => 'กล้วย', 'B' => 'แอปเปิ้ล', 'C' => 'ส้ม', 'D' => 'มะม่วง'],
        'answer'   => 'B'
    ],
    2 => [
        'question' => '2. คำว่า "แมว" ภาษาอังกฤษตรงกับข้อใด?',
        'options'  => ['A' => 'Dog', 'B' => 'Bird', 'C' => 'Cat', 'D' => 'Fish'],
        'answer'   => 'C'
    ],
    3 => [
        'question' => '3. ข้อใดคือตัวอักษรพิมพ์เล็กของ "B"?',
        'options'  => ['A' => 'd', 'B' => 'p', 'C' => 'q', 'D' => 'b'],
        'answer'   => 'D'
    ],
    4 => [
        'question' => '4. "Red" คือสีอะไร?',
        'options'  => ['A' => 'สีแดง', 'B' => 'สีฟ้า', 'C' => 'สีเหลือง', 'D' => 'สีเขียว'],
        'answer'   => 'A'
    ],
    5 => [
        'question' => '5. ตัวเลข "Five" ตรงกับข้อใด?',
        'options'  => ['A' => '3', 'B' => '4', 'C' => '5', 'D' => '6'],
        'answer'   => 'C'
    ],
    6 => [
        'question' => '6. ถ้าต้องการทักทายในตอนเช้า ควรพูดว่าอย่างไร?',
        'options'  => ['A' => 'Good night', 'B' => 'Good morning', 'C' => 'Goodbye', 'D' => 'Thank you'],
        'answer'   => 'B'
    ],
    7 => [
        'question' => '7. "Book" แปลว่าอะไร?',
        'options'  => ['A' => 'ดินสอ', 'B' => 'ยางลบ', 'C' => 'ไม้บรรทัด', 'D' => 'หนังสือ'],
        'answer'   => 'D'
    ],
    8 => [
        'question' => '8. "One + Two = ?" คำตอบคือข้อใด?',
        'options'  => ['A' => 'Three', 'B' => 'Four', 'C' => 'Five', 'D' => 'One'],
        'answer'   => 'A'
    ],
    9 => [
        'question' => '9. ข้อใดหมายถึง "สุนัข"?',
        'options'  => ['A' => 'Pig', 'B' => 'Ant', 'C' => 'Dog', 'D' => 'Bee'],
        'answer'   => 'C'
    ],
    10 => [
        'question' => '10. เมื่อมีคนให้ของขวัญ เราควรพูดว่าอย่างไร?',
        'options'  => ['A' => 'Sorry', 'B' => 'Thank you', 'C' => 'Hello', 'D' => 'No'],
        'answer'   => 'B'
    ]
];

$is_submitted = false;
$score = 0;
$total_questions = count($questions);
$error_msg = "";
$mail_status = false;
$student_name = "";
$student_email = "";
$student_results = [];

// ------------------------------------------------------------------
// ตรวจสอบเมื่อมีการกดปุ่มส่งคำตอบ (HTTP POST)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_name  = trim($_POST['student_name'] ?? '');
    $student_email = trim($_POST['student_email'] ?? '');
    $answers       = $_POST['answers'] ?? [];

    // ตรวจสอบความถูกต้องของข้อมูลเบื้องต้น
    if (empty($student_name) || empty($student_email)) {
        $error_msg = "กรุณากรอกชื่อ-นามสกุล และอีเมลให้ครบถ้วนครับ";
    } elseif (!filter_var($student_email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "รูปแบบอีเมลไม่ถูกต้อง กรุณาตรวจสอบอีกครั้งครับ";
    } elseif (count($answers) < $total_questions) {
        $error_msg = "กรุณาตอบคำถามให้ครบทั้ง 10 ข้อครับ";
    } else {
        $is_submitted = true;
        $email_body_details = "";

        // ตรวจคำตอบทีละข้อ
        foreach ($questions as $num => $q) {
            $chosen = $answers[$num] ?? '';
            $is_correct = ($chosen === $q['answer']);
            if ($is_correct) {
                $score++;
            }

            $chosen_text = isset($q['options'][$chosen]) ? $q['options'][$chosen] : 'ไม่ได้ตอบ';
            $correct_text = $q['options'][$q['answer']];
            $status_text = $is_correct ? "ถูก ✅" : "ผิด ❌ (เฉลย: {$q['answer']}. {$correct_text})";

            $student_results[$num] = [
                'question' => $q['question'],
                'chosen' => "{$chosen}. {$chosen_text}",
                'correct' => "{$q['answer']}. {$correct_text}",
                'is_correct' => $is_correct
            ];

            // เตรียมข้อความสำหรับส่งอีเมล
            $email_body_details .= "ข้อ {$num}: {$q['question']}\n";
            $email_body_details .= "   - คำตอบนักเรียน: {$chosen}. {$chosen_text}\n";
            $email_body_details .= "   - ผลการตรวจ: {$status_text}\n\n";
        }

        // ------------------------------------------------------------------
        // ส่งอีเมลไปยังคุณครูด้วยฟังก์ชัน mail() มาตรฐานของ PHP
        // ------------------------------------------------------------------
        // เข้ารหัสหัวข้ออีเมลเป็น Base64 UTF-8 เพื่อให้แสดงภาษาไทยได้ไม่เพี้ยน
        $subject_text = "ผลสอบภาษาอังกฤษ ป.1: {$student_name} ({$score}/{$total_questions} คะแนน)";
        $encoded_subject = "=?UTF-8?B?" . base64_encode($subject_text) . "?=";

        $message = "สวัสดีครับคุณครู,\n\n";
        $message .= "มีนักเรียนส่งแบบทดสอบออนไลน์วิชาภาษาอังกฤษ ชั้น ป.1 โดยมีรายละเอียดดังนี้ครับ:\n";
        $message .= "--------------------------------------------------\n";
        $message .= "ชื่อ-นามสกุล: {$student_name}\n";
        $message .= "อีเมลนักเรียน: {$student_email}\n";
        $message .= "คะแนนที่ได้: {$score} / {$total_questions} คะแนน\n";
        $message .= "วันที่ส่ง: " . date("d/m/Y H:i:s") . "\n";
        $message .= "--------------------------------------------------\n\n";
        $message .= "รายละเอียดคำตอบ:\n\n";
        $message .= $email_body_details;

        // ตั้งค่า Header สำหรับรองรับภาษาไทย UTF-8
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/plain; charset=UTF-8\r\n";
        $headers .= "From: Quiz System <{$from_email}>\r\n";
        $headers .= "Reply-To: {$student_email}\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        // ส่งอีเมล (ใช้ @ เพื่อป้องกัน warning แสดงหน้าเว็บหากเซิร์ฟเวอร์จำลองยังไม่ได้ตั้งค่า SMTP)
        $mail_status = @mail($teacher_email, $encoded_subject, $message, $headers);
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($quiz_title); ?></title>
    <!-- ฟอนต์ภาษาไทยอ่านง่าย สไตล์น่ารักสำหรับเด็ก ป.1 -->
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --bg-gradient: linear-gradient(135deg, #e0e7ff 0%, #fce7f3 100%);
            --card-bg: #ffffff;
            --text-main: #1f2937;
            --text-muted: #6b7280;
            --success: #10b981;
            --danger: #ef4444;
        }
        * {
            box-sizing: border-box;
            font-family: 'Sarabun', sans-serif;
        }
        body {
            background: var(--bg-gradient);
            min-height: 100vh;
            margin: 0;
            padding: 24px 16px;
            color: var(--text-main);
        }
        .container {
            max-width: 720px;
            margin: 0 auto;
        }
        .card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }
        .header {
            text-align: center;
            margin-bottom: 24px;
        }
        .header h1 {
            color: var(--primary);
            font-size: 1.75rem;
            margin: 0 0 8px 0;
        }
        .header p {
            color: var(--text-muted);
            margin: 0;
            font-size: 1.05rem;
        }
        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            background: #f8fafc;
            padding: 20px;
            border-radius: 16px;
            margin-bottom: 28px;
            border: 2px dashed #cbd5e1;
        }
        @media (max-width: 600px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            .card {
                padding: 20px;
            }
        }
        .form-group label {
            display: block;
            font-weight: 700;
            margin-bottom: 6px;
            color: #334155;
        }
        .form-group input {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #cbd5e1;
            border-radius: 10px;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s;
        }
        .form-group input:focus {
            border-color: var(--primary);
        }
        .question-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 18px;
        }
        .question-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0 0 14px 0;
            color: #111827;
        }
        .options-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        @media (max-width: 500px) {
            .options-grid {
                grid-template-columns: 1fr;
            }
        }
        .option-label {
            display: flex;
            align-items: center;
            background: #ffffff;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 12px 14px;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 1.05rem;
        }
        .option-label:hover {
            border-color: #a5b4fc;
            background: #eef2ff;
        }
        .option-label input[type="radio"] {
            margin-right: 10px;
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }
        .btn-submit {
            display: block;
            width: 100%;
            background: var(--primary);
            color: #ffffff;
            border: none;
            border-radius: 14px;
            padding: 16px;
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            margin-top: 24px;
        }
        .btn-submit:hover {
            background: var(--primary-hover);
        }
        .btn-submit:active {
            transform: scale(0.99);
        }
        .score-banner {
            text-align: center;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            padding: 28px;
            border-radius: 18px;
            margin-bottom: 24px;
        }
        .score-banner .score-number {
            font-size: 3rem;
            font-weight: 700;
            margin: 8px 0;
        }
        .result-item {
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 12px;
            border-left: 5px solid #cbd5e1;
            background: #f8fafc;
        }
        .result-item.correct {
            border-left-color: var(--success);
            background: #ecfdf5;
        }
        .result-item.wrong {
            border-left-color: var(--danger);
            background: #fef2f2;
        }
        .btn-retry {
            display: inline-block;
            text-decoration: none;
            text-align: center;
            background: #e5e7eb;
            color: #1f2937;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 700;
            margin-top: 16px;
        }
        .btn-retry:hover {
            background: #d1d5db;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="header">
            <h1>📚 <?php echo htmlspecialchars($quiz_title); ?></h1>
            <p>จำนวน 10 ข้อ | กรอกข้อมูลให้ครบถ้วนแล้วเลือกคำตอบที่ถูกต้องที่สุดครับ</p>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <?php if ($is_submitted): ?>
            <!-- หน้าแสดงผลคะแนนหลังกดส่ง -->
            <div class="score-banner">
                <div>🎉 ยอดเยี่ยมมากครับคุณ <strong><?php echo htmlspecialchars($student_name); ?></strong></div>
                <div class="score-number"><?php echo $score; ?> / <?php echo $total_questions; ?></div>
                <div>คะแนนเต็ม <?php echo $total_questions; ?> คะแนน</div>
            </div>

            <?php if ($mail_status): ?>
                <div class="alert alert-success">✅ ส่งคะแนนและคำตอบไปยังอีเมลของคุณครูเรียบร้อยแล้วครับ!</div>
            <?php else: ?>
                <div class="alert alert-warning">
                    ℹ️ บันทึกคะแนนเรียบร้อยแล้ว (หมายเหตุ: เซิร์ฟเวอร์นี้ยังไม่ได้เปิดใช้งานระบบส่งอีเมล/SMTP ฟังก์ชัน mail() จึงส่งออกไม่สำเร็จ กรุณานำไฟล์ขึ้น Web Hosting จริงที่มี Mail Server ครับ)
                </div>
            <?php endif; ?>

            <h3 style="margin-top: 24px; margin-bottom: 14px;">📝 เฉลยและรายละเอียดคำตอบของคุณ</h3>
            <?php foreach ($student_results as $num => $res): ?>
                <div class="result-item <?php echo $res['is_correct'] ? 'correct' : 'wrong'; ?>">
                    <div style="font-weight: 700; margin-bottom: 4px;"><?php echo htmlspecialchars($res['question']); ?></div>
                    <div>คำตอบที่คุณเลือก: <strong><?php echo htmlspecialchars($res['chosen']); ?></strong>
                        <?php echo $res['is_correct'] ? ' (ถูกต้อง ✅)' : ' (ไม่ถูกต้อง ❌)'; ?>
                    </div>
                    <?php if (!$res['is_correct']): ?>
                        <div style="color: #059669; margin-top: 2px;">คำตอบที่ถูกต้องคือ: <strong><?php echo htmlspecialchars($res['correct']); ?></strong></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div style="text-align: center;">
                <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn-retry">🔄 ทำแบบทดสอบใหม่อีกครั้ง</a>
            </div>

        <?php else: ?>
            <!-- ฟอร์มทำแบบทดสอบ -->
            <form method="POST" action="">
                <div class="info-grid">
                    <div class="form-group">
                        <label for="student_name">ชื่อ - นามสกุล (นักเรียน) *</label>
                        <input type="text" id="student_name" name="student_name" placeholder="เช่น ด.ช. รักเรียน ใจดี" value="<?php echo htmlspecialchars($student_name); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="student_email">อีเมล (นักเรียน/ผู้ปกครอง) *</label>
                        <input type="email" id="student_email" name="student_email" placeholder="example@gmail.com" value="<?php echo htmlspecialchars($student_email); ?>" required>
                    </div>
                </div>

                <?php foreach ($questions as $num => $q): ?>
                    <div class="question-box">
                        <div class="question-title"><?php echo htmlspecialchars($q['question']); ?></div>
                        <div class="options-grid">
                            <?php foreach ($q['options'] as $key => $text): ?>
                                <?php $checked = (isset($_POST['answers'][$num]) && $_POST['answers'][$num] === $key) ? 'checked' : ''; ?>
                                <label class="option-label">
                                    <input type="radio" name="answers[<?php echo $num; ?>]" value="<?php echo $key; ?>" <?php echo $checked; ?> required>
                                    <span><strong><?php echo $key; ?>.</strong> <?php echo htmlspecialchars($text); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <button type="submit" class="btn-submit">ส่งคำตอบและดูคะแนน 🚀</button>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>