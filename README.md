# Task17 — Backend PHP thuần

Dự án API quản lý tin tức, tài khoản và file cho nhiệm vụ 17. Mục tiêu là phân chia trách nhiệm rõ ràng, sử dụng PDO Prepared Statements, xác thực Access Token và trả JSON thống nhất. Không dùng framework, Composer hay giao diện frontend.

## Môi trường hiện tại

- PHP 8.2.12, Apache 2.4.58 của XAMPP, MariaDB 10.4.32.
- Apache cổng **9000**; MySQL/MariaDB cổng **3307**, database **task17**.
- Thư mục: `C:\xampp\htdocs\task17`.
- Dự án: http://localhost:9000/task17/ ; API: http://localhost:9000/task17/api/ .
- Tiếp tục dùng `backend/config/config.php` để tạo PDO. Thông số kết nối gốc được giữ nguyên, lấy tập trung từ `.env`. `api/config/database.php` chỉ nạp kết nối cũ.
- Database đã có và chưa có bảng ở thời điểm kiểm tra ban đầu. Migration chỉ bổ sung bốn bảng, không tạo lại database hoặc xóa dữ liệu.

## Cấu trúc thư mục

```text
task17/
├── api/
│   ├── bootstrap.php
│   ├── index.php
│   ├── error.php
│   ├── config/{constants.php,database.php}
│   ├── helpers/{env.php,request.php,response.php,validator.php}
│   ├── middleware/auth.php
│   ├── models/{User.php,News.php,File.php}
│   ├── auth/{register.php,login.php,logout.php}
│   ├── public/{news.php,news-detail.php}
│   ├── private/{create.php,update.php,delete.php,search.php,sort.php}
│   └── files/{upload.php,delete.php}
├── backend/config/{config.php,test.php}
├── frontend/                 # Thư mục cũ, không xây dựng giao diện
├── uploads/{.gitkeep,.htaccess}
├── database/{migration.sql,migrate.php}
├── postman/task17.postman_collection.json
├── tests/integration.php
├── .env                     # Không đưa vào Git
├── .env.example
├── .gitignore
├── .htaccess
├── README.md
└── TEST_REPORT.md
```

Các file xử lý API nằm trong `api`. Model phụ trách SQL; helper xử lý request/response/validation; middleware xác thực; endpoint điều phối. Thư mục `backend/config` cũ được giữ lại và chặn HTTP. Migration và bộ kiểm thử chỉ chạy bằng CLI.

## Cấu hình môi trường và MySQL

Máy hiện tại đã có `.env` hoạt động. Trên bản sao mới, tại thư mục dự án:

```powershell
Copy-Item .env.example .env
```

Điền thông tin MySQL thực tế của máy; không chép đè `.env` đang sử dụng. Cấu hình mẫu không chứa mật khẩu thật:

```dotenv
APP_NAME=Task17
APP_ENV=local
APP_DEBUG=false
APP_URL=http://localhost:9000/task17
DB_HOST=127.0.0.1
DB_PORT=3307
DB_NAME=task17
DB_USER=root
DB_PASSWORD=
TOKEN_EXPIRE=86400
MAX_FILE_SIZE=5242880
```

`DB_PASSWORD` phải khớp tài khoản MySQL của bạn. Bộ đọc `.env` là PHP thuần, hỗ trợ dòng trống, comment và giá trị trong dấu nháy. Biến môi trường hệ điều hành được ưu tiên. Không nội suy hoặc thực thi nội dung cấu hình.

Các hằng số dùng chung trong `api/config/constants.php`: APP_NAME, APP_URL, API_URL, BASE_PATH, UPLOAD_PATH, MAX_FILE_SIZE, TOKEN_EXPIRE, DEFAULT_PAGE_SIZE, ALLOWED_FILE_TYPES. Mặc định 10 bản ghi/trang, token 86400 giây, file tối đa 5 MB; cấu hình có thể giảm giới hạn upload, không vượt 5 MB. Thời gian API/database dùng UTC. APP_DEBUG không bật hiển thị lỗi SQL hoặc thông tin nhạy cảm trong response.

Cần extension `pdo_mysql`, `fileinfo`, `mbstring`; bộ kiểm thử cần thêm `curl`. XAMPP hiện tại đã có đầy đủ.

## Bổ sung cấu trúc database

Migration đã được áp dụng trên máy hiện tại. Có thể chạy lại:

