# Báo cáo hoàn thành nhiệm vụ 17

Đã triển khai trực tiếp trong `C:\xampp\htdocs\task17`. Thời điểm kiểm thử: **14/12/2026 00:40:53 (GMT+7)**.

**Kết quả:** 156/156 kiểm tra đạt; 0 lỗi. Toàn bộ 29 tệp PHP qua `php -l`. Apache 9000 và MySQL 3307 hoạt động; 12 API nghiệp vụ và endpoint kiểm tra API đã được kiểm tra qua HTTP thực tế.

## 1. Cấu trúc thư mục hoàn chỉnh

Không liệt kê nội dung .git, không đưa giá trị .env vào báo cáo.

```text
task17/
├── api/
│   ├── auth/
│   │   ├── login.php
│   │   ├── logout.php
│   │   └── register.php
│   ├── config/
│   │   ├── constants.php
│   │   └── database.php
│   ├── files/
│   │   ├── delete.php
│   │   └── upload.php
│   ├── helpers/
│   │   ├── env.php
│   │   ├── request.php
│   │   ├── response.php
│   │   └── validator.php
│   ├── middleware/
│   │   └── auth.php
│   ├── models/
│   │   ├── File.php
│   │   ├── News.php
│   │   └── User.php
│   ├── private/
│   │   ├── create.php
│   │   ├── delete.php
│   │   ├── search.php
│   │   ├── sort.php
│   │   └── update.php
│   ├── public/
│   │   ├── news-detail.php
│   │   └── news.php
│   ├── bootstrap.php
│   ├── error.php
│   └── index.php
├── backend/
│   └── config/
│       ├── config.php
│       └── test.php
├── database/
│   ├── migrate.php
│   └── migration.sql
├── frontend/
│   ├── assets/
│   └── components/
├── postman/
│   └── task17.postman_collection.json
├── tests/
│   ├── integration.php
│   └── test-results.json
├── uploads/
│   ├── .gitkeep
│   └── .htaccess
├── .env
├── .env.example
├── .gitignore
├── .htaccess
├── README.md
└── TEST_REPORT.md
```

## 2. Tệp đã tạo và chỉnh sửa

**Tạo mới 37 tệp mã nguồn/cấu hình/tài liệu:**

```text
.env
.env.example
.gitignore
.htaccess
README.md
TEST_REPORT.md
api/auth/login.php
api/auth/logout.php
api/auth/register.php
api/bootstrap.php
api/config/constants.php
api/config/database.php
api/error.php
api/files/delete.php
api/files/upload.php
api/helpers/env.php
api/helpers/request.php
api/helpers/response.php
api/helpers/validator.php
api/index.php
api/middleware/auth.php
api/models/File.php
api/models/News.php
api/models/User.php
api/private/create.php
api/private/delete.php
api/private/search.php
api/private/sort.php
api/private/update.php
api/public/news-detail.php
api/public/news.php
database/migrate.php
database/migration.sql
postman/task17.postman_collection.json
tests/integration.php
uploads/.gitkeep
uploads/.htaccess
```

**Chỉnh sửa một tệp có sẵn:** `backend/config/config.php` — giữ nguyên điểm kết nối PDO và thông số kết nối gốc; đọc từ .env, thêm native prepared statements, charset utf8mb4, múi giờ UTC và để API xử lý lỗi chung thay vì lộ lỗi SQL.

**Giữ nguyên:** `backend/config/test.php`, thư mục frontend, lịch sử Git, nhánh main và remote origin. Tệp test kết nối cũ được chặn HTTP bằng .htaccess.

**Sinh khi kiểm thử:** `tests/test-results.json`, được Git bỏ qua. Không giữ lại tài khoản, token, bài viết, file upload hoặc canary do bộ test tạo.

## 3. API và kết quả kiểm tra từng API

Base URL: `http://localhost:9000/task17/api`.

