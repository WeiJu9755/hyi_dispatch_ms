# 施工日誌與監造報表相容性

參考來源：根目錄 `115煤灰日誌.xlsx` 的「監造報表」及 `施工日誌20260924.xlsx`。

兩者均為每日工作報表，每頁可列七筆施工項目。匯出保留施工日誌在前，再依相同明細順序加入監造報表；沒有明細時兩種報表各產生一頁。下載格式仍為 `.xls`，首頁仍為施工日誌。

| 內容 | 施工日誌 | 監造報表 | 資料來源／處理 |
| --- | --- | --- | --- |
| 工作案號 | B1 | C1 | contract_id，文字型態，保留前導零 |
| 工作編號 | B2 | C2 | 固定留白，不填入 dispatch_id；清除範本既有值 |
| 填報日期 | H2 | H2 | dispatch_date；兩表均使用 Excel 日期值，格式 yyyy/mm/dd |
| 工作名稱 | B4 | C4 | contract_caption |
| 契約工期 | B5 | C5 | work_days；監造表以數值與「天」格式顯示 |
| 開工日期 | J5 | E5 | start_date；格式 yyyy/mm/dd |
| 預定完工日期 | J6 | G5 | end_date；格式 yyyy/mm/dd，不作為實際完工日期 |
| 原契約金額 | I7 | J6 | total_contract_amount |
| 七列施工項目 | A11:C17 | A9:F15 | seq + work_project |
| 本日完成數量 | F11:F17 | G9:G15 | actual_qty；零顯示「施工中」，null 留白 |
| 施工項目單位 | D11:D17 | H9:J15 | unit |
| 契約數量 | E11:E17 | 無獨立欄位 | 只填施工日誌 |
| 累計數量、備註 | G11:H17、I11:J17 | 無獨立欄位 | 維持施工日誌既有留白行為 |
| 出工及工安人數 | C26、C27 | 無獨立欄位 | 只填施工日誌 |

監造表原本第一列的數量／單位公式位置與後續列不同，且明細依賴原活頁簿的月份頁。匯出統一七列為「項目、數量、單位」，直接填入同一工單資料，不帶月份查詢、輔助欄或外部公式。

工作地點、天氣、表報編號、實際完工日期、變更次數、展延天數、預定／實際進度與變更後契約金額沒有現有匯出資料來源，保留欄位供人工填寫。監造表第二至第四區塊亦保留空白供填報，不能將施工明細備註直接視為監造查驗結果。

`dispatch_ms/監造報表範本.xlsx` 只含所需監造分頁與 A1:J34 版型，保留四個區塊、簽章提示與完整六點註文，移除原工程資料、月份公式、示例判定與「授權」圖形。原始參考檔未修改。匯出設定為 A4 直式，每張工作表一頁，長項目與註文增加列高。

## 驗證

欄位與分頁測試：

```powershell
php -d zend.assertions=1 -d assert.exception=1 tests/dispatch_excel_writer_test.php
```

實際 PHPExcel 匯出及 Excel5 讀回測試：

```powershell
php -d zend.assertions=1 -d assert.exception=1 tests/dispatch_excel_writer_integration_test.php /path/to/PHPExcel.php
```

測試涵蓋空明細、七筆邊界與多頁、前導零案號、零／null 數量、日期及工期格式、範本公式清除、完整註文與簽章區保留。
