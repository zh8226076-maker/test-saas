<template>
  <div>
    <b-tabs nav-class="border-bottom border-2">
      <template #tabs-end>
        <b-nav-item
          v-if="$can('setting.basic')"
          :to="{ name: 'tenancy-setting-basic' }"
          :active="$route.name === 'tenancy-setting-basic'"
          @click="() => {}"
        >
          <feather-icon icon="SettingsIcon" />
          設定
        </b-nav-item>

        <b-nav-item
          v-if="$can('setting.connection')"
          :to="{ name: 'tenancy-setting-connection' }"
          :active="$route.name === 'tenancy-setting-connection'"
          @click="() => {}"
        >
          整合
        </b-nav-item>
      </template>
    </b-tabs>

    <router-view />
  </div>
</template>
