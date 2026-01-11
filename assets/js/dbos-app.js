// dbos-app.js
// Boot -> login, desktop icons, Start menu, clock, restart/shutdown.
(function () {
  function simulateBoot() {
    const body = document.body;
    if (!body.classList.contains("mode-boot")) return;

    setTimeout(() => {
      body.classList.remove("mode-boot");
      body.classList.add("mode-login");
    }, 2000);
  }

  function initDesktopIcons() {
    const icons = Array.from(document.querySelectorAll(".desktop-icon"));
    if (!icons.length) return;

    const desktop = document.getElementById("desktop");

    icons.forEach((icon) => {
      icon.addEventListener("click", (e) => {
        if (!desktop) return;
        e.stopPropagation();
        icons.forEach((i) => i.classList.remove("is-selected"));
        icon.classList.add("is-selected");
      });

      const winId = icon.getAttribute("data-window");
      if (winId) {
        icon.addEventListener("dblclick", (e) => {
          e.stopPropagation();
          if (window.WindowManager) {
            window.WindowManager.openWindow(winId);
          }
        });
      }
    });

    if (desktop) {
      desktop.addEventListener("click", () => {
        icons.forEach((i) => i.classList.remove("is-selected"));
      });
    }
  }

  function initStartMenu() {
    const startButton = document.getElementById("start-button");
    const startMenu = document.getElementById("start-menu");
    const restartBtn = document.getElementById("start-restart");
    const shutdownBtn = document.getElementById("start-shutdown");

    if (!startMenu || !startButton) return;

    startButton.addEventListener("click", (e) => {
      e.stopPropagation();
      startMenu.classList.toggle("is-open");
    });

    document.addEventListener("click", () => {
      startMenu.classList.remove("is-open");
    });

    startMenu.addEventListener("click", (e) => {
      e.stopPropagation();
    });

    // open windows from Start menu items
    startMenu.querySelectorAll(".start-menu-item").forEach((item) => {
      item.addEventListener("click", () => {
        const id = item.getAttribute("data-window");
        if (id && window.WindowManager) {
          window.WindowManager.openWindow(id);
        }
        startMenu.classList.remove("is-open");
      });
    });

    if (restartBtn) {
      restartBtn.addEventListener("click", () => {
        // simulate reboot: back to boot screen, close all windows
        document.body.classList.remove("mode-desktop");
        document.body.classList.add("mode-boot");
        if (window.WindowManager) window.WindowManager.closeAll();
        startMenu.classList.remove("is-open");
        simulateBoot();
      });
    }

    if (shutdownBtn) {
      shutdownBtn.addEventListener("click", () => {
        // simplest shutdown: logout
        window.location.href = "logout.php";
      });
    }
  }

  function initLoginScreenPowerButtons() {
    const restartBtn = document.getElementById("login-restart");
    const shutdownBtn = document.getElementById("login-shutdown");

    if (restartBtn) {
      restartBtn.addEventListener("click", () => {
        document.body.classList.remove("mode-login");
        document.body.classList.add("mode-boot");
        simulateBoot();
      });
    }

    if (shutdownBtn) {
      shutdownBtn.addEventListener("click", () => {
        // "Turn off" screen
        document.body.className = "";
        document.body.style.background = "#000";
        document.body.innerHTML =
          "<div style='color:#fff;font-family:Tahoma,Arial,sans-serif;display:flex;justify-content:center;align-items:center;height:100vh;'>dbOS is turned off. Refresh the page to start again.</div>";
      });
    }
  }

  function initClock() {
    const el = document.getElementById("taskbar-clock");
    if (!el) return;

    function tick() {
      const now = new Date();
      const h = String(now.getHours()).padStart(2, "0");
      const m = String(now.getMinutes()).padStart(2, "0");
      el.textContent = `${h}:${m}`;
    }

    tick();
    setInterval(tick, 30000);
  }

  document.addEventListener("DOMContentLoaded", () => {
    if (window.WindowManager) {
      window.WindowManager.init();
    }
    simulateBoot();
    initDesktopIcons();
    initStartMenu();
    initLoginScreenPowerButtons();
    initClock();
  });
})();
