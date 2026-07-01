<template>
  <ul class="nav navbar-nav flex-row">
    <!-- Logo & Text -->
    <li class="nav-item mr-auto">
      <b-link class="navbar-brand" to="/">
        <span class="brand-logo">
          <b-img :src="appLogoImage" alt="logo" />
        </span>
        <h2 class="brand-text">
          {{ appName }}
        </h2>
      </b-link>
    </li>
  </ul>
</template>

<script>
import { computed } from "vue";
import { $themeConfig } from "@themeConfig";

export default {
  props: {
    toggleVerticalMenuActive: {
      type: Function,
      required: true,
    },
    toggleCollapsed: {
      type: Function,
      required: true,
    },
    collapseTogglerIcon: {
      type: String,
      required: true,
    },
  },
  setup(props) {
    const { appName, appLogoImage } = $themeConfig.app;

    const collapseTogglerIconFeather = computed(() =>
      props.collapseTogglerIcon === "unpinned" ? "CircleIcon" : "DiscIcon"
    );

    return {
      appName,
      appLogoImage,

      //
      collapseTogglerIconFeather,
    };
  },
};
</script>

<style src="vue-multiselect/dist/vue-multiselect.min.css"></style>

<style></style>
