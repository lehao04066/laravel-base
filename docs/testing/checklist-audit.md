# Đối chiếu Checklist

Điểm đối chiếu là nơi bắt đầu kiểm tra trong dự án. Một đường dẫn không chứng minh đã đáp ứng tiêu chí.

| Mã | Điểm đối chiếu | Kiểm thử liên quan | Kết quả |
|---|---|---|---|
| C01 | `app/Http/Controllers/AuthController.php` | tests/Feature/GoSportCondensedFeatureTest.php | Đăng ký OTP email trước khi tạo tài khoản. Đã thử mã sai và đúng, chưa kiểm SMTP thật. |
| C02 | `app/Http/Controllers/AuthController.php` | tests/Feature/LoginSessionTest.php | Email và SĐT dùng chung giới hạn sai mật khẩu. Test đã kiểm lỗi, hết khóa, đăng xuất và hết hạn do không hoạt động. |
| C03 | `app/Http/Controllers/AuthController.php` | tests/Feature/PasswordResetTest.php | Đạt kiểm thử hết hạn và dùng lại token với Notification::fake |
| C04 | `app/Http/Controllers/AuthController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| C05 | `app/Http/Controllers/AuthController.php` | Chưa có test nhiều phiên | Đã bật auth.session. Cần kiểm thử hai trình duyệt đổi mật khẩu. |
| C06 | `app/Models/User.php`, `app/Http/Controllers/OwnerDashboardController.php`, `app/Http/Controllers/AdminManagerController.php`, `app/Http/Controllers/AdminNotificationController.php` | Chưa chạy theo yêu cầu hiện tại | Admin/owner scope lấy từ role_user; owner_id không tự cấp dashboard; UI superadmin quản lý phân công. Chuông admin lọc dữ liệu theo cụm còn được phân công. Chưa rà mọi route sau sửa. |
| C07 | `app/Http/Controllers/AdminNotificationController.php` | tests/Feature/GoSportCondensedFeatureTest.php | Hộp thư có đếm chưa đọc, đánh dấu đã đọc và cô lập thông báo theo tài khoản. |
| C08 | `resources/views/layouts/main.blade.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH01 | `app/Http/Controllers/ExploreController.php` | GoSportCondensedFeatureTest::test_explore_filters_price_and_amenity_and_offers_real_alternatives (đạt) | Tìm theo tên và khu vực, xử lý đúng ký tự % và _, thông báo khi không tìm thấy. |
| KH02 | `app/Http/Controllers/ExploreController.php` | GoSportCondensedFeatureTest::test_explore_filters_price_and_amenity_and_offers_real_alternatives (đạt) | Lọc đủ tiện ích, giá theo khung thực tế và các slot liên tiếp trên cùng sân; gợi ý giờ gần nhất cùng ngày khi hết chỗ. |
| KH03 | `app/Http/Controllers/ExploreController.php` | GoSportCondensedFeatureTest::test_explore_filters_price_and_amenity_and_offers_real_alternatives (đạt) | Liên kết bản đồ theo tọa độ; khi cụm đã kín, gợi ý cụm lân cận còn đúng giờ và hiển thị khoảng cách. Chưa thử định vị trên thiết bị thật. |
| KH04 | `app/Http/Controllers/CourtBookingController.php` | tests/Feature/GoSportCondensedFeatureTest.php | Trang sân và API lịch loại cụm tạm ngưng, sân con ngừng hoạt động; hiển thị thư viện ảnh thật. |
| KH05 | `app/Http/Controllers/CourtBookingController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH06 | `app/Services/CourtAvailabilityService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH07 | `app/Services/BookingService.php` | tests/Feature/Kh07Kh08BookingTest.php | Đạt kiểm thử chức năng |
| KH08 | `app/Services/PricingService.php` | tests/Feature/Kh07Kh08BookingTest.php | Có kiểm thử một phần |
| KH09 | `app/Console/Commands/ExpireUnpaidBookingHolds.php` | tests/Feature/GoSportCondensedFeatureTest.php | Đã giữ slot, chạy scheduler command sau hạn, xác nhận slot trống. |
| KH10 | `app/Services/BookingService.php` | Kiểm tra cú pháp PHP | Hai khách online trên Oracle MySQL đã tạo đúng một đơn; đã sửa thông báo cho khách gặp trùng. Chưa chạy lại E2E sau sửa. |
| KH11 | `app/Services/RecurringBookingService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH12 | `app/Services/BookingService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH13 | `app/Services/VoucherService.php` | Kiểm tra cú pháp PHP | Đã khóa voucher và lượt dùng khi đặt; phân biệt mã hết hạn và chưa bắt đầu. |
| KH14 | `app/Http/Controllers/VnpayController.php`, `app/Http/Controllers/MomoController.php`, `app/Http/Controllers/ZaloPayController.php`, `app/Services/GatewaySettlementService.php` | tests/Feature/GoSportCondensedFeatureTest.php; chưa có test adapter MoMo/ZaloPay | Bổ sung tạo giao dịch MoMo/ZaloPay, xác thực chữ ký/MAC callback và settlement idempotent dùng chung. Chưa chạy test adapter hoặc merchant sandbox; tích hợp thật chưa được xác minh. |
| KH15 | `app/Services/BookingService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH16 | `app/Services/InvoiceService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH17 | `app/Http/Controllers/CustomerBookingController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH18 | `app/Services/BookingService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH19 | `app/Services/BookingService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| KH20 | `app/Services/CheckInService.php` | tests/Feature/GoSportCondensedFeatureTest.php | Có kiểm thử một phần |
| KH21 | `app/Console/Commands/RemindUpcomingBookings.php`, `app/Services/TwilioSmsService.php`, `app/Notifications/BookingConfirmation.php`, `app/Notifications/BookingReminder.php` | tests/Feature/GoSportCondensedFeatureTest.php; chưa có test SMS | Email giữ theo scheduler; Twilio SMS có cấu hình và marker retry độc lập. Chưa chạy merchant sandbox; SMS tắt theo mặc định. |
| KH22 | `app/Http/Controllers/CustomerBookingController.php` | tests/Feature/GoSportCondensedFeatureTest.php | Chỉ chủ đơn đã hoàn thành được gửi một đánh giá. Lần gửi lại bị từ chối, giữ nguyên điểm cũ. |
| KH23 | `app/Http/Controllers/FavoriteVenueController.php` | tests/Feature/Kh23Kh24FeatureTest.php | Đạt kiểm thử chức năng |
| KH24 | `app/Http/Controllers/MatchmakingController.php` | tests/Feature/Kh23Kh24FeatureTest.php | Có kiểm thử một phần |
| KH25 | `app/Http/Controllers/CustomerSupportController.php` | tests/Feature/Kh25Qs01FeatureTest.php | Đạt kiểm thử chức năng |
| QS01 | `app/Http/Controllers/AdminVenueController.php` | tests/Feature/Kh25Qs01FeatureTest.php | Đạt kiểm thử chức năng |
| QS02 | `app/Http/Controllers/AdminCourtController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS03 | `app/Http/Controllers/AdminCourtController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS04 | `app/Http/Controllers/AdminPricingController.php` | tests/Feature/GoSportCondensedFeatureTest.php | Đã chặn khung giá chồng lấn khi tạo, gồm loại ngày all; cần kiểm giá trên đơn cũ sau sửa. |
| QS05 | `app/Services/BookingService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS06 | `app/Http/Controllers/AdminScheduleController.php` | tests/Feature/GoSportCondensedFeatureTest.php::test_weekly_schedule_and_overdue_alert_survive_automatic_completion | Lưới ngày/tuần hiển thị cả đơn online và tại quầy, kể cả nhiều lượt trong cùng giờ. |
| QS07 | `app/Services/BookingService.php` | tests/booking_race.php | Đã kiểm chứng cùng slot qua hai luồng online và tại quầy trên Oracle MySQL 8.4.4, đúng một đơn. |
| QS23 | `app/Http/Controllers/StaffDeskController.php` | tests/desk_checkout_e2e.mjs | Tìm sân trống theo thời gian máy chủ, làm tròn 30 phút. Đã thử nút trên Chrome. Còn Oracle MySQL cho tranh chấp online/tại quầy. |
| QS24 | `app/Http/Controllers/StaffDeskController.php` | tests/desk_checkout_e2e.mjs | Tra số điện thoại theo cụm; tạo/cập nhật liên hệ cùng giao dịch tạo đơn. Khóa unique theo cụm và số điện thoại. Chrome đã tìm lại khách vừa tạo. |
| QS25 | `app/Services/InvoiceService.php` | tests/desk_checkout_e2e.mjs | Chrome desktop đối chiếu tổng ngày/tháng 400.000 đ, sân gốc 140.000 đ và sân gia hạn 260.000 đ. Đã kết xuất bản in PDF. |
| QS26 | `app/Services/BookingService.php` | tests/desk_checkout_e2e.mjs | Chrome xác nhận khung giờ bị chặn và chọn sân khác qua gợi ý. Kịch bản trước đã gia hạn tại sân trống. |
| QS27 | `app/Services/PricingService.php` | tests/desk_checkout_e2e.mjs | Chrome: gia hạn 16:30–18:00 cộng 260.000 đ (30 phút giá thường và 60 phút cao điểm). |
| QS28 | `app/Services/InventoryService.php` | tests/desk_checkout_e2e.mjs | Chrome từ chối bán quá tồn rồi bán hết hai sản phẩm; hóa đơn có số lượng, số tiền và nhân viên. Test gửi lại không trừ kho lần hai. |
| QS29 | `app/Services/CourtAvailabilityService.php` | tests/desk_checkout_e2e.mjs | Khi sân bị trùng, gợi ý sân cùng cụm đủ thời gian. Xác nhận kiểm tra lại lịch trước khi tạo đơn con. |
| QS30 | `app/Services/InvoiceService.php` | tests/desk_checkout_e2e.mjs | Chốt chung đơn gốc và gia hạn, trừ các khoản đã thu; tab dùng số nợ cũ bị từ chối. Số dư cuối bằng 0, có nút in. |
| QS31 | `app/Http/Controllers/AdminScheduleController.php` | tests/Feature/GoSportCondensedFeatureTest.php::test_weekly_schedule_and_overdue_alert_survive_automatic_completion | Cảnh báo theo giờ kết thúc cả lượt chơi và gia hạn. Đơn đang check-in giữ cảnh báo quá giờ đến khi trả sân. |
| QS08 | `app/Http/Controllers/AdminBookingController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS09 | `app/Services/CheckInService.php` | tests/Feature/GoSportCondensedFeatureTest.php | Có kiểm thử một phần |
| QS10 | `app/Services/BookingService.php` | php -l app/Services/BookingService.php | Khóa đơn khi ghi no-show; trạng thái và lịch sử được lưu trong cùng giao dịch. |
| QS11 | `app/Http/Controllers/RecurringBookingController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS12 | `app/Services/BookingService.php` | tests/desk_checkout_e2e.mjs | Thu một phần rồi chốt số còn lại. Mỗi khoản thu có người nhận; gửi lại cùng phiếu thu không tăng tiền. |
| QS13 | `app/Http/Controllers/AdminRefundController.php` | tests/Feature/GoSportCondensedFeatureTest.php | Duyệt/từ chối có cập nhật trạng thái có điều kiện. Callback muộn lặp chỉ tạo một yêu cầu hoàn; chưa đủ kiểm chính sách. |
| QS14 | `app/Services/InventoryService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS15 | `app/Http/Controllers/AdminVoucherController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS16 | `app/Http/Middleware/StaffPermission.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS17 | `app/Http/Controllers/AdminCrmController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS18 | `app/Http/Controllers/AdminReviewController.php` | tests/Feature/GoSportCondensedFeatureTest.php | Đã kiểm tra phản hồi của quản trị xuất hiện dưới đánh giá trên trang sân. |
| QS19 | `app/Services/ReportService.php` | tests/desk_checkout_e2e.mjs | Chrome desktop đối chiếu tổng ngày/tháng 400.000 đ, sân gốc 140.000 đ và sân gia hạn 260.000 đ. Đã kết xuất bản in PDF. |
| QS20 | `app/Services/ReportService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QS21 | `app/Http/Controllers/AdminReportController.php` | tests/Feature/GoSportCondensedFeatureTest.php | Đã xuất XLSX; test đọc ZIP/XML đối chiếu doanh thu với màn hình. Còn kiểm trong Excel và hai loại báo cáo khác. |
| QS22 | `app/Services/BookingNotifier.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT01 | `app/Services/VenueOperationService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT02 | `app/Http/Controllers/AdminVenueController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT03 | `app/Http/Controllers/AdminManagerController.php`, `resources/views/admin/managers.blade.php` | Chưa chạy theo yêu cầu hiện tại | Form gán/thu hồi QTV sân và phạm vi chủ sân đều cập nhật role_user trong transaction. |
| QT05 | `app/Http/Controllers/AdminRolePermissionController.php`, `app/Models/StaffProfile.php`, `database/migrations/2026_12_18_000015_add_permissions_to_roles_table.php` | Chưa chạy theo yêu cầu hiện tại | Ma trận quyền lễ tân/thu ngân được quản lý trong DB và dùng chung theo vị trí; quyền admin tổng vẫn giữ chính sách cố định. |
| QT04 | `app/Http/Controllers/AdminAccountController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT05 | `app/Models/Role.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT06 | `app/Http/Controllers/AdminBookingController.php` | tests/Feature/GoSportCondensedFeatureTest.php::test_weekly_schedule_and_overdue_alert_survive_automatic_completion | Tìm được đơn tại quầy theo tên/SĐT của khách vãng lai và hiển thị thông tin khách trong danh sách. |
| QT07 | `app/Http/Controllers/AdminComplaintController.php`, `app/Models/VenueComplaintHistory.php`, `database/migrations/2026_12_18_000017_create_venue_complaint_histories_table.php`, `resources/views/admin/complaints/index.blade.php` | Chưa chạy theo yêu cầu hiện tại | Đã thêm timeline lịch sử tạo/xử lý, tên người thực hiện, trạng thái và phản hồi; cần chạy migration mới để sử dụng. |
| QT08 | `app/Services/VnpayService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT09 | `app/Http/Controllers/AdminPolicyController.php`, `app/Models/PlatformSetting.php`, `app/Services/BookingService.php`, `resources/views/admin/policies.blade.php`, `resources/views/customer/terms.blade.php` | Chưa chạy theo yêu cầu hiện tại | Đã nối trình chỉnh mặc định QTV tổng, lưu DB và áp dụng vào hủy/hoàn + trang sân; per-venue policy ưu tiên. Migration chưa chạy. |
| QT10 | `app/Models/NotificationTemplate.php`, `app/Services/TwilioSmsService.php`, `app/Notifications/BookingConfirmation.php`, `app/Notifications/BookingReminder.php` | Chưa có test provider | Mẫu email/SMS có UI sửa và thay biến; Twilio adapter có gửi thật khi bật, nhưng chưa có credentials nên chưa xác minh |
| QT11 | `app/Services/VoucherService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT12 | `app/Http/Controllers/ContentHubController.php` | tests/desk_checkout_e2e.mjs | Quản trị và ẩn/hiện banner, tin tức, giới thiệu, FAQ; đã kiểm tra lịch đăng và E2E Chrome ẩn banner trên trang chủ và URL trực tiếp. |
| QT13 | `app/Http/Controllers/AdminCatalogController.php`, `app/Models/VenueLocation.php`, `resources/views/admin/catalog.blade.php` | Chưa chạy theo yêu cầu hiện tại | CRUD danh mục và chặn xoá khi đang dùng; form cụm sân có gợi ý địa điểm |
| QT14 | `app/Http/Controllers/AdminDashboardController.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT15 | `app/Services/ReportService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT16 | `app/Http/Controllers/AdminReconciliationController.php`, `resources/views/admin/reconciliation.blade.php` | Chưa chạy theo yêu cầu hiện tại | Bảng đối soát nội bộ theo cụm/gateway; chưa có file sao kê provider để xác minh tiền về thực tế |
| QT17 | `app/Http/Controllers/AdminReviewController.php` | tests/Feature/GoSportCondensedFeatureTest.php | QTV tổng ẩn đánh giá, điểm trung bình và số đánh giá được tính lại trong cùng giao dịch. QTV sân bị từ chối thao tác ẩn. |
| QT18 | `app/Models/BookingStatusHistory.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT19 | `app/Console/Commands/BackupDatabase.php`, `app/Console/Commands/RestoreDatabaseBackup.php` | Chưa chạy theo yêu cầu hiện tại | Có backup/restore SQLite và MySQL/MariaDB; restore tự backup dữ liệu hiện tại và chặn production |
| NF01 | `app/Http/Middleware/SecurityHeaders.php`, `config/session.php` | Chưa chạy theo yêu cầu hiện tại | Đã cấu hình header và secure cookie production; TLS/payload chưa được kiểm chứng |
| NF02 | `app/Models/User.php` | tests/Feature/GoSportCondensedFeatureTest.php | Có kiểm thử một phần |
| NF03 | `app/Services/CourtAvailabilityService.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| NF04 | `app/Services/BookingService.php`, `app/Services/CourtAvailabilityService.php`, `app/Http/Controllers/StaffDeskController.php`, `config/app.php` | Chưa chạy theo yêu cầu hiện tại; cần MySQL | Luồng đến 24:00 giữ booking_date; code nối online/quầy/gia hạn/đổi lịch/báo cáo, validator quầy cho phép 00:00; cần kiểm tra TIME 24:00 trên MySQL |
| NF05 | `app/Support/CourtTime.php`, `app/Services/BookingService.php`, `app/Services/PricingService.php`, `app/Services/CourtAvailabilityService.php`, `app/Services/ReportService.php` | Chưa chạy E2E/DB | Mở slot qua nửa đêm, định giá tách theo ngày lễ, kiểm trùng theo datetime qua ngày, cập nhật luồng quầy/check-in/lịch/báo cáo; lint và biên dịch Blade đạt. Chưa xác minh cột TIME trên Oracle MySQL |
| QT20 | `resources/views/layouts/main.blade.php` | Chưa có bằng chứng chạy riêng | Chưa xác minh |
| QT21 | `resources/views/customer/venue_detail.blade.php` | tests/Feature/GoSportCondensedFeatureTest.php | Có kiểm thử một phần |


