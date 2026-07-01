<template>
  <b-nav-item :to="{ name: 'qrcode' }" class="d-flex align-items-center">
    <feather-icon icon="CameraIcon" size="21" class="mr-50" />
  </b-nav-item>
</template>

<script>
import { BNavItem } from "bootstrap-vue";

export default {
  components: {
    BNavItem,
  },
};
</script>
