# Vue AppCalendar Component

## Import and use AppCalendar

### Reference in your component templates (組件模板中的引用)

```vue
<template>
  <AppCalendar ref="refCalendar"/>
</template>

<script setup>
import { ref } from 'vue'
import AppCalendar from '@/components/app-calendar/AppCalendar.vue'

const refCalendar = ref(null)
</script>
```

## Available props

The component accepts these props:

| Attribute | Type  | Default | Description |
| :-------- | :---: | :-----: | :---------- |
