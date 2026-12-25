#!/bin/sh
set -e

export SERVER_NAME=":${PORT:-8080}"

# shortcut: không có APP_KEY thì sinh khóa tạm, khởi động lại sẽ mất phiên đăng nhập; đặt APP_KEY trong .env để giữ phiên.
if [ -z "$APP_KEY" ]; then
    APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
    export APP_KEY
fi

if [ "$APP_ENV" = "production" ] && [ "$AI_INTERNAL_SECRET" = "fashionstore_local" ]; then
    echo "AI_INTERNAL_SECRET đang là giá trị công khai trong repo. Đặt secret riêng trước khi chạy production." >&2
    exit 1
fi

if [ "$AUTO_MIGRATE" = "true" ]; then
    # Seeder tự bỏ qua khi database đã có dữ liệu.
    php artisan migrate --seed --force
fi

exec "$@"
