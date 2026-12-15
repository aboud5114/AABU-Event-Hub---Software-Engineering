USE aabu_event_hub;

-- 1. حسابات تجريبية (كلمة المرور للجميع للتجربة: Admin@123 أو Student@123 حسب الحساب الموضح)
INSERT IGNORE INTO users (id_user, username, email, password_hash, role, full_name) VALUES
(1, 'admin_aabu', 'admin@aabu.edu.jo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'مشرف الفعاليات الجامعية'),
(2, 'aboud_cis', 'aboud@aabu.edu.jo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Student', 'عبدالله أبوهليل'),
(3, 'student_sara', 'sara@aabu.edu.jo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Student', 'سارة الحسبان');

-- 2. فعاليات وندوات متنوعة (مقاعد متاحة، أقل من 10، وفعالية منتهية لاختبار التقييم)
INSERT IGNORE INTO events (id_event, title, category, event_date, location, capacity, seats_left) VALUES
(1, 'ورشة هندسة البرمجيات والأنظمة الموزعة', 'تقنية', '2026-12-22 10:30:00', 'مدرج كلية تكنولوجيا المعلومات - 102', 60, 45),
(2, 'ندوة الأمن السيبراني وحماية البيانات', 'أمن معلومات', '2026-12-25 12:00:00', 'قاعة الندوات الكبرى - جامعة آل البيت', 30, 7),
(3, 'ملتقى ريادة الأعمال والابتكار الطلابي', 'ريادة أعمال', '2026-12-28 11:00:00', 'مركز الابتكار الجامعي', 40, 40),
(4, 'محاضرة مقدمة في تحليل البيانات وذكاء الأعمال', 'بيانات', '2026-11-10 10:00:00', 'مختبر الحاسوب - 04', 25, 5);

-- 3. تسجيلات مبدئية
INSERT IGNORE INTO registrations (id_reg, id_user, id_event, status, registered_at) VALUES
(1, 2, 1, 'Confirmed', '2026-12-10 09:15:00'),
(2, 2, 4, 'Confirmed', '2026-11-01 14:20:00'),
(3, 3, 2, 'Confirmed', '2026-12-11 11:05:00');

-- 4. تقييم مبدئي على الفعالية المنتهية
INSERT IGNORE INTO ratings (id_rating, id_user, id_event, score, comment) VALUES
(1, 2, 4, 5, 'جلسة عملية ومفيدة جداً وواضحة.');