# Ticket App: demo đặt vé máy bay bằng Symfony 8.1

Demo cho bài thuyết trình "Tìm hiểu Symfony Framework", môn Phát triển Web sd Framework, Đại học Hoa Sen.
Nhóm: Nguyễn Thành Liêm, Nguyễn Hùng Trung, Đỗ Nguyễn Tuấn Kiệt.

## Demo có gì

| Phần | File chính |
|---|---|
| Route + Form + kiểm tra dữ liệu `#[Assert]` | `src/Controller/TicketController.php`, `src/Form/TicketType.php`, `src/Entity/Ticket.php` |
| Doctrine lưu vé, không trùng ghế | `src/Entity/Ticket.php`, `src/Repository/` |
| Security + Voter (ai được sửa vé nào) | `config/packages/security.yaml`, `src/Security/Voter/TicketVoter.php` |
| Autowiring service tính giá | `src/Service/FareCalculator.php` |
| Đổi Việt, Anh | `translations/`, `src/EventListener/LocaleListener.php` |
| Hai CSDL, code giữ nguyên | biến `DATABASE_URL` (MariaDB hoặc SQLite) |

## Chạy thử

Cần PHP 8.4+ và Composer.

```bash
composer install
# đặt DATABASE_URL trong .env.local, ví dụ MariaDB:
# DATABASE_URL="mysql://user:pass@127.0.0.1:3306/ticket_app?serverVersion=10.11.2-MariaDB"
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
# dùng SQLite thì thay migrate bằng: php bin/console doctrine:schema:create
php -S 127.0.0.1:8001 -t public
```

Tài khoản mẫu nằm trong `src/DataFixtures/AppFixtures.php`.

Symfony là nhãn hiệu của Symfony SAS. Demo chỉ dùng cho học tập.
