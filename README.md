<div align="center">

# 🚀 PLS Site Move

### Di chuyển website WordPress hiện đại — Export · Import · Migrate

**Sao lưu, chuyển nhà và nhân bản website WordPress trong vài cú nhấp, với tiến trình thời gian thực và phân tích thông minh trước khi xuất.**

[![Version](https://img.shields.io/badge/version-1.0.4-ed2130.svg)](https://github.com/letruongpha/pls-site-move/releases)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759b.svg)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net)
[![License](https://img.shields.io/badge/license-GPLv3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0)
[![Made by Pha Le Solution](https://img.shields.io/badge/made%20by-Pha%20Le%20Solution-ed2130.svg)](https://phalesolution.com)

</div>

---

## ✨ Giới thiệu

**PLS Site Move** là công cụ di chuyển website WordPress thế hệ mới, được xây dựng theo kiến trúc **pipeline** sạch và giao diện **Vue 3** mượt mà. Dù bạn cần sao lưu định kỳ, chuyển website sang hosting mới, hay nhân bản một site mẫu — PLS Site Move xử lý toàn bộ **database, file, theme, plugin và media** một cách an toàn, với tiến trình hiển thị **realtime** qua Server-Sent Events.

> 💡 Thiết kế cho cả site nhỏ lẫn site lớn: xuất database theo **seek pagination**, nén archive theo **batch** tránh tràn bộ nhớ, và tự động **sao lưu trước khi import** để bạn luôn có điểm khôi phục.

---

## 🎯 Tính năng nổi bật

### 📦 Export — Xuất website
- **Phân tích trước khi xuất** — quét dung lượng database, media, theme, plugin và cảnh báo bảng/file lớn trước khi bắt đầu.
- **Xuất chọn lọc** — chọn xuất database, media, plugin, theme, mu-plugins riêng lẻ; loại trừ revisions/spam để gọn nhẹ.
- **Định dạng `.plsres`** — archive nén kèm `manifest.json` (checksum CRC từng file) và `meta.json` (phiên bản WP/PHP/MySQL, prefix bảng).
- **Profile xuất** — lưu cấu hình xuất để tái sử dụng.
- **Tối ưu cho site lớn** — dump database bằng **seek pagination theo khóa chính** (không dùng OFFSET chậm), nén ZIP **flush theo batch** tránh tràn RAM, ảnh chụp database **nhất quán** (consistent snapshot).

### 📥 Import — Nhập website
- **Kéo–thả file**, tải lên **theo chunk** (2 MB/phần) cho file lớn.
- **🛡️ Tự động sao lưu trước khi nhập** — tạo điểm khôi phục đầy đủ trước khi ghi đè, an tâm tuyệt đối.
- **Tự động đổi tiền tố bảng** (table prefix) khi site nguồn và đích khác nhau.
- **Thay thế URL an toàn** — xử lý đúng cả **dữ liệu serialized lồng nhau** (Elementor, page builder...) mà không làm hỏng cấu trúc.

### 🔄 Realtime & Trải nghiệm
- **Tiến trình thời gian thực** qua Server-Sent Events (có **polling dự phòng** khi SSE bị chặn).
- **Nhật ký chi tiết** từng bước, tải log để chẩn đoán.
- **Giao diện Vue 3** hiện đại, đa ngôn ngữ (sẵn tiếng Việt 🇻🇳).

### 💾 Quản lý
- **Lịch sử** mọi lần export/import với trạng thái và thời lượng.
- **Quản lý bản sao lưu** — xem, tải, xóa; **tự động dọn** bản cũ theo giới hạn cấu hình.
- **Dọn dẹp tự động** thư mục tạm mồ côi qua WP-Cron.

---

## 🔐 Bảo mật

PLS Site Move được thiết kế với bảo mật là ưu tiên hàng đầu:

| Lớp bảo vệ | Chi tiết |
|---|---|
| **Phân quyền** | Mọi REST endpoint kiểm tra capability (`manage_options` / quyền export-import riêng). |
| **Chống Zip-Slip & Zip-Bomb** | Duyệt & kiểm tra từng entry khi giải nén, chặn path traversal/symlink, giới hạn dung lượng & số file. |
| **Ký archive (HMAC-SHA256)** | Manifest được ký bằng khóa bí mật của site; archive lạ được nhập ở chế độ cảnh báo và chặn file thực thi trong thư mục uploads. |
| **Token có thời hạn** | Token tiến trình tự hết hạn và tự xóa sau khi hoàn tất. |
| **Bảo vệ thư mục lưu trữ** | Sinh `.htaccess` (Apache 2.4) **và** `web.config` (IIS); tải xuống chỉ qua PHP có kiểm tra quyền. |
| **Chống timing attack** | So sánh token bằng `hash_equals`. |

---

## 📋 Yêu cầu hệ thống

- **WordPress** 6.0 trở lên
- **PHP** 7.4 trở lên (khuyến nghị 8.0+)
- Hàm `ZipArchive` của PHP được bật
- Quyền ghi vào `wp-content/`

---

## 🛠️ Cài đặt

1. Tải file plugin (hoặc clone repository này) vào `wp-content/plugins/pls-site-move/`.
   ```bash
   cd wp-content/plugins
   git clone https://github.com/letruongpha/pls-site-move.git
   ```
2. Vào **WordPress Admin → Plugins**, kích hoạt **PLS Site Move**.
3. Mở menu **PLS Site Move** trong thanh quản trị.

---

## 🚀 Hướng dẫn nhanh

### Xuất một website
1. Vào **PLS Site Move → Export**.
2. Xem **phân tích dung lượng**, chọn thành phần muốn xuất.
3. Nhấn **Export** — theo dõi tiến trình realtime.
4. **Tải về** file `.plsres` khi hoàn tất.

### Nhập vào website khác
1. Vào **PLS Site Move → Import** trên site đích.
2. **Kéo–thả** file `.plsres` (plugin tự sao lưu site đích trước khi nhập).
3. Nhấn **Import** — URL và prefix được xử lý tự động.
4. Hoàn tất — đăng nhập lại và kiểm tra.

> ⚠️ **Lưu ý hosting:** Một số host chặn HTTP method `DELETE`. PLS Site Move tự động dùng `POST` kèm header override để thao tác xóa luôn hoạt động.

---

## 🏗️ Kiến trúc

```
pls-site-move/
├── pls-site-move.php       # Điểm vào, đăng ký plugin
├── constants.php           # Hằng số toàn cục
├── functions.php           # Helper dùng chung
├── loader.php              # Nạp class & đăng ký pipeline
├── assets/                 # Giao diện Vue 3 (đã build) + CSS
├── languages/              # Bản dịch (vi)
└── lib/
    ├── Controller/         # REST API, SSE, Export, Import, Backups, History, Settings
    ├── Model/
    │   ├── Export/         # Pipeline xuất (Init→Config→DB→Content→Media→Archive→CRC→Clean)
    │   └── Import/         # Pipeline nhập (Upload→Validate→Backup→DB→Content→Options→URLs→Clean)
    └── View/               # Khung giao diện admin
```

Cả hai pipeline xuất/nhập đều dùng **filter chain** của WordPress — mỗi giai đoạn là một stage độc lập, dễ mở rộng và bảo trì.

---

## 🌐 Đa ngôn ngữ

Plugin hỗ trợ đầy đủ i18n với text domain `pls-site-move`. Đã có sẵn bản dịch **Tiếng Việt**. Đóng góp bản dịch khác luôn được hoan nghênh.

---

## 📜 Giấy phép

Phát hành theo giấy phép [GPLv3](https://www.gnu.org/licenses/gpl-3.0). Bạn được tự do sử dụng, chỉnh sửa và phân phối lại.

---

<div align="center">

### 🏢 Tác giả

**Pha Le Solution**
🌐 [phalesolution.com](https://phalesolution.com)

*Giải pháp WordPress & tối ưu hiệu năng website chuyên nghiệp*

---

⭐ Nếu plugin hữu ích, hãy tặng một ngôi sao trên GitHub!

</div>
