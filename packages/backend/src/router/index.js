import Vue from "vue";
import VueRouter from "vue-router";
import routes from "~pages";
import { isUserLoggedIn } from "@/auth/utils";
import { useAuthStore } from "@/stores/useAuthStore";

Vue.use(VueRouter);

const router = new VueRouter({
  mode: "history",
  base: import.meta.env.VITE_BACKEND_PREFIX || "backend",
  scrollBehavior() {
    return { x: 0, y: 0 };
  },
  routes: [
    ...routes,
    {
      component: () => import("@/views/auths/login-v2.vue"),
      name: "auth-login",
      path: "/login",
      meta: { layout: "full", redirectIfLoggedIn: true },
    },
    {
      component: () => import("@/views/auths/register.vue"),
      name: "auth-register",
      path: "/register",
      meta: { layout: "full", redirectIfLoggedIn: true },
    },
    {
      component: () => import("@/views/auths/verify.vue"),
      name: "auth-verify",
      path: "/verify",
      meta: { layout: "full", redirectIfLoggedIn: true },
    },
    {
      component: () => import("@/views/auths/no-organization-selected.vue"),
      name: "no-organization-selected",
      path: "/no-organization-selected",
      meta: { pageTitle: "選擇組織" },
    },
    {
      component: () => import("@/views/qrcode.vue"),
      name: "qrcode",
      path: "/qrcode",
      meta: { layout: "full", public: true },
    },
    {
      component: () => import("@/views/errors/404.vue"),
      name: "all",
      path: "/:all(.*)*",
      meta: { layout: "full" },
    },
  ],
});

router.beforeEach((to, _, next) => {
  if (import.meta.env.DEV) console.log(to);

  const isLoggedIn = isUserLoggedIn();

  // 公開路由（如 qrcode）不需要登入驗證
  if (to.meta.public) return next();

  if (!isLoggedIn && !to.meta.redirectIfLoggedIn)
    return next({ name: "auth-login" });

  // if (
  //   isLoggedIn &&
  //   !to.name.startsWith("admins-") &&
  //   !localStorage.getItem("current_organization") &&
  //   to.name !== "no-organization-selected"
  // )
  //   return next({
  //     name: "no-organization-selected",
  //     query: { toRoute: to.name },
  //   });

  const authStore = useAuthStore();

  if (isLoggedIn) authStore.fetchUser();

  return next();
});

// ? For splash screen
// Remove afterEach hook if you are not using splash screen
router.afterEach(() => {
  // Remove initial loading
  const appLoading = document.getElementById("loading-bg");
  if (appLoading) {
    appLoading.style.display = "none";
  }
});

export default router;
