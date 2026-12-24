# FashionStore (Laravel 13 + MySQL 8)

Website thương mại điện tử thời trang gồm **Trang cửa hàng** cho khách hàng và **Trang quản trị (Admin)** cho quản trị viên / nhân viên, xây dựng bằng **Laravel 13**, **PHP 8.3+**, **MySQL 8**, và **Bootstrap 5**.

---

## Tính năng nổi bật

### Trang cửa hàng (Customer)
- **Sản phẩm & Tìm kiếm:** Lọc theo danh mục, khoảng giá, từ khóa, sắp xếp, phân trang giữ bộ lọc, chi tiết sản phẩm theo biến thể (màu sắc / kích cỡ) và sản phẩm liên quan.
- **Đánh giá sản phẩm (Reviews):** Khách hàng đã mua và hoàn thành đơn (`Completed`) có thể đánh giá 1–5 sao kèm nhận xét; hiển thị điểm sao trung bình trên thẻ sản phẩm và trang chi tiết.
- **Giỏ hàng & Thanh toán (Checkout):**
  - Giỏ hàng lưu DB kết hợp cookie `CartToken` cho khách vãng lai, tự động gộp giỏ khi đăng nhập.
  - Áp dụng **Mã giảm giá (Voucher)** qua AJAX, xác thực lại và khóa dòng `lockForUpdate()` trên server chống vượt lượt sử dụng.
  - Tính phí vận chuyển tự động theo tỉnh/thành phố, trừ tồn kho nguyên tử (`SELECT ... FOR UPDATE`).
- **Thanh toán đa phương thức:**
  - **COD** (thanh toán khi nhận hàng).
  - **Chuyển khoản ngân hàng (VietQR):** Sinh mã QR tự động qua `img.vietqr.io` kèm nội dung `FS<MãĐơn>` và nút sao chép 1-click.
  - **Ví điện tử / VNPay Sandbox:** Ký `HMAC-SHA512`, hỗ trợ Return URL và IPN idempotent (tự fallback về chế độ giả lập nếu chưa cấu hình khóa trong `.env`).
- **Đơn hàng & Hóa đơn:** Theo dõi trạng thái đơn, hủy đơn (tự động hoàn kho), xem lịch sử mua hàng (`ThongKe`), nhận email hóa đơn & email khi Admin cập nhật trạng thái, và **tải hóa đơn PDF** tiếng Việt (`barryvdh/laravel-dompdf`).
- **Tài khoản & Bảo mật:** Đăng ký/đăng nhập (mật khẩu `bcrypt` với cơ chế *lazy rehash* tương thích tài khoản cũ `HMAC-SHA256`), đăng nhập bằng **Google OAuth** (Laravel Socialite), quên mật khẩu qua **OTP Email** có giới hạn số lần thử.

### Trang quản trị (Admin)
- **Dashboard & Báo cáo:** Thống kê doanh thu, đơn hàng, khách hàng, sản phẩm, biểu đồ Chart.js theo khoảng ngày, và **Cảnh báo tồn kho thấp** (biến thể có tồn kho ≤ 5).
- **Quản lý Sản phẩm & Danh mục:** CRUD sản phẩm, biến thể (màu/size/SKU/tồn kho), upload/xóa ảnh (JPG/PNG/WEBP ≤ 5MB), lọc theo tình trạng tồn kho (`Sắp hết hàng`, `Hết hàng`), và REST API quản lý danh mục.
- **Quản lý Mã giảm giá (Voucher):** Tạo/bật/tắt/xóa mã giảm giá theo `%` (có trần giảm tối đa) hoặc số tiền cố định, giới hạn đơn tối thiểu, lượt dùng và thời hạn.
- **Quản lý Đơn hàng:** Đổi trạng thái đơn lẻ / hàng loạt theo vòng đời hợp lệ, timeline lịch sử `OrderStatusHistory`, nút **Xác nhận đã thanh toán** (cho đơn chuyển khoản VietQR), tải hóa đơn PDF, tự động gửi email thông báo trạng thái mới cho khách.
- **Quản lý Người dùng & Phân quyền:** Phân quyền rõ ràng giữa Quản trị viên (`RoleID = 1`) và Nhân viên (`RoleID = 2`).
- **Sao lưu & Khôi phục Database:** Sao lưu/khôi phục MySQL (`mysqldump`/`mysql`), tải file `.sql`, tự động tạo bản sao lưu an toàn trước khi khôi phục, hỗ trợ chạy lịch tự động hằng ngày qua Laravel Scheduler.

---

## Yêu cầu hệ thống