```powershell
& C:\xampp\php\php.exe .\database\migrate.php
```

Hoặc mở http://localhost:9000/phpmyadmin/ → chọn database `task17` → Import `database/migration.sql`. Không cần tạo lại database. Không dùng DROP hoặc TRUNCATE.

- `users`: email UNIQUE; mật khẩu lưu bằng password_hash().
- `news`: khóa ngoại author_id, trạng thái draft/published, index trạng thái/thời gian, tác giả/thời gian và thumbnail.
- `files`: tên và đường dẫn UNIQUE, chủ sở hữu, MIME và dung lượng.
- `access_tokens`: token_hash UNIQUE, index user_id/expires_at, khóa ngoại đến users.
- Các bảng dùng InnoDB, utf8mb4 và utf8mb4_unicode_ci; token hash dùng ascii_bin.

`CREATE TABLE IF NOT EXISTS` không thay đổi bảng cùng tên đã có nhưng khác schema. Khi triển khai sang database có cấu trúc khác, cần đối chiếu và viết ALTER bổ sung riêng; không xóa bảng để thay cấu trúc.

## Chạy bằng XAMPP

1. Mở XAMPP, bật Apache và MySQL; giữ cổng 9000 và 3307.
2. Đặt mã nguồn trong `C:\xampp\htdocs\task17`, cấu hình `.env`, chạy migration nếu chưa chạy.
3. Apache cần mod_rewrite, mod_headers, AllowOverride All và PHP. Cấu hình hiện tại đã hỗ trợ và được kiểm tra trực tiếp.
4. Mở http://localhost:9000/task17/api/ để nhận JSON thông báo API hoạt động.

PHP upload_max_filesize cần ít nhất 5M, post_max_size lớn hơn 5M; hiện tại cả hai là 40M. API giới hạn từng file ở 5242880 byte. Lần triển khai này không thay cấu hình XAMPP toàn cục. Nếu đổi tên thư mục dự án, sửa APP_URL và các ErrorDocument `/task17/api/error.php` trong `.htaccess`.

## Danh sách API

Base URL: `http://localhost:9000/task17/api`. Đường dẫn dưới đây nối sau base URL.

| Phương thức | Đường dẫn | Xác thực | Thành công |
|---|---|---|---|
| GET | `/` | Không | 200, kiểm tra API |
| POST | `/auth/register.php` | Không | 201, tạo tài khoản |
| POST | `/auth/login.php` | Không | 200, user và Access Token |
| POST | `/auth/logout.php` | Bearer | 200, thu hồi token hiện tại |
| GET | `/public/news.php?page=1&limit=10` | Không | 200, chỉ published |
| GET | `/public/news-detail.php?id=1` | Không | 200, bài published và tên tác giả |
| POST | `/private/create.php` | Bearer | 201, thêm bài |
| PUT | `/private/update.php?id=1` | Bearer, chủ bài | 200, cập nhật một phần/toàn bộ |
| DELETE | `/private/delete.php?id=1` | Bearer, chủ bài | 200, xóa bài |
| GET | `/private/search.php?keyword=cong-nghe&status=published&page=1&limit=10` | Bearer | 200, tìm bài của mình |
| GET | `/private/sort.php?sort_by=created_at&order=desc&page=1&limit=10` | Bearer | 200, sắp xếp bài của mình |
| POST | `/files/upload.php` | Bearer | 201, lưu file và metadata |
| DELETE | `/files/delete.php?id=1` | Bearer, chủ file | 200, xóa file và metadata |

`api/error.php` là trình xử lý lỗi Apache nội bộ, dùng JSON cho lỗi truy cập và đường dẫn không tồn tại.

Tìm kiếm hỗ trợ title, description, content và status; `status` là bộ lọc tùy chọn. Ký tự % và _ được tìm như văn bản. sort_by chỉ nhận id/title/created_at/updated_at; order nhận asc/desc, không phân biệt hoa thường. page từ 1 đến 1000000; limit từ 1 đến 100. Private search/sort chỉ trả bài của mình; public luôn ẩn bản nháp.

## Ví dụ Request/Response

Đăng ký, đăng nhập, thêm và sửa bài dùng `Content-Type: application/json`. Upload dùng multipart/form-data, trường file. Tham số id/phân trang đặt trên query.

Đăng ký `POST /auth/register.php`:

```json
{"name":"Sinh viên Task17","email":"student.task17@example.test","password":"Task17Pass!2026"}
```

