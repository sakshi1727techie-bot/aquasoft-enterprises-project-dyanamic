(function () {
  const CMS_SETTINGS_TIMEOUT_MS = 3000;
  const cmsSettingsState = {
    status: "loading",
    settings: {},
  };

  function getCmsSettingsUrl() {
    const script = document.currentScript
      || Array.from(document.scripts).find((item) => /(?:^|\/)shared-header\.js(?:[?#]|$)/.test(item.src));

    if (!script || !script.src) return null;

    try {
      return new URL("api/cms/settings.php", script.src).href;
    } catch (error) {
      return null;
    }
  }

  async function fetchPublicCmsSettings() {
    const url = getCmsSettingsUrl();
    if (!url) {
      cmsSettingsState.status = "fallback";
      return {};
    }

    const controller = typeof AbortController === "function" ? new AbortController() : null;
    let timeoutId = null;

    try {
      let requestPromise;
      let response;

      if (controller) {
        requestPromise = fetch(url, {
          headers: { Accept: "application/json" },
          cache: "no-store",
          signal: controller.signal,
        });
        requestPromise.catch(() => {});
        timeoutId = window.setTimeout(() => controller.abort(), CMS_SETTINGS_TIMEOUT_MS);
        response = await requestPromise;
      } else if (typeof XMLHttpRequest === "function") {
        let xhr;
        requestPromise = new Promise((resolve, reject) => {
          xhr = new XMLHttpRequest();
          xhr.open("GET", url, true);
          xhr.setRequestHeader("Accept", "application/json");
          xhr.onload = () => {
            resolve({
              ok: xhr.status >= 200 && xhr.status < 300,
              json: async () => JSON.parse(xhr.responseText),
            });
          };
          xhr.onerror = () => reject(new Error("CMS settings request failed."));
          xhr.onabort = () => reject(new Error("CMS settings request aborted."));
          xhr.send();
        });
        requestPromise.catch(() => {});

        const timeoutPromise = new Promise((resolve, reject) => {
          timeoutId = window.setTimeout(() => {
            if (xhr && xhr.readyState !== XMLHttpRequest.DONE) {
              xhr.abort();
            }
            reject(new Error("CMS settings request timed out."));
          }, CMS_SETTINGS_TIMEOUT_MS);
        });
        response = await Promise.race([requestPromise, timeoutPromise]);
      } else {
        requestPromise = fetch(url, {
          headers: { Accept: "application/json" },
          cache: "no-store",
        });
        requestPromise.catch(() => {});

        const timeoutPromise = new Promise((resolve, reject) => {
          timeoutId = window.setTimeout(
            () => reject(new Error("CMS settings request timed out.")),
            CMS_SETTINGS_TIMEOUT_MS
          );
        });
        response = await Promise.race([requestPromise, timeoutPromise]);
      }

      if (!response.ok) {
        cmsSettingsState.status = "fallback";
        return {};
      }

      const payload = await response.json();
      if (
        !payload
        || payload.success !== true
        || !Object.prototype.hasOwnProperty.call(payload, "settings")
      ) {
        cmsSettingsState.status = "fallback";
        return {};
      }

      const rawSettings = payload.settings;
      if (
        rawSettings === null
        || typeof rawSettings !== "object"
        || (Array.isArray(rawSettings) && rawSettings.length !== 0)
      ) {
        cmsSettingsState.status = "fallback";
        return {};
      }

      const settings = {};
      if (Array.isArray(rawSettings)) {
        cmsSettingsState.status = "loaded";
        cmsSettingsState.settings = settings;
        return settings;
      }

      Object.entries(rawSettings).forEach(([key, value]) => {
        if (typeof key === "string" && typeof value === "string" && value.trim() !== "") {
          settings[key] = value;
        }
      });

      cmsSettingsState.status = "loaded";
      cmsSettingsState.settings = settings;
      return settings;
    } catch (error) {
      cmsSettingsState.status = "fallback";
      return {};
    } finally {
      if (timeoutId !== null) window.clearTimeout(timeoutId);
    }
  }

  const cmsSettingsReady = fetchPublicCmsSettings();
  window.AquaSoftPublicCMS = {
    get ready() {
      return cmsSettingsReady;
    },
    state: cmsSettingsState,
  };
  if (typeof window.CustomEvent === "function") {
    window.dispatchEvent(new window.CustomEvent("aquasoft-public-cms-ready"));
  } else if (typeof window.Event === "function") {
    window.dispatchEvent(new window.Event("aquasoft-public-cms-ready"));
  } else if (document.createEvent) {
    const readyEvent = document.createEvent("Event");
    readyEvent.initEvent("aquasoft-public-cms-ready", false, false);
    window.dispatchEvent(readyEvent);
  }

  function getAccountModal() {
    let modal = document.getElementById("account-modal");
    if (modal) return modal;

    modal = document.createElement("div");
    modal.id = "account-modal";
    modal.className = "fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4";
    modal.setAttribute("role", "dialog");
    modal.setAttribute("aria-modal", "true");
    modal.setAttribute("aria-labelledby", "account-modal-title");
    modal.innerHTML = `
      <div class="w-full max-w-md rounded-lg border border-light-outline-variant bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
          <h2 id="account-modal-title" class="text-xl font-semibold text-[#003562]">My Account / Sign In</h2>
          <button type="button" aria-label="Close sign-in dialog" onclick="closeAccountModal()" class="text-[#424750] hover:text-[#003562]">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
          </button>
        </div>
        <form class="flex flex-col gap-4" onsubmit="event.preventDefault(); closeAccountModal();">
          <label class="flex flex-col gap-1">
            <span class="text-sm text-[#171c1f]">Email or Mobile Number</span>
            <input type="text" required placeholder="you@example.com" class="rounded border border-[#c2c6d1] px-3.5 py-2 text-sm">
          </label>
          <label class="flex flex-col gap-1">
            <span class="text-sm text-[#171c1f]">Password</span>
            <input type="password" required placeholder="••••••••" class="rounded border border-[#c2c6d1] px-3.5 py-2 text-sm">
          </label>
          <button type="submit" class="w-full rounded bg-[#00658a] py-2.5 text-white hover:bg-[#003562]">Sign In</button>
        </form>
      </div>`;
    document.body.appendChild(modal);
    return modal;
  }

  window.openAccountModal = function () {
    const modal = getAccountModal();
    modal.classList.remove("hidden");
    modal.classList.add("flex");
    ensureAccountOptions(modal);
  };

  function ensureAccountOptions(modal) {
    if (!modal || modal.querySelector("#account-options")) return;
    const form = modal.querySelector("form");
    if (!form) return;
    const options = document.createElement("div");
    options.id = "account-options";
    options.className = "mt-3 grid gap-2 border-t border-[#c2c6d1]/60 pt-3";
    options.innerHTML = `
      <button type="button" onclick="closeAccountModal()" class="inline-flex items-center gap-2 rounded px-3 py-2 text-sm font-semibold text-[#003562] hover:bg-[#e3f3ff]">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person</span>
        My Profile
      </button>
      <a href="../my_orders_aquasoft_enterprises/code.html" class="inline-flex items-center gap-2 rounded px-3 py-2 text-sm font-semibold text-[#003562] hover:bg-[#e3f3ff]">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">receipt_long</span>
        My Orders
      </a>`;
    form.insertAdjacentElement("afterend", options);
  }

  window.closeAccountModal = function () {
    const modal = document.getElementById("account-modal");
    if (!modal) return;
    modal.classList.add("hidden");
    modal.classList.remove("flex");
  };

  function addMobileBottomNavigation() {
    if (!document.body || document.querySelector(".mobile-bottom-nav")) return;

    const links = [
      { label: "Home", icon: "home", href: "../home_aquasoft_enterprises/code.html" },
      { label: "You", icon: "person_outline", href: "../my_orders_aquasoft_enterprises/code.html" },
      { label: "More", icon: "more_horiz", href: "../shop_all_aquasoft_enterprises/code.html" },
      { label: "Cart", icon: "shopping_cart", href: "../shopping_cart_aquasoft_enterprises/code.html" },
    ];
    const nav = document.createElement("nav");
    nav.className = "mobile-bottom-nav";
    nav.setAttribute("aria-label", "Mobile navigation");

    for (const link of links) {
      const anchor = document.createElement("a");
      anchor.className = "mobile-bottom-nav__item";
      anchor.href = link.href;
      anchor.innerHTML = `<span class="material-symbols-outlined" aria-hidden="true">${link.icon}</span><span>${link.label}</span>`;
      if (new URL(link.href, window.location.href).pathname === window.location.pathname) {
        anchor.classList.add("is-active");
        anchor.setAttribute("aria-current", "page");
      }
      nav.appendChild(anchor);
    }

    const menuButton = document.createElement("a");
    menuButton.className = "mobile-bottom-nav__item";
    menuButton.href = "../menu_aquasoft_enterprises/code.html";
    if (window.location.pathname.includes("/menu_aquasoft_enterprises/")) {
      menuButton.classList.add("is-active");
      menuButton.setAttribute("aria-current", "page");
    }
    menuButton.setAttribute("aria-label", "Open navigation menu");
    menuButton.setAttribute("aria-expanded", "false");
    menuButton.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">menu</span><span>Menu</span>';
    menuButton.addEventListener("click", () => {
      window.location.href = "../menu_aquasoft_enterprises/code.html";
    });
    nav.appendChild(menuButton);
    document.body.appendChild(nav);
  }

  addMobileBottomNavigation();

  document.addEventListener("click", (event) => {
    const button = event.target.closest("#mobile-menu-btn, .mobile-bottom-nav button");
    if (!button) return;
    if (button.matches(".mobile-bottom-nav button")) {
      window.location.href = "../menu_aquasoft_enterprises/code.html";
      return;
    }
    const menu = document.getElementById("mobile-nav");
    if (!menu) {
      if (button.matches(".mobile-bottom-nav button")) {
        window.location.href = "../shop_all_aquasoft_enterprises/code.html";
      }
      return;
    }
    const expanded = menu.classList.toggle("hidden") === false;
    button.setAttribute("aria-expanded", String(expanded));
    const headerButton = document.getElementById("mobile-menu-btn");
    if (headerButton && headerButton !== button) {
      headerButton.setAttribute("aria-expanded", String(expanded));
    }
  });
})();