| Phần mềm | Phiên bản | Ghi chú |
|---|---|---|
| PHP | 8.3 trở lên | Bật các extension: `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `fileinfo`, `openssl` |
| Composer | 2.x | |
| MySQL | 8.0 trở lên | |

> Không cần Node.js hay npm: toàn bộ tài nguyên giao diện tĩnh (CSS/JS/ảnh) nằm sẵn trong `public/`.

---

## Chạy bằng Docker (một lệnh)

Chỉ cần Docker Desktop, không cần cài PHP, Composer hay MySQL:

```bash
docker compose up --build
```

Mở `http://localhost:8080`. Lần chạy đầu tự tạo bảng và nạp dữ liệu mẫu. Gồm ba service: `web` (Laravel), `ai` (FastAPI, chỉ gọi được trong mạng Docker) và `mysql`.

- Có file `.env` thì các khóa email, Google, VNPay trong đó được dùng lại. Kết nối database luôn trỏ vào MySQL của Docker, không đụng MySQL trên máy.
- Đăng nhập Google cần thêm Redirect URI `http://localhost:8080/Account/GoogleCallback`.
- Xóa toàn bộ dữ liệu Docker để làm lại: `docker compose down -v`.
- Chưa hỗ trợ trong Docker: sao lưu và khôi phục database. Ảnh sản phẩm do admin tải lên sẽ mất khi tạo lại container.

---

## Cài đặt thủ công

```bash
# 1. Clone dự án
git clone https://github.com/kakout0201/FashionStore-Laravel.git
cd FashionStore-Laravel

# 2. Cài thư viện PHP
composer install

# 3. Tạo file cấu hình .env và sinh APP_KEY
copy .env.example .env        # Linux/macOS: cp .env.example .env
php artisan key:generate
```

Mở `.env` và điền thông tin MySQL trên máy của bạn:

```ini
DB_DATABASE=fashionstore
DB_USERNAME=root
DB_PASSWORD=mat_khau_mysql_cua_ban
```

Tiếp tục chạy migration kèm dữ liệu mẫu và khởi động server:

```bash
# 4. Tạo database (nếu chưa có), tạo bảng và nạp dữ liệu mẫu
php artisan migrate --seed --force

# 5. Chạy ứng dụng
php artisan serve
```

Truy cập: `http://127.0.0.1:8000` *(có thể gộp bước 2, 3, 4 bằng lệnh `composer setup`)*.

---

## Tài khoản mẫu & Phân quyền

| Vai trò | RoleID | Tài khoản | Mật khẩu | Quyền hạn |
|---|---|---|---|---|
| Quản trị viên | 1 | `admin` | `123456` | Toàn bộ trang quản trị (gồm Người dùng & Sao lưu/Khôi phục) |
| Nhân viên | 2 | *(tạo trong Admin)* | — | Dashboard, Sản phẩm, Danh mục, Đơn hàng, Mã giảm giá |
| Khách hàng | 3 | `nguyenvana`, `tranthib`, ... | `123456` | Trang cửa hàng, giỏ hàng, đặt hàng, đánh giá sản phẩm |

> **Lưu ý dữ liệu mẫu:** Các đơn hàng mẫu có ngày đặt trong **tháng 11/2024**. Khi xem Dashboard, chọn khoảng ngày bao gồm tháng 11/2024 để biểu đồ hiển thị dữ liệu. Để nạp lại dữ liệu từ đầu: `php artisan migrate:fresh --seed`.

---

## Cấu hình các dịch vụ ngoài (`.env`)

Sau mỗi lần sửa `.env`, chạy `php artisan config:clear` để nạp cấu hình mới.

### 1. Email SMTP (OTP quên mật khẩu, Hóa đơn, Cập nhật trạng thái đơn)
Với Gmail, cần bật xác minh 2 bước và tạo **App Password** (16 ký tự):
```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=email_cua_ban@gmail.com
MAIL_PASSWORD=app_password_16_ky_tu
```

