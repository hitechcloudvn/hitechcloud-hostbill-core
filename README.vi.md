# HiTechCloud Reseller core cho HostBill

[English](README.md)

Plugin HostBill `hitechcloud_reseller` (Other module), nền chung của mọi module đại lý HiTechCloud
cho HostBill: giữ thông tin đăng nhập HiTechCloud, gọi **User API** công khai của
my.hitechcloud.vn qua SDK PHP chính thức
([hitechcloud-sdk](https://github.com/hitechcloudvn/hitechcloud-sdk)), nhập sản phẩm theo markup và
đồng bộ HostBill với dịch vụ upstream qua cron của HostBill.

## Chức năng

| Phần | Nội dung |
|---|---|
| Môi trường | Production `https://api.hitechcloud.vn/api` hoặc sandbox OTE `https://ote.hitechcloud.vn/api` (ghi được mô phỏng, không tính tiền) |
| Thông tin đăng nhập | Personal access token, hoặc email + mật khẩu kèm 2FA, plugin đổi lấy token. Lưu mã hoá bằng `Utilities::encrypt()` của HostBill trong `hb_hitechcloud_reseller_settings` |
| Nhập sản phẩm | Đọc danh mục upstream, tạo sản phẩm HostBill **ẩn** trong danh mục bạn chọn, gắn module Hosting HiTechCloud, giá định kỳ = giá vốn × tỷ giá × (1 + markup %) + markup cố định, làm tròn |
| Đồng bộ cron | Mỗi lần cron HostBill chạy, giới hạn theo "sync every N minutes": trạng thái upstream (mặc định chỉ báo cáo), ngày hết hạn (tuỳ chọn), phản chiếu huỷ upstream (tuỳ chọn), cập nhật giá (tuỳ chọn) |
| Nhật ký | Nhật ký API riêng (Extras → HiTechCloud Reseller → Log), che token và mật khẩu, giữ 5000 lời gọi gần nhất |
| Ánh xạ trạng thái | `Active / Pending / Suspended / Terminated / Cancelled / Fraud` upstream → trạng thái tài khoản HostBill |

## Yêu cầu

1. HostBill trên PHP 8.1 đến 8.4, có `curl`, `json`, `mbstring`, `pdo_mysql`.
2. Tài khoản khách hàng HiTechCloud có số dư và personal access token (my.hitechcloud.vn →
   **API & MCP**). Khi thử dùng sandbox OTE.

## Cài đặt

1. Tải `hitechcloud-hostbill-core-<version>.zip` ở
   [releases](https://github.com/hitechcloudvn/hitechcloud-hostbill-core/releases), giải nén vào thư
   mục gốc HostBill (`includes/modules/Other/hitechcloud_reseller`, SDK trong `vendor/`).
2. Settings → Modules → Plugins → kích hoạt **HiTechCloud Reseller** (tạo ba bảng riêng).
3. Extras → HiTechCloud Reseller → **Settings**: môi trường (nên bắt đầu với `ote`), token hoặc tab
   **Login**, markup, tỷ giá.
4. Cài các module nhóm dịch vụ, kích hoạt ở Settings → Modules → Hosting Modules; thêm App
   connection cho từng module với hostname `api.hitechcloud.vn` / `ote.hitechcloud.vn`, mật khẩu là
   token (để trống = dùng token lưu trong plugin này).
5. Tab **Import**: chọn sản phẩm upstream, danh mục và module.

## Giới hạn của v0.1.0

1. Nhập sản phẩm ghi thẳng vào ba bảng sản phẩm của HostBill (`hb_products`, `hb_common`,
   `hb_products_modules`); giá chỉ ở tiền tệ chính.
2. Thao tác dịch vụ có ở widget trang khách của từng module; trang tài khoản phía quản trị hiển thị
   liên kết upstream nhưng chưa có nút cho từng thao tác.
3. Đồng bộ cron dùng token lưu trong plugin này.

## Phát triển

```
composer install
includes/modules/Other/hitechcloud_reseller/vendor/bin/phpunit
includes/modules/Other/hitechcloud_reseller/vendor/bin/phpstan analyse
```

Test dùng lớp thay thế HostBill (`stubs/hostbill.php`), SQLite và HTTP handler giả lập.

## Giấy phép

MIT, xem [LICENSE](LICENSE).
