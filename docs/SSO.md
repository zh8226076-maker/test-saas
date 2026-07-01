# SSO (Single Sign-On) 文檔

## 後台 SSO 登入服務

### 登入端點

```
/backend/sso/callback?token={token}&redirect_url={redirect_url}
```

### 參數說明

| 參數名稱 | 類型 | 必填 | 說明 |
|---------|------|------|------|
| `token` | string | 是 | SSO token，由外部系統提供 |
| `redirect_url` | string | 否 | 登入成功後的重新導向 URL |

### redirect_url 使用範例

#### 聊天室 URL

若要導向至聊天室頁面，`redirect_url` 格式如下：

```
/backend/tenancy/chat?channel_id={channel_id}&platform_user_id={platform_user_id}
```

**參數說明：**
- `{userId}`：會員的用戶 ID（member user ID）

**完整範例：**

```bash
# 導向至聊天室（指定特定會員）
/backend/sso/callback?token={token}&redirect_url=/backend/tenancy/chat?channel_id={channel_id}&platform_user_id={platform_user_id}

# 導向至聊天室（不指定會員，顯示聊天列表）
/backend/sso/callback?token={token}&redirect_url=/backend/tenancy/chat

# 導向至預設首頁
/backend/sso/callback?token={token}&redirect_url=
```

**注意事項：**
- `redirect_url` 參數需要進行 URL 編碼（URL encoding）
- 如果 `redirect_url` 未指定，系統會導向至預設頁面
