#!/bin/sh
set -e

export SERVER_NAME=":${PORT:-8080}"

# shortcut: không có APP_KEY thì sinh khóa tạm, khởi động lại sẽ mất phiên đăng nhập; đặt APP_KEY trong .env để giữ phiên.
if [ -z "$APP_KEY" ]; then
    APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
    export APP_KEY
fi

if [ "$AUTO_MIGRATE" = "true" ]; then
    # Chưa có bảng migrations nghĩa là database mới: nạp luôn dữ liệu mẫu.
    if php artisan migrate:status >/dev/null 2>&1; then
        php artisan migrate --force
    else
        php artisan migrate --seed --force || {
            echo "Nạp dữ liệu mẫu thất bại. Chạy 'docker compose down -v' rồi khởi động lại." >&2
            exit 1
        }
    fi
fi

exec "$@"
