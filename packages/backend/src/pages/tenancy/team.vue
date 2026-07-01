<template>
  <div>
    <b-tabs nav-class="border-bottom border-2">
      <template #tabs-end>
        <b-nav-item
          v-if="$can('setting.users')"
          :to="{ name: 'tenancy-team-users' }"
          :active="$route.name === 'tenancy-team-users'"
          @click="() => {}"
        >
          <feather-icon icon="UserIcon" />
          帳號
        </b-nav-item>

        <b-nav-item
          v-if="$can('setting.groups')"
          :to="{ name: 'tenancy-team-group' }"
          :active="$route.name === 'tenancy-team-group'"
          @click="() => {}"
        >
          <feather-icon icon="FolderIcon" />
          群組
        </b-nav-item>
      </template>
    </b-tabs>

    <router-view />
  </div>
</template>
