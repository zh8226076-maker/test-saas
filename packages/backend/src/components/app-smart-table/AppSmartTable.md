# Vue AppSmartTable Component

## Available props

The component accepts these props:

| Attribute                |      Type       |       Default       | Description                                   |
| :----------------------- | :-------------: | :-----------------: | :-------------------------------------------- |
| shouldLoadData           |     Boolean     |       `false`       | -                                             |
| customSearch             |     Boolean     |       `false`       | - 預設方法走 laravel `l5-repository` 套件邏輯 |
| perPageDropdown          |      Array      | `[15, 25, 50, 100]` | -                                             |
| tableColumns             |      Array      |        `[]`         | -                                             |
| fetchAll                 | Function / null |       `null`        | -                                             |
| selectOnCheckboxOnly     |     Boolean     |       `false`       | - 只允許點選 Checkbox 方塊才會選取            |
| no-header-bulk-action    |     Boolean     |       `false`       | - 禁用批量操作按鈕                            |
| no-header-add-action     |     Boolean     |       `false`       | - 禁用新增操作按鈕                            |
| no-header-refresh-action |     Boolean     |       `false`       | - 禁用刷新操作按鈕                            |
| no-header-search         |     Boolean     |       `false`       | - 禁用模糊搜尋操作                            |

## Available slots

The component accepts these slots:

* `header` - slots
* `header-bulk-dropdown-item` - slots `{ rows }`
* `header-action` - slots 
* `header-export-action` - slots 
* `cell({key})` - slots `{ row, value }`

## Available events

| Event          | Payload | Details |
| -------------- | ------- | ------- |
| add-handler    | -       | -       |
| export-handler | -       | -       |


## Available Methods
| Method                 | Details |
| ---------------------- | ------- |
| refetchData(params)    | -       |
| removeClosure(closure) | -       |
