# 本地電腦開發教學 `(務必閱讀)`

```
1. 安裝
composer install

2. 設定 .env
cp .env.example .env

3. 產生網站密鑰
php artisan key:generate

4. 設定 .env 資料庫連線
DB_DATABASE=full-platform
DB_USERNAME=root
DB_PASSWORD=

5. 設定 .env 網址網域
APP_URL=http://localhost
...
APP_DOMAIN=localhost

6. 執行一鍵安裝
php artisan install

7. 創建管理員帳號
php artisan make:user

8. 啟動內建伺服器
php artisan serve

9. 安裝前端套件
npm install

10. 編譯前端靜態檔
npm run build.backend
npm run build:common

11. 啟動前端開發伺服器
npm run dev.backend
npm run dev:common
```

# 使用 ngrok 可綁定網址導向 `(開發用)`
ngrok http 80 --host-header=kamila-linebot-core.test --url=bat-arriving-fawn.ngrok-free.app
