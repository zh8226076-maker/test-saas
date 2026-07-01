<template>
  <div>
    <b-row>
      <b-col
        v-for="(organization, index) in organizations"
        :key="`organization-${index}`"
        cols="12"
        md="6"
        lg="4"
      >
        <b-card no-body class="card-apply-job">
          <b-card-header style="background-color: #f6f9fe" class="mb-2">
            <b-media no-body>
              <b-media-aside class="mr-1">
                <b-avatar variant="light-primary" size="50" />
              </b-media-aside>
              <b-media-body>
                <h5 class="mt-50 mb-25 font-weight-bolder">
                  {{ organization.name }}
                </h5>
                <b-badge variant="light-dark"> 主方案 </b-badge>
              </b-media-body>
            </b-media>
            <b-badge pill variant="light-primary"> 自己 </b-badge>
          </b-card-header>

          <b-card-body>
            <div class="d-flex align-items-center mb-1">
              <feather-icon icon="CircleIcon" size="16" class="mr-50" />

              <span class="font-weight-bolder"> 組織狀態 </span>

              <b-badge variant="light-success" class="ml-auto">
                運作正常
              </b-badge>
            </div>

            <!--/ GO Backend  -->
            <b-button
              block
              variant="primary"
              goBackend
              @click="goBackend(organization)"
            >
              進入組織後台 >
            </b-button>
          </b-card-body>
        </b-card>
      </b-col>
    </b-row>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { useRoute, useRouter } from "vue-router/composables";
import axios from "@axios";

// 取得路由參數
const router = useRouter();
const route = useRoute();
</script>

<style></style>
