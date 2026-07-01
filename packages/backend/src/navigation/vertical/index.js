export default [
  {
    title: "Home",
    route: "index",
    icon: "HomeIcon",
    action: "read",
  },
  {
    header: "管理者介面",
    action: "admin.interface",
  },
  {
    title: "用戶管理",
    icon: "UsersIcon",
    route: "admins-users",
    action: "users",
  },
  {
    title: "角色管理",
    icon: "UserCheckIcon",
    route: "admins-roles",
    action: "roles",
  },
  // {
  //   title: "租戶管理",
  //   icon: "ListIcon",
  //   route: "admins-tenants",
  //   action: "tenants",
  // },
  {
    header: "租戶介面",
    action: "tenancy.interface",
  },
  {
    title: "渠道管理",
    icon: "ListIcon",
    route: "tenancy-channel",
    action: "channels",
  },
  {
    title: "客服對話",
    icon: "MessageCircleIcon",
    route: "tenancy-chat",
    action: "chats",
  },
  {
    title: "模板管理",
    icon: "PackageIcon",
    route: "tenancy-template",
    action: "templates",
  },
  {
    title: "推播管理",
    icon: "BellIcon",
    route: "tenancy-broadcast",
    action: "broadcast",
  },
  {
    title: "會員管理",
    icon: "UserIcon",
    route: "tenancy-member",
    action: "members",
  },
  {
    title: "選單管理",
    icon: "PackageIcon",
    route: "tenancy-menu",
    action: "menus",
  },
  {
    title: "自動回應",
    icon: "SendIcon",
    route: "tenancy-autoreply",
    action: "autoreplies",
  },
  {
    title: "掃描QRCode",
    icon: "CameraIcon",
    route: "qrcode",
    action: "qrcode",
  },
  // {
  //   title: "設定",
  //   icon: "SettingsIcon",
  //   action: "setting",
  //   children: [
  //     {
  //       title: "基本設定",
  //       route: "tenancy-setting-basic",
  //       action: "setting.basic",
  //     },
  //     {
  //       title: "管理成員",
  //       route: "tenancy-team-users",
  //       action: "setting.users",
  //     },
  //   ],
  // },
];
