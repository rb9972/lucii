/* Lucci Media: "Find Your Fit" floating tab & quiz modal.
   Included on every regular website page via:
   <script src="/lucci-media/quiz-popup.js?v=every-page-popup-2" defer></script>
   Never opens automatically; opens the existing find-your-fit.html quiz in a modal
   only when the visitor clicks the fixed bottom-right FIND YOUR FIT tab. */
(function () {
  if (location.pathname.indexOf("find-your-fit") >= 0) return;
  if (window.__lucciQuizTabInit || document.querySelector(".lq-tab")) return;
  window.__lucciQuizTabInit = true;

  var QUIZ_URL = location.pathname.indexOf("/lucci-media/") === 0
    ? "/lucci-media/find-your-fit.html"
    : "find-your-fit.html";

  var stylesInjected = false;

  function injectStyles() {
    if (stylesInjected || !document.head) return;
    stylesInjected = true;
    var css = document.createElement("style");
    css.id = "lq-quiz-styles";
    css.textContent =
      ".lq-tab{position:fixed;right:24px;bottom:24px;z-index:9990;display:inline-flex;align-items:center;justify-content:center;padding:13px 20px;min-height:44px;background:#231F20;color:#FDFDFC;border:1px solid rgba(253,253,252,.22);font-family:'Montserrat','Helvetica Neue',Arial,sans-serif;font-size:11px;font-weight:700;letter-spacing:.14em;line-height:1;text-transform:uppercase;cursor:pointer;box-shadow:0 8px 24px rgba(35,31,32,.18);transition:background-color .22s ease,transform .2s ease,box-shadow .22s ease}" +
      ".lq-tab:hover{background:#323232;transform:translateY(-2px);box-shadow:0 12px 28px rgba(35,31,32,.24)}" +
      ".lq-tab:focus-visible{outline:2px solid #231F20;outline-offset:3px}" +
      "@media(max-width:760px){.lq-tab{right:16px;bottom:calc(16px + env(safe-area-inset-bottom));padding:12px 16px;font-size:10px;letter-spacing:.12em}}" +
      ".lq-pop{position:fixed;inset:0;z-index:9999;display:flex;align-items:flex-end;justify-content:center;background:rgba(35,31,32,.52);padding:12px;animation:lqf .25s ease both}" +
      "@media(min-width:640px){.lq-pop{align-items:center;padding:24px}}" +
      ".lq-modal{position:relative;width:100%;max-width:780px;height:90vh;height:90dvh;background:#FDFDFC;border:1px solid rgba(35,31,32,.16);box-shadow:0 24px 64px rgba(0,0,0,.22);display:flex;flex-direction:column;overflow:hidden;animation:lqu .3s ease both}" +
      "@media(min-width:640px){.lq-modal{height:min(88vh,760px)}}" +
      ".lq-x{position:absolute;top:10px;right:12px;z-index:2;width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;background:#FDFDFC;border:1px solid rgba(35,31,32,.14);font-size:20px;line-height:1;color:#231F20;cursor:pointer;padding:0}" +
      ".lq-x:hover{background:#F1F1ED}" +
      ".lq-frame{width:100%;height:100%;border:0;display:block;background:#FDFDFC}" +
      "@keyframes lqf{from{opacity:0}to{opacity:1}}@keyframes lqu{from{transform:translateY(16px);opacity:0}to{transform:none;opacity:1}}" +
      "@media(prefers-reduced-motion:reduce){.lq-tab,.lq-pop,.lq-modal{animation:none;transition:none}}";
    document.head.appendChild(css);
  }

  function openQuizModal(triggerBtn) {
    if (document.querySelector(".lq-pop") || !document.body) return;
    injectStyles();

    var prevOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";

    var wrap = document.createElement("div");
    wrap.className = "lq-pop";
    wrap.setAttribute("role", "dialog");
    wrap.setAttribute("aria-modal", "true");
    wrap.setAttribute("aria-label", "Find Your Fit Quiz");
    wrap.innerHTML =
      '<div class="lq-modal">' +
        '<button type="button" class="lq-x" aria-label="Close quiz">×</button>' +
        '<iframe class="lq-frame" title="Lucci Media Find Your Fit Quiz" src="' + QUIZ_URL + '"></iframe>' +
      '</div>';
    document.body.appendChild(wrap);

    var closeBtn = wrap.querySelector(".lq-x");

    function close() {
      wrap.remove();
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = prevOverflow;
      if (triggerBtn && typeof triggerBtn.focus === "function") {
        triggerBtn.focus();
      }
    }

    function onKey(e) {
      if (e.key === "Escape") close();
    }

    closeBtn.addEventListener("click", close);
    wrap.addEventListener("click", function (e) {
      if (e.target === wrap) close();
    });
    document.addEventListener("keydown", onKey);
    closeBtn.focus();

    try {
      if (window.dataLayer) window.dataLayer.push({ event: "lucci_quiz_popup_shown" });
    } catch (e) {}
  }

  function initTab() {
    if (!document.body || document.querySelector(".lq-tab")) return;
    injectStyles();

    var tab = document.createElement("button");
    tab.type = "button";
    tab.className = "lq-tab";
    tab.setAttribute("aria-label", "Open Find Your Fit Quiz");
    tab.textContent = "FIND YOUR FIT";
    tab.addEventListener("click", function () {
      openQuizModal(tab);
    });
    document.body.appendChild(tab);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initTab, { once: true });
  } else {
    initTab();
  }
})();
