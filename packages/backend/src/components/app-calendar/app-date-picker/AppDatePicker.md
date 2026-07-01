# Vue AppDatePicker Component

## Import and use AppDatePicker

### Reference in your component templates (組件模板中的引用)

```vue
<template>
  <AppDatePicker v-model="value" />
</template>

<script setup>
import { ref } from 'vue'
import AppDatePicker from '@/components/app-calendar/app-date-picker/AppDatePicker.vue'

const value = ref(new Date())
</script>
```

## Date Picker 使用

### Single Dates

```vue
<template>
  <AppDatePicker v-model="value" />
</template>

<script setup>
import { ref } from 'vue'
import AppDatePicker from '@/components/app-calendar/app-date-picker/AppDatePicker.vue'

const value = ref(new Date())
</script>
```

### Date Ranges

```vue
<template>
  <AppDatePicker
    v-model="range"
    is-range
  />
</template>

<script setup>
import { ref } from 'vue'
import AppDatePicker from '@/components/app-calendar/app-date-picker/AppDatePicker.vue'

const range = ref(new Date())
</script>
```

### Timezones + Single Dates

```vue
<template>
  <AppDatePicker
    v-model="value"
    timezone="Asia/Taipei"
    :model-config="{ timeAdjust: '00:00:00' }"
  />
</template>

<script setup>
import { ref } from 'vue'
import AppDatePicker from '@/components/app-calendar/app-date-picker/AppDatePicker.vue'

const value = ref(new Date())
</script>
```

### Timezones + Date Ranges

```vue
<template>
  <AppDatePicker
    v-model="value"
    is-range
    timezone="Asia/Taipei"
    :model-config="{ timeAdjust: '00:00:00' }"
  />
</template>

<script setup>
import { ref } from 'vue'
import AppDatePicker from '@/components/app-calendar/app-date-picker/AppDatePicker.vue'

const value = ref(new Date())
</script>
```

## Available props

The component accepts these props:

| Attribute   |     Type      | Default | Description                    |
| :---------- | :-----------: | :-----: | :----------------------------- |
| v-model     | String / null | `null`  | -                              |
| mode        | String / null | `date`  | `datetime` or `date` or `time` |
| disabled    |    Boolean    | `false` | -                              |
| size        |    String     |  `md`   | -                              |
| placeholder |    String     | `null`  | -                              |
| timezone    |    String     | `null`  | -                              |
| locale      |    String     | `null`  | -                              |