Tên tối đa 100 ký tự; email hợp lệ, tối đa 254 ký tự và không trùng; mật khẩu ít nhất 8 ký tự, tối đa 72 byte do bcrypt. Response không trả password.

Đăng nhập `POST /auth/login.php`:

```json
{"email":"student.task17@example.test","password":"Task17Pass!2026"}
```

Response đăng nhập, token và thời gian dưới đây chỉ là minh họa:

```json
{
  "success": true,
  "status": 200,
  "message": "Đăng nhập thành công.",
  "data": {
    "user": {"id":1,"name":"Sinh viên Task17","email":"student.task17@example.test","created_at":"2026-12-14 00:00:00","updated_at":"2026-12-14 00:00:00"},
    "access_token": "<ACCESS_TOKEN_NHAN_TU_API>",
    "token_type": "Bearer",
    "expires_in": 86400,
    "expires_at": "2026-12-15 00:00:00 UTC"
  }
}
```

Thêm bài `POST /private/create.php`:

```json
{"title":"Tin công nghệ","description":"Mô tả ngắn","content":"Nội dung bài viết","status":"published"}
```

title tối đa 255 ký tự, description tối đa 2000 ký tự (cho phép rỗng), content tối đa 200000 ký tự. Ba trường này phải có khi tạo. status mặc định draft nếu bỏ qua; chỉ chấp nhận draft/published. JSON body tối đa 1 MB. PUT chỉ cần ít nhất một trường hỗ trợ:

```json
{"title":"Tiêu đề mới","thumbnail":"uploads/<TEN_ANH_NGAU_NHIEN>.png","status":"published"}
```

Thumbnail nhận file_path do API upload trả về của chính tài khoản hiện tại; chỉ nhận ảnh, không nhận PDF, URL bên ngoài hay đường dẫn tự nhập. Dùng `"thumbnail": null` để gỡ ảnh. Xóa bài không tự xóa file; gọi API xóa file khi cần.

Response thành công:

```json
{"success":true,"status":201,"message":"Tạo tin tức thành công.","data":{"id":1,"title":"Tin công nghệ","description":"Mô tả ngắn","content":"Nội dung bài viết","thumbnail":null,"author_id":1,"status":"published","created_at":"2026-12-14 00:00:00","updated_at":"2026-12-14 00:00:00"}}
```

Response danh sách có kết quả ở data.items, phân trang ở data.pagination gồm page/limit/total/total_pages. Ví dụ trang rỗng:

```json
{"success":true,"status":200,"message":"Lấy danh sách tin tức thành công.","data":{"items":[],"pagination":{"page":1,"limit":10,"total":0,"total_pages":0}}}
```

Response lỗi:

```json
{"success":false,"status":401,"message":"Access Token không hợp lệ hoặc đã hết hạn.","data":null}
```

HTTP status thực tế luôn trùng trường status: 200 thành công; 201 tạo mới; 400 request/JSON hỏng; 401 chưa xác thực; 403 không có quyền; 404 không tồn tại; 405 sai phương thức; 409 trùng email hoặc file đang dùng; 413 quá dung lượng; 415 sai Content-Type/MIME/định dạng; 422 dữ liệu không đạt điều kiện; 500 lỗi máy chủ.

## Access Token và file

Sau khi đăng nhập, gửi header:

```http
Authorization: Bearer <ACCESS_TOKEN_NHAN_TU_API>
```

Token tạo bằng random_bytes(32), trả dạng 64 ký tự hex. Database chỉ lưu SHA-256 của token. Token hết hạn trả 401; đăng xuất thu hồi token hiện tại. Mỗi lần đăng nhập tạo token độc lập.

Upload cho phép JPG/JPEG/PNG/WEBP/PDF, kiểm tra đuôi file và MIME thực bằng Fileinfo; ảnh còn được kiểm tra bằng getimagesize. Tên file được tạo ngẫu nhiên. Response có id, original_name, file_name, file_path, file_type, file_size, uploaded_by, created_at và url.

Xóa file kiểm tra quyền sở hữu, đường dẫn thực trong uploads và bài viết tham chiếu. File đang làm thumbnail trả 409, kể cả bài nháp. Gỡ thumbnail trước khi xóa. Nếu file vật lý đã mất, API vẫn cho dọn bản ghi hợp lệ còn sót. Bình thường, file được đổi sang tên tạm ẩn, xóa database rồi dọn vật lý; nếu database thất bại sẽ phục hồi tên cũ. Nếu hệ thống tệp không dọn được file tạm, API trả 500 rõ ràng.

