export default {
  init: () => new Promise((resolve) => {
    if (window.FB) return resolve();

    (function (d, s, id) {
      var js, fjs = d.getElementsByTagName(s)[0];
      if (d.getElementById(id)) return;
      js = d.createElement(s); js.id = id;
      js.src = "https://connect.facebook.net/zh_TW/sdk.js";
      fjs.parentNode.insertBefore(js, fjs);
    }(document, 'script', 'facebook-jssdk'));

    window.fbAsyncInit = () => {
      FB.init({
        appId: import.meta.env.VITE_FACEBOOK_CLIENT_ID,
        cookie: true,
        xfbml: true,
        version: 'v21.0'
      })

      return resolve()
    };
  }),
}
