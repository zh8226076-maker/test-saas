# 登入說明文件

本系統透過 **Channel Auth** 進行使用者登入，並取得 LINE 用戶資料。

---

## 流程概述

1. 前端導向授權頁面 → 使用者同意授權
2. LINE 回傳 `code` 至 Callback
3. 前端使用 `code` 向後端獲取用戶資料

---

## API 端點

### 1. 前往授權頁面

**端點：** `GET {baseUrl}/oauth2/redirect`

**參數：**
- `channel` (選填): Channel ID
- `redirect_uri` (必填): 授權完成後的重新導向 URL

**範例：**
```bash
GET {baseUrl}/oauth2/redirect?channel=your-channel-id&redirect_uri=https://your-app.com/callback
```

---

### 2. Callback 處理

**端點：** `GET {baseUrl}/oauth2/callback`

**參數（由 LINE 自動帶入）：**
- `code`: LINE 授權碼
- `state`: 原始 `redirect_uri` 值
- `error`: 錯誤代碼（失敗時）
- `error_description`: 錯誤描述（失敗時）

**處理：** 將 `code` 附加到 `redirect_uri` 並重新導向

---

### 3. 獲取用戶資料

**端點：** `POST {baseUrl}/oauth2/token`

**參數：**
- `code` (必填): LINE 授權碼
- `channel` (選填): Channel ID

**請求範例：**
```bash
POST {baseUrl}/oauth2/token
Content-Type: application/json

{
  "code": "authorization_code_from_line",
  "channel": "your-channel-id"
}
```

**回應：**
```json
{
  "message": "success",
  "data": {
    "sub": "U1234567890abcdef1234567890abcdef",
    "name": "使用者名稱",
    "picture": "https://profile.line-scdn.net/...",
    "email": "user@example.com"
  },
  "client_back_url": "https://line.me/R/ti/p/your-basic-id"
}
```

**重要欄位：**
- `data.sub`: LINE User ID（唯一識別碼）

---

## 使用範例

```javascript
// 1. 前往授權頁面
const baseUrl = 'https://your-domain.com';
const redirectUri = encodeURIComponent('https://your-app.com/callback');
window.location.href = `${baseUrl}/oauth2/redirect?channel=${channelId}&redirect_uri=${redirectUri}`;

// 2. 在 callback 頁面接收 code
const urlParams = new URLSearchParams(window.location.search);
const code = urlParams.get('code');

if (code) {
  // 3. 獲取用戶資料（必須使用完整的 baseUrl）
  const response = await fetch(`${baseUrl}/oauth2/token`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ code, channel: 'your-channel-id' })
  });
  
  const result = await response.json();
  const lineUserId = result.data.sub; // LINE User ID
}
```

---

## 注意事項

- `oauth2/token` 端點必須使用完整的 `baseUrl`，不可使用相對路徑
- `code` 只能使用一次，有效期限約 10 分鐘
- `client_secret` 不可暴露在前端程式碼中
- 此端點為暫時性實作，實際應由 SSO 服務處理

---
