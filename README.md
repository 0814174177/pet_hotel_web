# Pet Hotel Web

Dự án Website quản lý khách sạn thú cưng sử dụng Laravel, PHP, Oracle Database, HTML, CSS, JavaScript và AJAX.

## 1. Công nghệ sử dụng

- Laravel
- PHP
- Oracle Database Free / Oracle AI Database Free
- Oracle Instant Client
- PHP OCI8 Extension
- HTML, CSS, JavaScript
- AJAX
- Composer
- Node.js và npm

Lưu ý:

Laragon không bắt buộc, nhưng được khuyến nghị nếu dùng Windows vì Laragon giúp cài và quản lý PHP/Composer dễ hơn.

Nếu dùng Laragon, vẫn phải cài thêm:

- Oracle Database
- Oracle Instant Client
- PHP OCI8 Extension

Laragon không thay thế Oracle Database.

---

## 2. Yêu cầu môi trường

Trước khi chạy project, cần cài các phần mềm sau:

- Git
- PHP
- Composer
- Oracle Database Free hoặc Oracle AI Database Free
- Oracle Instant Client
- PHP OCI8 Extension
- Oracle SQL Developer hoặc DBeaver

Kiểm tra PHP đã nhận OCI8 chưa:

```bash
php -m | findstr oci8
```

Nếu có kết quả:

```txt
oci8
```

nghĩa là PHP đã kết nối được với Oracle thông qua OCI8.

---

## 3. Clone project từ GitHub

Chạy lệnh:

```bash
git clone https://github.com/0814174177/pet_hotel_web.git
```

Sau đó vào thư mục project:

```bash
cd pet_hotel_web
```

---

## 4. Cài thư viện PHP

Chạy:

```bash
composer install
```

Lệnh này sẽ cài các package PHP theo file:

```txt
composer.json
composer.lock
```

---

## 5. Cài thư viện frontend

Chạy:

```bash
npm install
```

Nếu project có dùng Vite, chạy thêm:

```bash
npm run dev
```

---

## 6. Tạo file .env

Project không push file `.env` lên Git vì file này chứa thông tin riêng của từng máy.

Mỗi người cần copy file `.env.example` thành `.env`.

Trên Windows CMD:

```bash
copy .env.example .env
```

Trên Git Bash hoặc macOS/Linux:

```bash
cp .env.example .env
```

Sau đó tạo APP_KEY:

```bash
php artisan key:generate
```

---

## 7. Cấu hình Oracle trong file .env

Mở file `.env`, sửa phần database như sau:

```env
DB_CONNECTION=oracle
DB_HOST=127.0.0.1
DB_PORT=1521
DB_DATABASE=FREEPDB1
DB_SERVICE_NAME=FREEPDB1
DB_USERNAME=pet_hotel_web
DB_PASSWORD=your_password
DB_CHARSET=AL32UTF8
```

Trong đó:

```txt
DB_USERNAME = user/schema Oracle của máy bạn
DB_PASSWORD = mật khẩu Oracle của user đó
DB_SERVICE_NAME = thường là FREEPDB1 nếu dùng Oracle Database Free
```

Lưu ý: không dùng tài khoản `root` vì `root` là tài khoản của MySQL, không phải Oracle.

---

## 8. Tạo user Oracle cho project

Mở Oracle SQL Developer.

Đăng nhập bằng user quản trị như `SYSTEM` hoặc `SYS`.

Nếu dùng `SYSTEM`:

```txt
Username: system
Role: default
Service name: FREEPDB1
```

Nếu dùng `SYS`:

```txt
Username: sys
Role: SYSDBA
Service name: FREEPDB1
```

Sau khi kết nối thành công, chạy SQL sau để tạo user cho project:

```sql
CREATE USER pet_hotel_web IDENTIFIED BY "123456";

GRANT CREATE SESSION TO pet_hotel_web;
GRANT CREATE TABLE TO pet_hotel_web;
GRANT CREATE SEQUENCE TO pet_hotel_web;
GRANT CREATE TRIGGER TO pet_hotel_web;
GRANT CREATE VIEW TO pet_hotel_web;
GRANT CREATE PROCEDURE TO pet_hotel_web;

ALTER USER pet_hotel_web QUOTA UNLIMITED ON USERS;
```

Nếu user đã tồn tại, chạy:

```sql
ALTER USER pet_hotel_web IDENTIFIED BY "123456";
ALTER USER pet_hotel_web ACCOUNT UNLOCK;

GRANT CREATE SESSION TO pet_hotel_web;
GRANT CREATE TABLE TO pet_hotel_web;
GRANT CREATE SEQUENCE TO pet_hotel_web;
GRANT CREATE TRIGGER TO pet_hotel_web;
GRANT CREATE VIEW TO pet_hotel_web;
GRANT CREATE PROCEDURE TO pet_hotel_web;

ALTER USER pet_hotel_web QUOTA UNLIMITED ON USERS;
```

Sau đó trong file `.env`, để:

```env
DB_USERNAME=pet_hotel_web
DB_PASSWORD=123456
```

---

## 9. Clear config Laravel

Sau khi sửa `.env`, chạy:

