// windowManager.js
// Simple window manager for dbOS: drag, focus, minimize, maximize, close, taskbar sync.
(function (global) {
  const WindowManager = {
    windows: [],
    taskbar: null,
    zIndexCounter: 20,
    dragState: {
      active: false,
      win: null,
      offsetX: 0,
      offsetY: 0
    },

    init() {
      this.windows = Array.from(document.querySelectorAll(".window"));
      this.taskbar = document.getElementById("taskbar-apps");
      this.createTaskButtons();
      this.attachWindowEvents();
      this.attachDragHandlers();
      this.attachResizeHandlers();
    },

    /* ---------- setup ---------- */
    createTaskButtons() {
      if (!this.taskbar) return;
      this.taskbar.innerHTML = "";

      this.windows.forEach((win) => {
        const id = win.id;
        const title =
          win.dataset.title ||
          (win.querySelector(".window-title") &&
            win.querySelector(".window-title").textContent) ||
          "Window";

        const btn = document.createElement("button");
        btn.className = "taskbar-button";
        btn.setAttribute("data-window", id);
        btn.innerHTML = `
          <span class="taskbar-button-icon"></span>
          <span class="taskbar-button-label">${title}</span>
        `;

        btn.addEventListener("click", () => {
          const isOpen = win.classList.contains("is-open");
          const isMin = win.classList.contains("is-minimized");

          if (!isOpen || isMin) {
            this.openWindow(id);
          } else {
            this.toggleMinimize(id);
          }
        });

        this.taskbar.appendChild(btn);
        this.updateTaskButton(id);
      });
    },

    attachWindowEvents() {
      this.windows.forEach((win) => {
        const id = win.id;

        // focus on click anywhere in window
        win.addEventListener("mousedown", () => {
          this.focusWindow(win);
        });

        const btnClose = win.querySelector(".btn-close");
        if (btnClose) {
          btnClose.addEventListener("click", (e) => {
            e.stopPropagation();
            this.closeWindow(id);
          });
        }

        const btnMin = win.querySelector(".btn-min");
        if (btnMin) {
          btnMin.addEventListener("click", (e) => {
            e.stopPropagation();
            this.toggleMinimize(id);
          });
        }

        const btnMax = win.querySelector(".btn-max");
        if (btnMax) {
          btnMax.addEventListener("click", (e) => {
            e.stopPropagation();
            this.toggleMaximize(id);
          });
        }
      });
    },

    attachDragHandlers() {
      // header mousedown -> start drag
      this.windows.forEach((win) => {
        const header = win.querySelector(".window-header");
        if (!header) return;

        header.addEventListener("mousedown", (e) => {
          // Don't initiate drag if clicking on window controls
          if (e.target.closest('.window-controls')) return;

          if (e.button !== 0) return; // left click only
          if (win.classList.contains("is-maximized")) return; // prevent drag if maximized
          e.preventDefault();

          this.focusWindow(win);

          const rect = win.getBoundingClientRect();
          this.dragState.active = true;
          this.dragState.win = win;
          this.dragState.offsetX = e.clientX - rect.left;
          this.dragState.offsetY = e.clientY - rect.top;

          this.createOverlay();
        });
      });

      // move
      document.addEventListener("mousemove", (e) => {
        if (!this.dragState.active || !this.dragState.win) return;

        const win = this.dragState.win;
        let x = e.clientX - this.dragState.offsetX;
        let y = e.clientY - this.dragState.offsetY;

        const maxX = window.innerWidth - win.offsetWidth;
        const maxY = window.innerHeight - 60; // keep above taskbar

        x = Math.max(0, Math.min(maxX, x));
        y = Math.max(0, Math.min(maxY, y));

        win.style.left = x + "px";
        win.style.top = y + "px";
      });

      // stop drag
      document.addEventListener("mouseup", () => {
        this.dragState.active = false;
        this.dragState.win = null;
        this.resizeState.active = false;
        this.resizeState.win = null;
        document.body.style.cursor = "";

        // Remove overlay if exists
        const overlay = document.getElementById('window-drag-overlay');
        if (overlay) overlay.remove();
      });
    },

    createOverlay() {
      if (document.getElementById('window-drag-overlay')) return;
      const overlay = document.createElement('div');
      overlay.id = 'window-drag-overlay';
      overlay.style.position = 'fixed';
      overlay.style.top = 0;
      overlay.style.left = 0;
      overlay.style.width = '100%';
      overlay.style.height = '100%';
      overlay.style.zIndex = 9999;
      overlay.style.cursor = document.body.style.cursor || 'default';
      document.body.appendChild(overlay);
    },

    resizeState: {
      active: false,
      win: null,
      startX: 0,
      startY: 0,
      startW: 0,
      startH: 0,
      startLeft: 0,
      startTop: 0,
      direction: null // 'n', 's', 'e', 'w', 'ne', 'nw', 'se', 'sw'
    },

    attachResizeHandlers() {
      // Edge resize detection - no HTML elements needed, just detect mouse position near edges
      this.windows.forEach(win => {
        win.addEventListener('mousemove', (e) => {
          if (this.resizeState.active || win.classList.contains('is-maximized')) return;

          const rect = win.getBoundingClientRect();
          const edgeSize = 8;
          const x = e.clientX - rect.left;
          const y = e.clientY - rect.top;
          const w = rect.width;
          const h = rect.height;

          // Determine which edge/corner
          const onLeft = x < edgeSize;
          const onRight = x > w - edgeSize;
          const onTop = y < edgeSize;
          const onBottom = y > h - edgeSize;

          let cursor = '';
          if (onTop && onLeft) cursor = 'nw-resize';
          else if (onTop && onRight) cursor = 'ne-resize';
          else if (onBottom && onLeft) cursor = 'sw-resize';
          else if (onBottom && onRight) cursor = 'se-resize';
          else if (onTop) cursor = 'n-resize';
          else if (onBottom) cursor = 's-resize';
          else if (onLeft) cursor = 'w-resize';
          else if (onRight) cursor = 'e-resize';

          win.style.cursor = cursor || '';
        });

        win.addEventListener('mousedown', (e) => {
          if (win.classList.contains('is-maximized')) return;

          // Don't capture resize if clicking on header or controls
          const header = win.querySelector('.window-header');
          if (header && header.contains(e.target)) return;

          const rect = win.getBoundingClientRect();
          const edgeSize = 8;
          const x = e.clientX - rect.left;
          const y = e.clientY - rect.top;
          const w = rect.width;
          const h = rect.height;

          const onLeft = x < edgeSize;
          const onRight = x > w - edgeSize;
          const onTop = y < edgeSize;
          const onBottom = y > h - edgeSize;

          let direction = null;
          if (onTop && onLeft) direction = 'nw';
          else if (onTop && onRight) direction = 'ne';
          else if (onBottom && onLeft) direction = 'sw';
          else if (onBottom && onRight) direction = 'se';
          else if (onTop) direction = 'n';
          else if (onBottom) direction = 's';
          else if (onLeft) direction = 'w';
          else if (onRight) direction = 'e';

          if (direction) {
            e.preventDefault();
            e.stopPropagation();

            this.resizeState.active = true;
            this.resizeState.win = win;
            this.resizeState.startX = e.clientX;
            this.resizeState.startY = e.clientY;
            this.resizeState.startW = rect.width;
            this.resizeState.startH = rect.height;
            this.resizeState.startLeft = rect.left;
            this.resizeState.startTop = rect.top;
            this.resizeState.direction = direction;

            this.createOverlay();
          }
        });
      });

      // Global mouse move for resizing
      document.addEventListener("mousemove", (e) => {
        if (!this.resizeState.active || !this.resizeState.win) return;

        e.preventDefault();
        const win = this.resizeState.win;
        const dir = this.resizeState.direction;
        const dx = e.clientX - this.resizeState.startX;
        const dy = e.clientY - this.resizeState.startY;

        let newW = this.resizeState.startW;
        let newH = this.resizeState.startH;
        let newLeft = this.resizeState.startLeft;
        let newTop = this.resizeState.startTop;

        // Handle horizontal resize
        if (dir.includes('e')) {
          newW = Math.max(200, this.resizeState.startW + dx);
        } else if (dir.includes('w')) {
          newW = Math.max(200, this.resizeState.startW - dx);
          newLeft = this.resizeState.startLeft + dx;
          if (newW <= 200) newLeft = this.resizeState.startLeft + this.resizeState.startW - 200;
        }

        // Handle vertical resize
        if (dir.includes('s')) {
          newH = Math.max(150, this.resizeState.startH + dy);
        } else if (dir.includes('n')) {
          newH = Math.max(150, this.resizeState.startH - dy);
          newTop = this.resizeState.startTop + dy;
          if (newH <= 150) newTop = this.resizeState.startTop + this.resizeState.startH - 150;
        }

        win.style.width = newW + "px";
        win.style.height = newH + "px";
        win.style.left = newLeft + "px";
        win.style.top = newTop + "px";
      });
    },

    /* ---------- helpers ---------- */
    getWindowById(id) {
      return document.getElementById(id);
    },

    getTaskButton(id) {
      if (!this.taskbar) return null;
      return this.taskbar.querySelector(
        '.taskbar-button[data-window="' + id + '"]'
      );
    },

    focusWindow(win) {
      if (!win) return;
      this.zIndexCounter += 1;
      win.style.zIndex = String(this.zIndexCounter);

      this.windows.forEach((w) => w.classList.remove("is-focused"));
      win.classList.add("is-focused");

      this.updateTaskButton(win.id);
    },

    openWindow(id) {
      const win = this.getWindowById(id);
      if (!win) return;

      win.classList.add("is-open");
      win.classList.remove("is-minimized");

      // Reset maximization state when opening if preferred, or keep it.
      // For now, let's keep it simple.

      if (!win.style.left) {
        // simple stagger so newly opened windows don't overlap perfectly
        const index = this.windows.indexOf(win);
        const stagger = 20 * (index % 5);
        win.style.left = 120 + stagger + "px";
        win.style.top = 80 + stagger + "px";
      }

      this.focusWindow(win);
      this.updateTaskButton(id);
    },

    closeWindow(id) {
      const win = this.getWindowById(id);
      if (!win) return;

      // Stop iframe content (e.g. PDF/video) by resetting src if it's the specific viewer
      if (id === 'win-cv-viewer') {
        const iframe = win.querySelector('iframe');
        if (iframe) iframe.src = '';
      }

      win.classList.remove("is-open", "is-minimized", "is-focused", "is-maximized");
      this.updateTaskButton(id);
    },

    toggleMinimize(id) {
      const win = this.getWindowById(id);
      if (!win) return;

      const isOpen = win.classList.contains("is-open");
      const isMin = win.classList.contains("is-minimized");

      if (!isOpen) {
        this.openWindow(id);
        return;
      }

      if (isMin) {
        win.classList.remove("is-minimized");
        this.focusWindow(win);
      } else {
        win.classList.add("is-minimized");
      }

      this.updateTaskButton(id);
    },

    toggleMaximize(id) {
      const win = this.getWindowById(id);
      if (!win) return;
      win.classList.toggle("is-maximized");
      this.focusWindow(win);
    },

    closeAll() {
      this.windows.forEach((win) => {
        win.classList.remove("is-open", "is-minimized", "is-focused", "is-maximized");
        this.updateTaskButton(win.id);
      });
    },

    updateTaskButton(id) {
      const win = this.getWindowById(id);
      const btn = this.getTaskButton(id);
      if (!btn || !win) return;

      const active =
        win.classList.contains("is-open") &&
        !win.classList.contains("is-minimized");

      if (active) {
        btn.classList.add("is-active");
      } else {
        btn.classList.remove("is-active");
      }
    }
  };

  global.WindowManager = WindowManager;
})(window);