.htaccess chặn .env/.git, config/model/helper/middleware, backend, database, postman, tests; tắt directory listing và thực thi PHP trong uploads. File upload chỉ được tải với tên máy chủ tạo, có nosniff, Content-Disposition attachment và CSP sandbox. URL tải file là công khai; upload/xóa vẫn cần token. Không đặt CORS wildcard. Lỗi API không tiết lộ SQL, mật khẩu hay token hash.

## Sử dụng Postman

1. Import `postman/task17.postman_collection.json` bằng File → Import.
2. Kiểm tra collection variable base_url = `http://localhost:9000/task17/api`. token/news_id/file_id ban đầu trống; có email/password mẫu và thumbnail_path.
3. Gửi Authentication → Đăng ký. Nếu nhận 409, đổi biến email hoặc đăng nhập bằng tài khoản đã tạo.
4. Gửi Đăng nhập; script tự lưu token. Private News và File Management kế thừa Bearer Auth của collection.
5. Gửi Thêm tin; script tự lưu news_id. Tiếp theo thử danh sách, chi tiết, tìm kiếm, sắp xếp và cập nhật.
6. Gửi Upload: Body → form-data → dòng file → Select Files. Không tự đặt Content-Type; Postman tạo boundary. Script lưu file_id và thumbnail_path.
7. Để đặt ảnh đại diện, thay null trong request cập nhật thành `"{{thumbnail_path}}"`. Thử xóa file để nhận 409, sau đó gửi thumbnail null và xóa lại.
8. Xóa bài/file thử khi dùng xong; chạy Đăng xuất cuối cùng. Xóa token trước khi export/chia sẻ collection.

Collection có đủ 12 endpoint nghiệp vụ và request kiểm tra API, chia bốn nhóm theo yêu cầu. Script kiểm tra HTTP status/JSON và tự lưu biến; body mẫu đã sẵn. Upload cần chọn file cục bộ. Không chạy toàn bộ Collection Runner theo thứ tự mặc định vì Đăng xuất nằm trong nhóm Authentication và các request sau cần token.

## Kiểm thử tự động

Đã kiểm thử trực tiếp trên Apache cổng 9000. Xem TEST_REPORT.md để biết kết quả từng endpoint và trường hợp lỗi.

Chạy tại thư mục dự án khi Apache/MySQL hoạt động:

```powershell
& C:\xampp\php\php.exe .\tests\integration.php
```

Bộ test tạo hai tài khoản có tiền tố ngẫu nhiên, bài viết và file thử; dọn đúng dữ liệu mình tạo trong finally, không DROP/TRUNCATE hoặc reset AUTO_INCREMENT. Kết quả ở tests/test-results.json (Git bỏ qua). ID có thể tăng dù bảng đã rỗng lại; đây là hành vi bình thường. Canary PHP trong uploads chỉ được tạo để kiểm tra HTTP bị chặn rồi xóa ngay.

Kiểm tra cú pháp:

```powershell
Get-ChildItem -Recurse -File -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
```

## Đưa dự án lên GitHub

Repository đã có lịch sử trên nhánh main; origin hiện tại là `https://github.com/Wuatthei/task17.git`. Lần triển khai này giữ nguyên lịch sử/remote, không commit và không push.

.gitignore bỏ qua .env, cấu hình riêng, log, dữ liệu uploads và kết quả test; vẫn theo dõi .env.example, uploads/.gitkeep và uploads/.htaccess. Không export token thật vào Postman Collection, không đưa dữ liệu cá nhân hoặc dump database lên Git.

Tại thư mục dự án, kiểm tra trước khi commit:

```powershell
git status --short
git remote -v
git check-ignore .env
git add .
git diff --cached
git commit -m "Complete Task 17 PHP Backend API"
```

Chỉ sau khi xác nhận origin ở trên đúng repository bạn muốn nhận mã nguồn, chạy:

```powershell
git push -u origin main
```

Không cần git init hoặc thêm lại origin trên máy này. Nếu tạo bản sao hoàn toàn mới chưa có Git, dùng các lệnh sau và thay URL bằng repository đã xác nhận:

```bash
git init
git add .
git commit -m "Complete Task 17 PHP Backend API"
git branch -M main
git remote add origin <GITHUB_REPOSITORY_URL>
git push -u origin main
```