## Điểm tiếp tục

Luồng end-to-end trước đây lỗi khi tạo sân đã chạy qua đặt đơn, hủy và nhả slot. Quyền quản trị cụm lấy từ phân công. Đã chạy race bằng hai tiến trình trên MariaDB 10.4.32, chưa chạy trên Oracle MySQL.

Tiếp theo: chạy tests/booking_race.php trên MySQL riêng; kiểm tra nhận email xác nhận và nhắc lịch trong SMTP sandbox; kiểm thử OTP hết hạn, đổi mật khẩu nhiều phiên, tài chính cuối đơn, các route quản trị và browser E2E. Các mã ngoài cập nhật trên giữ trạng thái của lần đối chiếu trước.

Regression trước đợt tại quầy: php artisan test --compact đạt 34 test, 194 assertion. Build Vite thành công. Race trên MariaDB đạt một đơn khi hai request đồng thời. Cần dùng database MySQL độc lập để nghiệm thu KH10 theo yêu cầu.

## Kiểm chứng tại quầy và đánh giá

Chrome desktop và Chrome viewport 375 px đã chạy trên SQLite tạm với mail array. E2E qua UI gồm tạo đơn, xác nhận tiền, check-in, tra khách, xung đột lịch, chuyển sân gia hạn, trừ kho, thu nợ và chốt. Không đo trên thiết bị iOS/Android thực. Còn kiểm thử đa trình duyệt và Oracle MySQL.

Kết quả sau thay đổi tại quầy: php artisan test --compact đạt 36 test, 217 assertion. Pint và Vite build đạt. Chrome 1280 px và 375 px đã chạy xuyên suốt luồng thu tiền, kể cả chốt bằng tab có số dư cũ. Đối chiếu báo cáo ngày/tháng và kết xuất PDF đã chạy trên Chrome desktop.

Kết quả sau C02: 40 test đạt (281 assertion). E2E Chrome QT12 và luồng tại quầy đạt. Kết quả Oracle MySQL mới nhất nằm tại KH10 và QS07.
