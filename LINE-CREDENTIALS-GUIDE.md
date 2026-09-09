# LINE Business ID / LINE Developers 憑證申請教學

適用對象：商家、網站管理員、客服協助人員  
目標：取得可填入 WooCommerce 的 `Channel ID` 與 `Channel Secret`

> 注意：LINE 後台介面名稱可能會隨時間調整，但流程邏輯相同。

---

## 一、先準備好這些資料

申請前請先準備：

- 商家公司資料（公司名、統編、聯絡資訊）
- 商店網站網址（正式網域）
- 商店客服信箱與電話
- 測試與正式環境的管理人員帳號

---

## 二、建立 LINE Business ID

1. 前往 LINE Business 相關入口並註冊/登入 LINE Business ID。
2. 完成信箱驗證與基本帳號設定。
3. 建議至少設定兩位管理者（避免單一帳號風險）。

完成後，你會有可管理 LINE 商務服務的主帳號。

---

## 三、開通 LINE Pay 商店（Merchant）

1. 使用 LINE Business ID 登入 LINE Pay Merchant Center。
2. 依流程提交商家審核資料。
3. 等待審核完成，確認商店狀態可用。

> 若商店未啟用，API 常見回應為 `1104 Merchant not found`。

---

## 四、在 LINE Developers 建立/確認 Channel

1. 登入 LINE Developers Console。
2. 建立 Provider（若尚未建立）。
3. 在 Provider 下建立對應 Channel（依 LINE Pay 文件要求）。
4. 進入 Channel 設定頁，記錄：
   - `Channel ID`
   - `Channel Secret`

> 請確認這組 Channel 與你在 LINE Pay Merchant Center 的商店是同一組環境。

---

## 五、分清楚 Sandbox 與 Production（最重要）

你會有兩套環境資料（通常至少測試/正式）：

- Sandbox（測試）
- Production（正式）

在 WooCommerce 外掛設定時，必須對應：

- `Sandbox Mode = ON` → 使用 Sandbox 憑證
- `Sandbox Mode = OFF` → 使用 Production 憑證

只要混用就會很容易出現 `1104`。

---

## 六、填入 WooCommerce 設定

1. WordPress 後台 → `WooCommerce > 設定 > 付款 > LINE Pay`
2. 填入：
   - LINE Pay Channel ID
   - LINE Pay Channel Secret
3. 勾選/取消 Sandbox Mode（依當前環境）
4. 儲存設定
5. 先做一筆測試訂單確認能導轉與完成付款

---

## 七、常見錯誤與排除

## 錯誤：`1104 Merchant not found`

優先檢查：

1. 憑證是否貼錯（含前後空白）
2. Sandbox 開關是否與憑證環境一致
3. 商店是否已在 Merchant Center 完成啟用
4. 是否誤用其他商店的 Channel

## 錯誤：`1178 Unsupported currency`

- 商店幣別不在可用幣別（預設支援：`TWD/JPY/THB`）

---

## 八、上線前建議

- 測試期間先開 `Debug Log`
- 跑完整 UAT（成功、取消、失敗、退款）
- 確認客服與財務都會查單與退款
- 正式上線前再切 Production 憑證

---

## 九、建議內部憑證管理方式

- 不要把 Channel Secret 貼在群組聊天
- 由固定管理員保存於密碼管理工具
- 人員異動時即時更換/回收權限
- 至少每季做一次權限盤點
