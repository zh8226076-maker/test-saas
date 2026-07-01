<template>
  <div
    v-if="$route.meta.breadcrumb || $route.meta.pageTitle"
    class="content-header d-sm-flex justify-content-between align-items-center"
  >
    <!-- Content Left -->
    <div class="content-header-left mb-1 w-100">
      <b-row class="breadcrumbs-top">
        <b-col cols="12">
          <portal-target
            tag="h2"
            name="pageTitle"
            class="content-header-title float-left pr-1 mb-0"
          >
            <span class="font-weight-bolder">{{ $route.meta.pageTitle }}</span>
          </portal-target>
          <div class="breadcrumb-wrapper">
            <b-breadcrumb :class="{ 'pl-0': !$route.meta.pageTitle }">
              <b-breadcrumb-item to="/">
                <feather-icon
                  icon="HomeIcon"
                  size="16"
                  class="align-text-top"
                />
              </b-breadcrumb-item>
              <b-breadcrumb-item
                v-for="item in $route.meta.breadcrumb"
                :key="item.text"
                :active="item.active"
                :to="item.to"
              >
                {{ item.text }}
              </b-breadcrumb-item>
            </b-breadcrumb>
          </div>
        </b-col>
      </b-row>
    </div>

    <!-- Content Right -->
    <portal-target
      tag="div"
      name="actions"
      class="content-header-right text-sm-right mb-1 w-100"
    >
      <!-- <b-button
        v-if="$route.query.to || $route.meta.backTo || $route.meta.navActiveLink"
        variant="flat-secondary"
        class="bg-light-secondary"
        @click="$route.query.to && $router.push($route.query.to) || $route.meta.backTo && $router.go(-1) || $router.push({ name: $route.meta.navActiveLink })"
      >
        <feather-icon icon="ChevronsLeftIcon" />
        <span class="ml-50">{{ $t?.('Previous Page') || '上一頁' }}</span>
      </b-button> -->
    </portal-target>
  </div>
</template>

<script setup>

</script>
