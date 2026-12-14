document.addEventListener("DOMContentLoaded", () => {
  const tabLogin = document.getElementById("tabLogin");
  const tabRegister = document.getElementById("tabRegister");
  const viewLogin = document.getElementById("viewLogin");
  const viewRegister = document.getElementById("viewRegister");

  function setTab(mode) {
    const isLogin = mode === "login";
    if (tabLogin) {
      tabLogin.classList.toggle("active", isLogin);
      tabLogin.setAttribute("aria-selected", String(isLogin));
    }
    if (tabRegister) {
      tabRegister.classList.toggle("active", !isLogin);
      tabRegister.setAttribute("aria-selected", String(!isLogin));
    }
    if (viewLogin) {
      viewLogin.style.display = isLogin ? "block" : "none";
    }
    if (viewRegister) {
      viewRegister.style.display = isLogin ? "none" : "block";
    }
  }

  tabLogin?.addEventListener("click", () => setTab("login"));
  tabRegister?.addEventListener("click", () => setTab("register"));
  document.getElementById("goRegister")?.addEventListener("click", (e) => {
    e.preventDefault();
    setTab("register");
  });
  document.getElementById("goLogin")?.addEventListener("click", (e) => {
    e.preventDefault();
    setTab("login");
  });

  document.querySelectorAll(".toggle-password").forEach((btn) => {
    btn.addEventListener("click", () => {
      const wrap = btn.closest(".input-wrap");
      const input = wrap ? wrap.querySelector("input[type='password'], input[type='text']") : null;
      const icon = btn.querySelector("i");
      if (!input) return;

      const isHidden = input.type === "password";
      input.type = isHidden ? "text" : "password";
      btn.setAttribute("aria-pressed", String(isHidden));

      if (icon) {
        icon.classList.toggle("bx-hide", !isHidden);
        icon.classList.toggle("bx-show", isHidden);
      }
    });
  });
});