| API | Kết quả đã kiểm tra | Trạng thái |
|---|---|---|
| POST /auth/register.php | 201 hợp lệ; 409 email trùng; 422 email/mật khẩu/trường sai; 400 JSON hỏng; 415 thiếu Content-Type; 405 sai method; không trả password | Đạt |
| POST /auth/login.php | 200 với token/người dùng; 401 sai mật khẩu; xác minh password hash và token SHA-256 trong DB | Đạt |
| POST /auth/logout.php | 200 thu hồi token hiện tại; 401 token bị thu hồi hoặc không có token | Đạt |
| GET /public/news.php | 200 không cần token; phân trang; ẩn draft; 422 tham số sai | Đạt |
| GET /public/news-detail.php?id=… | 200 bài published và tên tác giả; 404 bản nháp/không tồn tại/đã xóa; 422 ID sai | Đạt |
| POST /private/create.php | 201 tạo published/draft; 401 thiếu token; 422 dữ liệu sai; 403 thumbnail thuộc người khác | Đạt |
| PUT /private/update.php?id=… | 200 sửa đủ title/description/content/thumbnail/status, gỡ thumbnail; 403 sai chủ; 404 thiếu bài; 422 dữ liệu/thumbnail sai | Đạt |
| DELETE /private/delete.php?id=… | 200 xóa bài mình; 403 sai chủ; 404 không tồn tại; 401 thiếu token | Đạt |
| GET /private/search.php | 200 tìm title/description/content/status; lọc status, phân trang, giới hạn theo chủ; 422 tham số sai; SQL Injection bị coi là văn bản | Đạt |
| GET /private/sort.php | 200 với 4 trường × 2 chiều ASC/DESC; chỉ bài của mình; 422 trường/chiều chứa SQL Injection | Đạt |
| POST /files/upload.php | 201 JPG/JPEG/PNG/WEBP/PDF; 413 >5 MB; 415 PHP/MIME giả/sai Content-Type; 422 thiếu/rỗng file; 401 thiếu token | Đạt |
| DELETE /files/delete.php?id=… | 200 xóa bản ghi lẫn file vật lý; 403 sai chủ/đường dẫn traversal; 409 file đang dùng; 404 thiếu file; 401 thiếu token | Đạt |
| GET / và GET /api/ từ gốc dự án | 200 JSON thông báo API hoạt động | Đạt |

Endpoint `api/error.php` là ErrorDocument nội bộ. Đường dẫn API không tồn tại trả 404 JSON; các đường dẫn cấu hình bị chặn trả 403 JSON cùng cấu trúc.

## 4. Kết quả bảo mật, database và công cụ

- Token không hợp lệ, sai định dạng và hết hạn đều trả 401; sau logout không tái sử dụng được.
- Người dùng thứ hai không sửa/xóa bài hoặc xóa file của người thứ nhất, không thấy bài người khác trong private search/sort.
- Bản nháp không xuất hiện ở public list/detail, kể cả sau khi đổi trạng thái từ published.
- Tất cả giá trị SQL đều dùng prepared statements; tên cột và chiều sort nằm trong allowlist. Search escape wildcard % và _.
- Upload kiểm tra Fileinfo và đuôi thực, tên ngẫu nhiên; file PHP và file giả PNG bị từ chối. Đã thử đủ JPG/JPEG/PNG/WEBP/PDF.
- Đã thử đường dẫn ../.env trong thumbnail và trong bản ghi file do test tạo: bị chặn, .env vẫn còn.
- Đã thử canary .php trong uploads: HTTP 403, không thực thi hoặc lộ mã nguồn. Canary đã xóa.
- Đã kiểm tra HTTP 403 cho .env, .git/config, api/config, helpers, models, middleware, bootstrap, backend/config, database/migration.sql, uploads/.htaccess.
- Kiểm tra bổ sung: postman collection, tests/integration.php, README.md đều bị chặn HTTP 403; gốc dự án trả 200.
- Không thiết lập CORS wildcard. Response không chứa password/token_hash/lỗi truy vấn.
- php -l: **29/29 tệp đạt**; git diff --check không có lỗi khoảng trắng.
- Postman JSON có đúng 4 nhóm, 13 request (12 nghiệp vụ + kiểm tra API), đủ các biến yêu cầu. Đã chạy 26 script/26 assertion với response giả lập để xác minh cú pháp, kiểm tra status và tự lưu/xóa biến. Chưa mở ứng dụng Postman để import bằng giao diện.
- Git đã bỏ qua .env, upload thực tế và tests/test-results.json. Collection bàn giao có token/news_id/file_id rỗng, email/password chỉ là dữ liệu mẫu.