### 2. Đăng nhập bằng Google (OAuth 2.0)
Tạo OAuth Client ID (Web application) tại [Google Cloud Console](https://console.cloud.google.com/apis/credentials), thêm Authorized Redirect URI `http://127.0.0.1:8000/Account/GoogleCallback`, rồi điền:
```ini
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxx
GOOGLE_REDIRECT_URI="${APP_URL}/Account/GoogleCallback"
```

### 3. Chuyển khoản nhanh VietQR
```ini
VIETQR_BANK_ID=MB
VIETQR_ACCOUNT_NO=0123456789
VIETQR_ACCOUNT_NAME="NGUYEN VAN A"
VIETQR_TEMPLATE=compact2
```
*(Mã ngân hàng phổ biến: `MB`, `VCB`, `TCB`, `ACB`, `BIDV`, `VPB`, `TPB`, `ICB`.)*

### 4. Cổng thanh toán VNPay Sandbox
Đăng ký tài khoản test tại https://sandbox.vnpayment.vn/devreg/ để nhận `TmnCode` và `HashSecret`:
```ini
VNPAY_TMN_CODE=MA_TMN_CUA_BAN
VNPAY_HASH_SECRET=CHUOI_SECRET_CUA_BAN
VNPAY_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html
VNPAY_RETURN_URL="${APP_URL}/Payment/VnpayReturn"
```
*(Nếu chưa điền key VNPay/VietQR, hệ thống tự động dùng chế độ thanh toán giả lập để demo bình thường.)*

### 5. Sao lưu & Khôi phục Database
```ini
AUTO_BACKUP_ENABLED=false
AUTO_BACKUP_TIME=02:00
BACKUP_PATH=D:/Backups
MYSQLDUMP_PATH="C:/Program Files/MySQL/MySQL Server 8.0/bin/mysqldump.exe"
MYSQL_PATH="C:/Program Files/MySQL/MySQL Server 8.0/bin/mysql.exe"
```
- Chạy sao lưu thủ công: `php artisan backup:run`
- Chạy lịch sao lưu tự động: `php artisan schedule:work` (hoặc cấu hình Cron / Windows Task Scheduler gọi `php artisan schedule:run` mỗi phút).

---

## Kiểm thử tự động

```bash
php artisan test
```

Bộ kiểm thử gồm **137 test** (Unit + Feature) bao phủ: `PasswordHasher` (`bcrypt` + lazy rehash), đăng nhập/đăng ký, Google OAuth, OTP, giỏ hàng, Voucher, đặt hàng/hủy đơn, VNPay Sandbox/VietQR, hóa đơn PDF, email đổi trạng thái, đánh giá sản phẩm, báo cáo Dashboard, cảnh báo tồn kho, CRUD sản phẩm/danh mục/người dùng và sao lưu/khôi phục database.

> Test chạy trên database riêng `fashionstore_testing` (khai báo trong `phpunit.xml`, tự tạo ở lần chạy đầu), **không ảnh hưởng dữ liệu chính**.

---

## Cấu trúc thư mục chính

```text
app/
  Enums/                OrderStatus, PaymentMethod, PaymentStatus, ShippingMethod
  Helpers/              CustomerSession, CartSessionHelper, PasswordHasher
  Http/
    Controllers/        Trang cửa hàng (Home, Product, Cart, Order, Payment, Review, Account, ForgotPassword, GoogleLogin, ThongKe)
    Controllers/Admin/  Trang quản trị (Dashboard, Product, Category, Order, Voucher, User, Backup)
    Controllers/Api/    REST API quản trị danh mục
    Middleware/         customer.auth, admin, admin.only
  Mail/                 OrderInvoiceMail, OrderStatusChangedMail
  Models/               17 model Eloquent (kế thừa LegacyModel)
  Rules/                ValidFullName, VietnamesePhone
  Services/             CartService, OrderService, VoucherService, PaymentService, InvoicePdfService, ShippingService, ProductImageStorage, DatabaseBackupService
database/
  migrations/           Các bảng hệ thống + Vouchers + ProductReviews
  seeders/              Dữ liệu mẫu tiếng Việt
public/Content/         CSS, JS, hình ảnh tĩnh
resources/views/        Giao diện Blade (layouts, storefront, admin, emails)
tests/                  137 Unit & Feature tests
ai-service/             AI Service (Python FastAPI)
docs/ai-assistant/      Đặc tả và nhật ký review của trợ lý AI
```

---

## Xử lý sự cố thường gặp

| Lỗi | Cách xử lý |
|---|---|
| `'php' is not recognized` | Thêm thư mục cài PHP vào `PATH`, sau đó mở lại terminal / VS Code. |
| `Access denied for user 'root'@'localhost'` | Kiểm tra lại `DB_PASSWORD` trong `.env`. |
| `Unknown database 'fashionstore'` | Chạy `php artisan migrate --seed --force`, lệnh này tự tạo database còn thiếu. |
| Lỗi sau khi chỉnh sửa `.env` | Chạy `php artisan config:clear`. |
| Google báo `redirect_uri_mismatch` | Đảm bảo `GOOGLE_REDIRECT_URI` khớp tuyệt đối với Authorized Redirect URI trên Google Cloud (gồm cả `127.0.0.1` / `localhost` và cổng). |
| Không gửi được email | Kiểm tra `MAIL_USERNAME` / `MAIL_PASSWORD` (phải dùng App Password với Gmail). |
| Sao lưu báo `mysqldump ... error 2004` | Kiểm tra lại `MYSQLDUMP_PATH` trong `.env` và đảm bảo dịch vụ MySQL đang chạy. |

---

## Tài liệu tham khảo trong dự án

- [SO_SANH_CHUC_NANG.md](docs/history/SO_SANH_CHUC_NANG.md) — Đối chiếu chức năng bản ASP.NET MVC 5 gốc và bản Laravel 13.
- [MIGRATION_PROGRESS.md](docs/history/MIGRATION_PROGRESS.md) — Nhật ký chuyển đổi dự án theo từng giai đoạn.