```bash
php artisan config:clear
php artisan optimize:clear
```

Kiểm tra Laravel đã nhận database Oracle chưa:

```bash
php artisan tinker
```

Trong tinker nhập:

```php
config('database.default');
```

Nếu kết quả là:

```txt
oracle
```

nghĩa là Laravel đã đọc đúng cấu hình Oracle.

Có thể test kết nối Oracle:

```php
DB::select('select 1 from dual');
```

Nếu không lỗi là kết nối thành công.

---

## 10. Chạy migration và seeder

Nếu database Oracle đang trống, chạy:

```bash
php artisan migrate --seed
```

Nếu muốn xóa toàn bộ bảng cũ và tạo lại từ đầu:

```bash
php artisan migrate:fresh --seed
```

Lưu ý: chỉ dùng `migrate:fresh --seed` khi chắc chắn database không có dữ liệu quan trọng, vì lệnh này sẽ xóa các bảng cũ.

---

## 11. Chạy project

Chạy Laravel server:

```bash
php artisan serve
```

Sau đó mở trình duyệt:

```txt
http://127.0.0.1:8000
```

Nếu có chạy frontend bằng Vite thì mở thêm terminal khác và chạy:

```bash
npm run dev
```

---

## 12. Quy tắc làm việc với Git

Không code trực tiếp trên branch `main`.

Branch chính để nhóm phát triển là:

```txt
dev
```

Trước khi làm chức năng mới, luôn cập nhật code mới nhất:

```bash
git checkout dev
git pull origin dev
```

Sau đó tạo branch riêng:

```bash
git checkout -b feature/ten-chuc-nang
```

Ví dụ:

```bash
git checkout -b feature/booking-page
```

---

## 13. Quy ước đặt tên branch

Dùng các dạng sau:

```txt
feature/ten-chuc-nang
fix/ten-loi
database/ten-thay-doi-database
docs/ten-tai-lieu
```

Ví dụ:

```txt
feature/customer-booking
feature/payment-page
fix/login-validation
fix/oracle-migration-error
database/add-booking-trigger
docs/update-readme
```

---

## 14. Quy trình commit và push code

Sau khi sửa code, kiểm tra trạng thái:

```bash
git status
```

Add file:

```bash
git add .
```

Commit:

```bash
git commit -m "Mo ta ngan gon thay doi"
```

Ví dụ:

```bash
git commit -m "Add booking page UI"
```

Push branch lên GitHub:

```bash
git push -u origin feature/ten-chuc-nang
```

Ví dụ:

```bash
git push -u origin feature/booking-page
```

Sau đó lên GitHub tạo Pull Request vào branch `dev`.

---

## 15. Quy trình lấy code mới nhất từ nhóm

Trước khi bắt đầu code mỗi ngày, chạy:

```bash
git checkout dev
git pull origin dev
```

Nếu đang làm trên branch riêng và muốn cập nhật code mới từ `dev`:

```bash
git checkout feature/ten-chuc-nang
git merge dev
```

Nếu có conflict, sửa conflict trong VS Code, sau đó:

```bash
git add .
git commit -m "Resolve merge conflict"
```

---

## 16. Những file không được push lên Git

Không push các file/thư mục sau:

```txt
.env
vendor/
node_modules/
storage/logs/
*.zip
*.rar
*.7z
```

File `.env.example` được push để mọi người dựa vào đó tạo file `.env` riêng.

File `.env` thật không được push vì có thể chứa mật khẩu database, key ứng dụng và thông tin riêng của từng máy.

---

## 17. Database được chia sẻ như thế nào?

Database thật không được push trực tiếp lên Git.

Project sử dụng:

```txt
database/migrations
database/seeders
```

để tạo lại database.

Mỗi thành viên sau khi clone project chỉ cần chạy:

```bash
php artisan migrate --seed
```

Laravel sẽ tự tạo bảng và dữ liệu mẫu theo migration/seeder.

---

## 18. Lỗi thường gặp

### Lỗi chưa nhận OCI8

Nếu gặp lỗi:

```txt
could not find driver
```

hoặc:

```txt
Call to undefined function oci_connect()
```

cần kiểm tra lại PHP OCI8:

```bash
php -m | findstr oci8
```

### Lỗi sai tài khoản Oracle

Nếu gặp lỗi:

```txt
ORA-01017: invalid username/password
```

kiểm tra lại:

```env
DB_USERNAME
DB_PASSWORD
DB_SERVICE_NAME
```

### Lỗi thiếu bảng cache

Nếu gặp lỗi liên quan bảng `CACHE`, tạm thời để trong `.env`:

```env
CACHE_STORE=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
```

Sau đó chạy lại:

```bash
php artisan config:clear
php artisan optimize:clear
```

---

## 19. Tài khoản demo

Nếu project có seeder tạo tài khoản mẫu, ghi thông tin tại đây.

Ví dụ:

```txt
Admin:
Email: admin@example.com
Password: 12345678

Customer:
Email: customer@example.com
Password: 12345678
```

Nếu chưa có tài khoản demo, cần tạo trong Seeder trước khi dùng phần này.