Database ban đầu chưa có bảng. Đã bổ sung users/news/files/access_tokens với InnoDB, utf8mb4, primary key, foreign key, unique/index phù hợp; không tạo lại database hoặc thay thông tin kết nối.

Số bản ghi trước và sau kiểm thử:

| Bảng | Trước kiểm thử | Sau dọn dữ liệu thử |
|---|---|---|
| users | 0 | 0 |
| news | 0 | 0 |
| files | 0 | 0 |
| access_tokens | 0 | 0 |

Không sửa/xóa dữ liệu thực tế. Chỉ xóa bản ghi và file thuộc các tài khoản do lần kiểm thử tạo. Không reset AUTO_INCREMENT; ID tiếp theo có thể lớn hơn 1.

## 5. Đối chiếu 17 mục yêu cầu

| Mục | Kết quả |
|---|---|
| 1. Đọc dự án/môi trường | Đã đọc toàn bộ 2 tệp cũ, kiểm tra cấu trúc, kết nối, bảng và Git |
| 2. Nguyên tắc | PHP thuần/PDO, không framework/frontend; comment quan trọng bằng tiếng Việt |
| 3. Cấu trúc | API chia config/helpers/middleware/models/auth/public/private/files, tái sử dụng config cũ |
| 4. Biến môi trường | Có .env, .env.example, bộ đọc PHP thuần; khớp kết nối gốc |
| 5. Biến toàn cục | Đủ các hằng số được yêu cầu, không khai báo lặp trong endpoint |
| 6. Request/Response | JSON/query/multipart/Bearer/method/validation, HTTP status khớp JSON |
| 7. Database | Đã tạo và áp dụng migration bổ sung 4 bảng, không xóa dữ liệu |
| 8. Auth | Register/login/logout, password_hash/password_verify, random token/hash/expiry |
| 9. Public | List/detail published, tác giả, phân trang, 404 |
| 10. Private | CRUD/search/sort, quyền sở hữu, allowlist sort |
| 11. File | Upload 5 MB/MIME/ngẫu nhiên, xóa an toàn/quyền sở hữu/chặn file đang dùng |
| 12. Bảo mật | Prepared statements, bảo vệ .env/nội bộ/uploads, không lộ lỗi/secret, chặn traversal |
| 13. Postman | Collection v2.1, 4 nhóm, body mẫu, script lưu token/news_id/file_id |
| 14. README | Tiếng Việt, đủ môi trường/database/API/Request/Response/Postman/GitHub |
| 15. GitHub | Giữ nguyên repo/remote, thêm .gitignore và hướng dẫn; chưa push theo yêu cầu |
| 16. Kiểm thử | 156/156 đạt trên Apache 9000, có bộ test chạy lại và dọn dữ liệu |
| 17. Bàn giao | Có cây thư mục, danh sách tệp/API/kết quả/yêu cầu/vấn đề/hướng dẫn |

## 6. Vấn đề còn tồn tại và phạm vi xác minh

Không còn lỗi chức năng được phát hiện trong các kiểm thử đã thực hiện. Cần người dùng chọn file cục bộ khi dùng Postman; không thể lưu sẵn đường dẫn file của máy khác trong collection. Import bằng giao diện Postman chưa được thực hiện, nhưng JSON và script đã được kiểm tra.

Các trường hợp hạ tầng như mất điện, lỗi ổ đĩa hoặc commit database thất bại chưa được mô phỏng. Mã có xử lý lỗi và phục hồi tên file khi thao tác database thất bại. Migration hiện tại khớp database ban đầu rỗng; database khác schema cần ALTER bổ sung riêng. Giới hạn page/limit, trạng thái, thumbnail và thời gian UTC được mô tả trong README.

Không cần tạo Git mới. Không thực hiện commit/push, không thay remote. Việc push chờ người dùng cung cấp hoặc xác nhận repository đích.

