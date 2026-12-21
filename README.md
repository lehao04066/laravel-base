<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Chạy GoSport trên máy phát triển

Dùng thư mục chứa README này và artisan ở cùng cấp. Cài PHP 8.2+, Composer, Node.js phù hợp với Vite 7 và PDO cho hệ quản trị dữ liệu đã chọn.

1. Chạy `composer install` và `npm ci`. Với checkout mới, sao chép `.env.example` thành `.env` và chạy `php artisan key:generate`.
2. Đặt `APP_ENV=local`, `APP_URL=http://localhost:8000`, `APP_TIMEZONE=Asia/Ho_Chi_Minh`, `MAIL_MAILER=log`. Cấu hình `DB_CONNECTION`, `DB_DATABASE` và thông tin kết nối trỏ tới một cơ sở dữ liệu phát triển mới dành riêng cho dự án.
3. Chạy `php artisan migrate --seed` trên cơ sở dữ liệu mới. DatabaseSeeder tạo tài khoản và sân mẫu. Chạy `npm run build` rồi `php artisan serve`. Mở APP_URL. Chạy `php artisan schedule:work` trong terminal riêng cho các lệnh định kỳ, và `php artisan queue:work` nếu chọn hàng đợi bất đồng bộ.
4. Chạy `php artisan test --compact` (SQLite trong bộ nhớ, mail array), `php vendor/bin/pint --test --dirty` và `npm run build`. package.json chưa khai báo typecheck. Xem docs/testing/checklist-audit.md để tra từng mã.

### Tích hợp trên môi trường thử nghiệm

- Đặt lại mật khẩu dùng password broker trong config/auth.php. Liên kết có hiệu lực 60 phút. Dùng hộp thư bắt email local để kiểm tra nội dung và URL, hoặc dùng Notification::fake như PasswordResetTest.
- VNPay đọc VNPAY_TMN_CODE, VNPAY_HASH_SECRET, VNPAY_URL và VNPAY_RETURN_URL từ môi trường. Dùng thông tin merchant sandbox và URL phù hợp với routes/web.php. Kiểm tra cả callback lặp, số tiền sai và giao dịch hủy trước khi nghiệm thu.
- MoMo dùng MOMO_PARTNER_CODE, MOMO_ACCESS_KEY, MOMO_SECRET_KEY, MOMO_ENDPOINT, MOMO_RETURN_URL và MOMO_IPN_URL. Mặc định endpoint là sandbox; IPN cần URL HTTPS công khai. Tạo liên kết và phản hồi MoMo được kiểm chữ ký; callback phải khớp mã giao dịch và số tiền. Không chuyển MOMO_ENDPOINT sang production trước khi cấu hình merchant production và hoàn tất UAT.
- ZaloPay dùng ZALOPAY_APP_ID, ZALOPAY_KEY1, ZALOPAY_KEY2 và ZALOPAY_BASE_URL. Mặc định base URL là sandbox; callback cần URL HTTPS công khai. Callback xác minh MAC key2, app ID, loại callback, mã giao dịch và số tiền. Chỉ dùng thông tin merchant sandbox để kiểm thử; chưa xác minh merchant thật.
- VietQR đọc VIETQR_BANK_ID, VIETQR_ACCOUNT_NO, VIETQR_ACCOUNT_NAME. VietQR Pro dùng VIETQR_PRO_ENV, VIETQR_PRO_USERNAME, VIETQR_PRO_PASSWORD và VIETQR_PRO_BANK_CODE. Cần tài khoản nhà cung cấp để kiểm tra đối soát.
- Các tên biến trên lấy từ config/services.php. Kiểm chứng trong phiên này dùng dữ liệu local. Google/Zalo OAuth chưa được xác minh với ứng dụng thật.

### Đăng ký, nhắc lịch và kiểm tra đặt đồng thời

Đăng ký gửi OTP 6 chữ số đến email. Mã gắn với phiên đăng ký và hết hạn sau 10 phút. Đặt MAIL_MAILER=log để thử local hoặc dùng SMTP bắt thư. Hộp thông báo có tại /my-notifications.

Chạy migration mới rồi giữ `php artisan schedule:work` hoạt động. Mỗi phút hệ thống rà đơn giữ chỗ hết hạn và đơn đã xác nhận sắp chơi. BOOKING_REMINDER_MINUTES mặc định 60, BOOKING_PAYMENT_HOLD_MINUTES mặc định 3. Dùng `php artisan schedule:list` để kiểm tra lịch và `php artisan bookings:remind-upcoming` để thử trên dữ liệu local. Nếu vận chuyển thư thành công nhưng tiến trình chết trước khi lưu dấu gửi, lần thử sau có thể gửi lại.

