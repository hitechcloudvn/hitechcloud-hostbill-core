<p align="center"><img src="images/banner-vi.png" alt="HiTechCloud Reseller Core cho HostBill"></p>

# Showcase: HiTechCloud Reseller Core cho HostBill

[English](SHOWCASE.md) · **Tiếng Việt** · [Về README](../../README.vi.md)

Plugin HostBill đứng sau mọi module đại lý HiTechCloud.

Tải về: [PowerPoint](hitechcloud-hostbill-core-vi.pptx) · [PDF](hitechcloud-hostbill-core-vi.pdf)

## Việc dùng chung chỉ làm một lần

| Trước đây | Với dự án này |
| --- | --- |
| Module Hosting nào cũng phải tự viết phần gọi API | Một HTTP client và một token dùng chung cho tất cả |
| Giá sản phẩm phải tính lại bằng bảng tính | Import tính sẵn tỷ giá, markup phần trăm và cố định |
| Không ai biết lời gọi API nào bị lỗi | Tab Log giữ 5000 lời gọi gần nhất, đã che bí mật |

## Plugin lõi cung cấp những gì

<img src="images/features-vi.png" alt="Đăng nhập được mã hoá; Nhập sản phẩm; Đồng bộ cron; Nhật ký API; Production hoặc OTE; Ánh xạ trạng thái">

## Từ plugin đến sản phẩm mở bán

<img src="images/flow-vi.png" alt="Kích hoạt → Kết nối → Nhập sản phẩm → Cron">

## Mỗi phần nằm ở đâu

| Thành phần | Nhiệm vụ |
| --- | --- |
| class.hitechcloud_reseller.php | Lớp plugin trong includes/modules/Other/hitechcloud_reseller |
| admin/ + templates/admin/ | Các trang Settings, Login, Import và Log |
| cron/ | Controller do cron HostBill chạy |
| lib/Common/ | API client, đặt đơn, tính giá, xử lý tên miền dùng chung với WHMCS |
| lib/HostBill/ | Nhập sản phẩm, đồng bộ, nhật ký, lớp gốc cho module Hosting và Domain |

## Cài plugin lõi

1. Giải nén bản phát hành vào thư mục gốc HostBill
2. Kích hoạt HiTechCloud Reseller ở mục Plugins
3. Đặt môi trường ote, token, markup và tỷ giá
4. Cài các module Hosting rồi dùng tab Import

```bash
unzip hitechcloud-hostbill-core-<version>.zip \
  -d /path/to/hostbill

# Settings > Modules > Plugins
#   activate HiTechCloud Reseller
# Extras > HiTechCloud Reseller > Settings
#   environment: ote, token: hbuat_...
```

## Giới hạn đã biết của v0.1

- **Import ghi thẳng vào bảng HostBill.** Ghi trực tiếp vào hb_products, hb_common và hb_products_modules
- **Chỉ tiền tệ chính.** Giá nhập chỉ ghi ở tiền tệ chính của HostBill
- **Chưa có nút phía quản trị.** Thao tác nằm ở widget trang khách; trang quản trị mới chỉ hiện liên kết dịch vụ
- **Yêu cầu.** HostBill chạy PHP 8.1 đến 8.4 có curl, json, mbstring, pdo_mysql

## Xem trước bài giới thiệu

[<img src="images/deck-vi.png" alt="Xem trước bài giới thiệu">](hitechcloud-hostbill-core-vi.pdf)