## 7. Dùng Postman

1. Import task17.postman_collection.json; base_url đã là http://localhost:9000/task17/api.
2. Đăng ký → Đăng nhập, token được lưu tự động.
3. Thêm tin, news_id tự lưu; thử public/detail/search/sort/update.
4. Upload → Body/form-data/file → Select Files, file_id và thumbnail_path tự lưu.
5. Có thể dùng thumbnail_path làm ảnh đại diện; gỡ bằng thumbnail null trước khi xóa file.
6. Xóa bài/file thử, cuối cùng Đăng xuất. Không chạy nguyên collection theo thứ tự mặc định vì logout ở nhóm Authentication.

Xem README.md để có body và response mẫu, validation, chi tiết biến và các lệnh chạy.

## 8. Đưa lên GitHub

Remote hiện có: `https://github.com/Wuatthei/task17.git`, nhánh main, lịch sử được giữ nguyên. Tại thư mục dự án:

```powershell
git status --short
git remote -v
git check-ignore .env
git add .
git diff --cached
git commit -m "Complete Task 17 PHP Backend API"
```

Chỉ sau khi xác nhận origin là đích mong muốn:

```powershell
git push -u origin main
```

Không force push, không tạo lại origin. README có thêm lệnh khởi tạo cho bản sao mới chưa có Git.

## Phụ lục: kiểm tra chi tiết