Kiểm thử tranh chấp cần database mới dành riêng, có hậu tố _race_test. Đặt APP_ENV=testing, MAIL_MAILER=array, SESSION_DRIVER=array, CACHE_STORE=array, DB_CONNECTION=mysql và cấu hình DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD trỏ vào database thử. Chạy `php artisan migrate --seed` rồi `php tests/booking_race.php`. Script sử dụng hai tiến trình chạy HTTP kernel, giữ lại đơn thắng để kiểm tra và từ chối chạy nếu slot đã có đơn.

Để thử thanh toán, điền `VNPAY_TMN_CODE` và `VNPAY_HASH_SECRET` từ tài khoản merchant sandbox vào `.env`, giữ `VNPAY_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html` và chạy `php artisan config:clear`. Đặt `VNPAY_RETURN_URL` thành URL trang trả về đã đăng ký, ví dụ `https://tên-miền-thử-nghiệm/payments/vnpay/return`. Đăng ký IPN HTTPS công khai trỏ tới `/payments/vnpay/ipn`; máy chủ VNPay không thể gọi địa chỉ localhost. Trang trả về chỉ hiển thị phản hồi, còn IPN ghi nhận tiền và cập nhật đơn. Dùng đơn chưa hết hạn giữ chỗ để thử. Tham khảo [hướng dẫn VNPay](https://sandbox.vnpayment.vn/apis/docs/thanh-toan-pay/pay.html).

### Vận hành tại quầy và E2E giao diện

Sau khi chạy migration trên database phát triển, mở /staff bằng tài khoản có phân công cụm. Mở “Chi tiết và thu tiền” từ dòng đặt sân. Dịch vụ phát sinh ghi trên đơn gốc đang chơi. Nhân viên có quyền thu tiền có thể thu từng phần rồi chốt số còn lại của đơn gốc và các đơn gia hạn. Khi số nợ thay đổi, màn hình yêu cầu kiểm tra lại trước khi thu. Phiếu thu và hóa đơn có thể in bằng chức năng in của trình duyệt.

Từ thư mục gốc có vendor, build frontend, PHP SQLite và Node, chạy `node tests/desk_checkout_e2e.mjs`. Cần Playwright với Chromium, hoặc đặt PLAYWRIGHT_MODULE trỏ đến package Playwright và CHROME_PATH đến Chrome cục bộ. Dùng DESK_VIEWPORT=375 để kiểm tra màn hình hẹp. Test tự tạo SQLite tạm, chạy migration/seed, dùng mail array và mở server chỉ trên loopback. Đồng hồ test cố định lúc 08:00 giờ Việt Nam để tái lập mức giá ngày thường.

### Gửi email OTP đăng ký

Mặc định `MAIL_MAILER=log` chỉ ghi nội dung email vào log Laravel, thường ở `storage/logs/laravel.log` trên máy local. Để gửi đến hộp thư, đặt `MAIL_MAILER=smtp` trong `.env`, rồi điền `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD` và `MAIL_FROM_ADDRESS` theo cấu hình của dịch vụ gửi mail. Địa chỉ gửi phải được dịch vụ cho phép. Chạy `php artisan config:clear` rồi gửi lại form đăng ký để nhận mã mới.

### Đăng nhập Google và Zalo

Đặt `GOOGLE_CLIENT_ID` và `GOOGLE_CLIENT_SECRET` trong `.env`, sau đó khai báo callback `{APP_URL}/auth/google/callback` trong OAuth client của Google. Với Zalo, đặt `ZALO_APP_ID` và `ZALO_APP_SECRET`, khai báo callback `{APP_URL}/auth/zalo/callback`, bật trả trường email trong cấu hình ứng dụng Zalo. Cả hai callback phải dùng HTTPS trên môi trường công khai. Tài khoản Google chỉ liên kết theo email đã được Google xác minh; Zalo phải trả về email qua Social API thì hệ thống mới có thể liên kết an toàn theo email. Khóa bí mật chỉ lưu ở biến môi trường. Chưa xác minh đăng nhập thật nếu chưa cấu hình ứng dụng và thông tin xác thực.

Phí nền tảng được cấu hình bằng `PLATFORM_FEE_RATE_PERCENT` (mặc định 5, giữ nguyên chính sách hiện tại). Tỷ lệ này áp dụng khi tạo bảng kê đối soát mới; bảng kê đã chốt giữ nguyên số liệu lịch sử.

QTV tổng xem tổng giao dịch online đã ghi nhận và hoàn tiền theo cụm/kỳ tại `/admin/reconciliation`. Bảng này đối chiếu ledger nội bộ; để xác minh tiền quyết toán thực tế cần đối chiếu thêm sao kê do VNPay/ngân hàng cung cấp.

### Sao lưu và khôi phục database

Chạy `php artisan database:backup` để tạo file riêng tư trong `storage/app/private/backups`. SQLite được chụp bằng `VACUUM INTO`; MySQL/MariaDB cần `mysqldump` trong PATH hoặc khai báo `MYSQLDUMP_BINARY`. Khôi phục dùng `php artisan database:restore <tên-file>`; thao tác yêu cầu xác nhận tương tác hoặc cờ `--force`, chỉ nhận file nằm ngay trong thư mục backup và bị vô hiệu hóa khi `APP_ENV=production`. MySQL/MariaDB cần `mysql` trong PATH hoặc `MYSQL_BINARY`. Tạo bản backup gần nhất trước khi khôi phục và không đưa file backup vào web root hoặc kho mã nguồn.

QTV tổng chỉnh mẫu xác nhận và nhắc lịch tại **Quản trị → Mẫu Thông Báo**. Email/SMS dùng biến `{customer}`, `{booking_code}`, `{start_time}`, `{venue}`. SMS dùng Twilio Messages API: đặt `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN` và một trong `TWILIO_FROM` hoặc `TWILIO_MESSAGING_SERVICE_SID`, rồi bật `SMS_ENABLED=true`. Gửi SMS tắt mặc định; số Việt Nam dạng 0xxxxxxxxx được chuyển sang E.164. Chạy migration để thêm mốc gửi SMS riêng. Tài khoản trial chỉ gửi tới số đã xác minh trong Twilio. Tích hợp trong mã nguồn chưa đồng nghĩa với việc merchant sandbox hoặc khả năng gửi đến thuê bao Việt Nam đã được xác minh.

QTV tổng gán phạm vi QTV sân và chủ sân tại **Quản trị → Admin & Khu Vực**. Màn hình tài chính của chủ sân kiểm tra phân công `owner` trong `role_user`; cột `venues.owner_id` chỉ giữ quan hệ sở hữu.

QTV tổng cấu hình mặc định thời hạn hủy và tỷ lệ hoàn tại **Quản trị → Chính sách chung**. Cụm sân có giá trị riêng sẽ tiếp tục ưu tiên chính sách của cụm. Sau khi cập nhật mã nguồn, chạy migration trên database phát triển để tạo bảng cấu hình và lịch sử xử lý khiếu nại.

QTV tổng sửa quyền của vai trò lễ tân/thu ngân tại **Quản trị → Vai Trò & Quyền**. Thay đổi áp dụng ngay cho mọi nhân viên cùng vị trí; phạm vi cụm sân vẫn do hồ sơ phân công quyết định.

Khi triển khai production, terminate TLS tại web server/load balancer, đặt `APP_URL` bắt đầu bằng `https://`, `APP_DEBUG=false`, `APP_ENV=production` và `SESSION_SECURE_COOKIE=true`; ứng dụng bật HSTS khi request được nhận là HTTPS. Bảo đảm proxy chuyển tiếp scheme HTTPS đúng để Laravel nhận diện request bảo mật.

Để cấu hình sân đóng đúng nửa đêm, nhập `00:00` làm giờ đóng cửa. Khi giờ đóng nhỏ hơn giờ mở (ví dụ 18:00–02:00), hệ thống hiểu giờ đóng thuộc ngày kế tiếp. Slot và đơn qua nửa đêm được lưu theo giờ vượt 24 trong cột SQL `TIME` (ví dụ `25:00` là 01:00 ngày kế tiếp); giao diện hiển thị rõ `(+1 ngày)`. Hệ thống tách giá theo ngày lịch thực để áp quy tắc ngày lễ/cuối tuần. Hãy xác minh kiểu `TIME` trên hệ quản trị đã chọn trước khi áp dụng migration/seed vào môi trường đó.
