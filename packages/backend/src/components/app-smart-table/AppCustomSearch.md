# Vue AppCustomSearch Component

## Available props

The component accepts these props:

| Attribute           |   Type   |    Default     | Description        |
| :------------------ | :------: | :------------: | :----------------- |
| shouldLoadData      | Boolean  |    `false`     | 資料預載入開關     |
| columns             |  Array   |      `[]`      | -                  |
| customSearchKeyName |  String  |      `''`      | -                  |
| filters             |  Object  |      `{}`      | -                  |
| customFilters       |  Object  |      `{}`      | -                  |
| filtersTransform    | Function | `data => data` | 變更送出篩選的參數 |

## Available slots

The component accepts these slots:

* `default` - slots

## Available events

| Event  | Payload | Details |
| ------ | ------- | ------- |
| search | Object  | -       |