| # | Kiểm tra | Kết quả | Chi tiết |
|---|---|---|---|
| 1 | API index | Đạt | HTTP 200 |
| 2 | Project root | Đạt | HTTP 200 |
| 3 | Public news without token | Đạt | HTTP 200 |
| 4 | Wrong HTTP method | Đạt | HTTP 405 |
| 5 | Malformed JSON | Đạt | HTTP 400 |
| 6 | JSON array rejected | Đạt | HTTP 400 |
| 7 | Invalid registration email | Đạt | HTTP 422 |
| 8 | Short password | Đạt | HTTP 422 |
| 9 | Missing required fields | Đạt | HTTP 422 |
| 10 | Invalid field type | Đạt | HTTP 422 |
| 11 | Missing JSON Content-Type | Đạt |  |
| 12 | Register user a | Đạt | HTTP 201 |
| 13 | Register hides password a | Đạt |  |
| 14 | Login user a | Đạt | HTTP 200 |
| 15 | Login returns safe user a | Đạt |  |
| 16 | Register user b | Đạt | HTTP 201 |
| 17 | Register hides password b | Đạt |  |
| 18 | Login user b | Đạt | HTTP 200 |
| 19 | Login returns safe user b | Đạt |  |
| 20 | Duplicate email | Đạt | HTTP 409 |
| 21 | Wrong login password | Đạt | HTTP 401 |
| 22 | Login SQL injection rejected | Đạt | HTTP 422 |
| 23 | Database password is hashed | Đạt |  |
| 24 | Database stores token SHA-256 only | Đạt |  |
| 25 | Requires auth: /api/private/create.php | Đạt | HTTP 401 |
| 26 | Requires auth: /api/private/update.php?id=1 | Đạt | HTTP 401 |
| 27 | Requires auth: /api/private/delete.php?id=1 | Đạt | HTTP 401 |
| 28 | Requires auth: /api/private/search.php | Đạt | HTTP 401 |
| 29 | Requires auth: /api/private/sort.php | Đạt | HTTP 401 |
| 30 | Requires auth: /api/files/upload.php | Đạt | HTTP 401 |
| 31 | Requires auth: /api/files/delete.php?id=1 | Đạt | HTTP 401 |
| 32 | Requires auth: /api/auth/logout.php | Đạt | HTTP 401 |
| 33 | Invalid token | Đạt | HTTP 401 |
| 34 | Malformed token | Đạt | HTTP 401 |
| 35 | Expired token | Đạt | HTTP 401 |
| 36 | Create validation | Đạt | HTTP 422 |
| 37 | Invalid news status | Đạt | HTTP 422 |
| 38 | Create published news | Đạt | HTTP 201 |
| 39 | Create draft news | Đạt | HTTP 201 |
| 40 | Public detail and author | Đạt | HTTP 200 |
| 41 | Public detail author privacy | Đạt |  |
| 42 | Draft hidden from detail | Đạt | HTTP 404 |
| 43 | Public pagination | Đạt | HTTP 200 |
| 44 | Public list excludes drafts | Đạt |  |
| 45 | Missing article | Đạt | HTTP 404 |
| 46 | Invalid id: id=0 | Đạt | HTTP 422 |
| 47 | Invalid id: id=-1 | Đạt | HTTP 422 |
| 48 | Invalid id: id[]=1 | Đạt | HTTP 422 |
| 49 | Invalid id: id=1%20OR%201=1 | Đạt | HTTP 422 |
| 50 | Invalid pagination | Đạt | HTTP 422 |
| 51 | Query array rejected | Đạt | HTTP 422 |
| 52 | Search by title and page | Đạt | HTTP 200 |
| 53 | Search pagination totals | Đạt |  |
| 54 | Search text: Mô tả | Đạt | HTTP 200 |
| 55 | Search matched: Mô tả | Đạt |  |
| 56 | Search text: Nội dung | Đạt | HTTP 200 |
| 57 | Search matched: Nội dung | Đạt |  |
| 58 | Search text: draft | Đạt | HTTP 200 |
| 59 | Search matched: draft | Đạt |  |
| 60 | Filter status | Đạt | HTTP 200 |
| 61 | Status filter only drafts | Đạt |  |
| 62 | Invalid status filter | Đạt | HTTP 422 |
| 63 | Search owner isolation | Đạt | HTTP 200 |
| 64 | Search hides other owner | Đạt |  |
| 65 | Search SQL injection treated as text | Đạt | HTTP 200 |
| 66 | Search injection no rows | Đạt |  |
| 67 | Search wildcard literal | Đạt | HTTP 200 |
| 68 | Search percent is not wildcard | Đạt |  |
| 69 | Sort id ASC | Đạt | HTTP 200 |
| 70 | Sort ownership id ASC | Đạt |  |
| 71 | Sort id ordering ASC | Đạt |  |
| 72 | Sort id DESC | Đạt | HTTP 200 |
| 73 | Sort ownership id DESC | Đạt |  |
| 74 | Sort id ordering DESC | Đạt |  |
| 75 | Sort title ASC | Đạt | HTTP 200 |
| 76 | Sort ownership title ASC | Đạt |  |
| 77 | Sort title DESC | Đạt | HTTP 200 |
| 78 | Sort ownership title DESC | Đạt |  |
| 79 | Sort created_at ASC | Đạt | HTTP 200 |
| 80 | Sort ownership created_at ASC | Đạt |  |
| 81 | Sort created_at DESC | Đạt | HTTP 200 |
| 82 | Sort ownership created_at DESC | Đạt |  |
| 83 | Sort updated_at ASC | Đạt | HTTP 200 |
| 84 | Sort ownership updated_at ASC | Đạt |  |
| 85 | Sort updated_at DESC | Đạt | HTTP 200 |
| 86 | Sort ownership updated_at DESC | Đạt |  |
| 87 | Sort SQL injection blocked | Đạt | HTTP 422 |
| 88 | Sort order injection blocked | Đạt | HTTP 422 |
| 89 | Update wrong owner | Đạt | HTTP 403 |
| 90 | Delete wrong owner | Đạt | HTTP 403 |
| 91 | Update missing record | Đạt | HTTP 404 |
| 92 | Delete missing record | Đạt | HTTP 404 |
| 93 | Empty update | Đạt | HTTP 422 |
| 94 | Upload sample.png | Đạt | HTTP 201 |
| 95 | Upload random safe name sample.png | Đạt |  |
| 96 | Upload sample.jpg | Đạt | HTTP 201 |
| 97 | Upload random safe name sample.jpg | Đạt |  |
| 98 | Upload sample.jpeg | Đạt | HTTP 201 |
| 99 | Upload random safe name sample.jpeg | Đạt |  |
| 100 | Upload sample.webp | Đạt | HTTP 201 |
| 101 | Upload random safe name sample.webp | Đạt |  |
| 102 | Upload sample.pdf | Đạt | HTTP 201 |
| 103 | Upload random safe name sample.pdf | Đạt |  |
| 104 | Upload PHP blocked | Đạt | HTTP 415 |
| 105 | Spoofed extension blocked | Đạt | HTTP 415 |
| 106 | Empty file rejected | Đạt | HTTP 422 |
| 107 | Oversized file rejected | Đạt | HTTP 413 |
| 108 | Upload missing file field | Đạt | HTTP 422 |
| 109 | Upload wrong content type | Đạt | HTTP 415 |
| 110 | Uploaded image downloadable | Đạt |  |
| 111 | File delete wrong owner | Đạt | HTTP 403 |
| 112 | File delete missing record | Đạt | HTTP 404 |
| 113 | Use another owner image | Đạt | HTTP 403 |
| 114 | Reject PDF thumbnail | Đạt | HTTP 422 |
| 115 | Reject traversal thumbnail | Đạt | HTTP 422 |
| 116 | Update all supported news fields | Đạt | HTTP 200 |
| 117 | Updated fields persisted | Đạt |  |
| 118 | Updated draft hidden | Đạt | HTTP 404 |
| 119 | Cannot delete in-use file | Đạt | HTTP 409 |
| 120 | Unlink thumbnail and publish | Đạt | HTTP 200 |
| 121 | Published after update | Đạt | HTTP 200 |
| 122 | Database traversal path blocked | Đạt | HTTP 403 |
| 123 | Protected .env still exists | Đạt |  |
| 124 | Delete file 6 | Đạt | HTTP 200 |
| 125 | Physical file removed 6 | Đạt |  |
| 126 | Delete file 7 | Đạt | HTTP 200 |
| 127 | Physical file removed 7 | Đạt |  |
| 128 | Delete file 8 | Đạt | HTTP 200 |
| 129 | Physical file removed 8 | Đạt |  |
| 130 | Delete file 9 | Đạt | HTTP 200 |
| 131 | Physical file removed 9 | Đạt |  |
| 132 | Delete file 10 | Đạt | HTTP 200 |
| 133 | Physical file removed 10 | Đạt |  |
| 134 | Delete news 3 | Đạt | HTTP 200 |
| 135 | Deleted news not found 3 | Đạt | HTTP 404 |
| 136 | Delete news 4 | Đạt | HTTP 200 |
| 137 | Deleted news not found 4 | Đạt | HTTP 404 |
| 138 | HTTP blocked /.env | Đạt | HTTP 403 |
| 139 | HTTP blocked /.git/config | Đạt | HTTP 403 |
| 140 | HTTP blocked /api/config/database.php | Đạt | HTTP 403 |
| 141 | HTTP blocked /api/helpers/env.php | Đạt | HTTP 403 |
| 142 | HTTP blocked /api/models/User.php | Đạt | HTTP 403 |
| 143 | HTTP blocked /api/middleware/auth.php | Đạt | HTTP 403 |
| 144 | HTTP blocked /api/bootstrap.php | Đạt | HTTP 403 |
| 145 | HTTP blocked /backend/config/config.php | Đạt | HTTP 403 |
| 146 | HTTP blocked /backend/config/test.php | Đạt | HTTP 403 |
| 147 | HTTP blocked /database/migration.sql | Đạt | HTTP 403 |
| 148 | HTTP blocked /uploads/.htaccess | Đạt | HTTP 403 |
| 149 | Unknown API JSON 404 | Đạt | HTTP 404 |
| 150 | PHP execution and source blocked in uploads | Đạt |  |
| 151 | No SQL or secrets in response | Đạt |  |
| 152 | Logout current token | Đạt | HTTP 200 |
| 153 | Revoked token rejected | Đạt | HTTP 401 |
| 154 | Logout repeated rejected | Đạt | HTTP 401 |
| 155 | Logout user b | Đạt | HTTP 200 |
| 156 | Database row counts restored after cleanup | Đạt | {"before":{"users":0,"news":0,"files":0,"access_tokens":0},"after":{"users":0,"news":0,"files":0,"access_tokens":0}} |
