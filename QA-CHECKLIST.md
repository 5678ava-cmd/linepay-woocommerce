# LINE Pay 外掛上線前 QA 清單

此清單適用於 `linepay-woocommerce` v1.1.0。

## A. 環境與設定

- [ ] WordPress、WooCommerce、PHP 版本符合站台需求，且站台可正常下單。
- [ ] 外掛已安裝並啟用。
- [ ] `WooCommerce > 設定 > 付款 > LINE Pay` 已啟用。
- [ ] 已填入正確 `Channel ID` 與 `Channel Secret`。
- [ ] 測試階段：`Sandbox Mode = ON`。
- [ ] 商用上線：`Sandbox Mode = OFF`（改為正式憑證）。
- [ ] 幣別為支援幣別（預設：`TWD/JPY/THB`）。
- [ ] 首次 UAT 建議 `Debug Log = ON`。

## B. 基本付款流程（Sandbox）

- [ ] 結帳頁可看到 `LINE Pay` 付款方式。
- [ ] 選擇 LINE Pay 後送單，能正確跳轉 LINE Pay 頁面。
- [ ] 完成付款後可正確導回商店 thank you 頁。
- [ ] 訂單狀態變為「處理中」或「已完成」（依商品類型）。
- [ ] 訂單備註有 `LINE Pay confirmed` 與 `Transaction ID`。
- [ ] 後台訂單可看到 LINE Pay Meta（Environment / Order ID / Transaction ID / Last Result）。

## C. 取消與失敗流程

- [ ] 在 LINE Pay 端取消付款，訂單會轉為 `已取消`。
- [ ] callback 缺少必要資訊時，不會誤判為成功。
- [ ] 付款失敗時，訂單會轉為 `失敗`，並保留錯誤訊息。

## D. 重複回呼與冪等性

- [ ] 同一筆訂單付款成功後再次打 callback，不會重複入帳。
- [ ] 重複 callback 會留下「Duplicate LINE Pay callback ignored」備註。
- [ ] 已付款訂單再次回呼，會被安全忽略。

## E. 退款流程

- [ ] 可從 WooCommerce 訂單頁執行全額退款。
- [ ] 可執行部分退款（partial refund）。
- [ ] 退款成功會寫入訂單備註（含 Transaction ID 與金額）。
- [ ] 無 transaction id 的訂單，退款應回傳合理錯誤，不可誤退款。

## F. 記錄與監控

- [ ] `WooCommerce > 狀態 > 紀錄` 可看到 `wc-linepay` 日誌。
- [ ] 成功/失敗 API 請求均可在 log 查到（測試期）。
- [ ] 上線後可視需求關閉 Debug Log，避免過量紀錄。

## G. 安全與上線切換

- [ ] `order_key` 驗證正常（錯誤 key 不可完成付款）。
- [ ] 正式環境憑證與 Sandbox 憑證已分離保存。
- [ ] 上線前已關閉測試金流與測試訂單入口（若有）。
- [ ] 排程備份與事故回復流程已就緒（DB + wp-content）。

## H. 上線簽核（建議）

- [ ] 技術驗收完成
- [ ] 客服流程驗收完成（查單、退款、錯誤處理）
- [ ] 財務對帳驗收完成
- [ ] 業主簽核上線
