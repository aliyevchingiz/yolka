#!/bin/bash
# Запуск «Ёлки в лицах» одной командой: сервер + публичная HTTPS-ссылка.
# Остановка: Ctrl+C в этом окне.
cd "$(dirname "$0")" || exit 1
PORT="${PORT:-8000}"

if ! command -v cloudflared >/dev/null 2>&1; then
    echo "Не найден cloudflared. Установите: brew install cloudflared"
    exit 1
fi
if lsof -nP -iTCP:"$PORT" -sTCP:LISTEN >/dev/null 2>&1; then
    echo "Порт $PORT уже занят. Закройте предыдущий запуск или задайте другой: PORT=8001 ./start.sh"
    exit 1
fi

php artisan config:clear >/dev/null 2>&1
mkdir -p storage/logs

PHP_CLI_SERVER_WORKERS=6 php artisan serve --host=0.0.0.0 --port="$PORT" > storage/logs/serve.log 2>&1 &
SERVER_PID=$!
cloudflared tunnel --no-autoupdate --url "http://localhost:$PORT" > storage/logs/tunnel.log 2>&1 &
TUNNEL_PID=$!

cleanup() {
    trap - EXIT INT TERM
    pkill -P "$SERVER_PID" 2>/dev/null
    pkill -f "php -S 0.0.0.0:$PORT" 2>/dev/null
    kill "$SERVER_PID" "$TUNNEL_PID" 2>/dev/null
    echo
    echo "Остановлено."
}
trap cleanup EXIT INT TERM

echo "Запускаю, подождите несколько секунд…"
URL=""
for _ in $(seq 1 45); do
    URL=$(grep -oE 'https://[a-z0-9-]+\.trycloudflare\.com' storage/logs/tunnel.log | head -1)
    [ -n "$URL" ] && break
    sleep 1
done
if [ -z "$URL" ]; then
    echo "Не удалось получить публичную ссылку. Подробности: storage/logs/tunnel.log"
    exit 1
fi

# Новая ссылка попадает в QR-код
if grep -q '^YOLKA_PUBLIC_URL=' .env; then
    sed -i '' "s|^YOLKA_PUBLIC_URL=.*|YOLKA_PUBLIC_URL=$URL|" .env
else
    echo "YOLKA_PUBLIC_URL=$URL" >> .env
fi
php artisan config:clear >/dev/null 2>&1

for _ in $(seq 1 20); do
    curl -s -m 3 -o /dev/null "http://127.0.0.1:$PORT/tree" && break
    sleep 1
done

echo
echo "Готово."
echo "  Экран ёлки (на ТВ):  $URL/tree"
echo "  Страница гостя (QR): $URL/join"
echo "  Панель оператора:    $URL/admin   (пароль в файле .env: YOLKA_ADMIN_PASSWORD)"
echo
echo "Остановить: Ctrl+C. Ссылка действует, пока этот запуск работает."
wait
