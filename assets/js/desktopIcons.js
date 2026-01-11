// desktopIcons.js
// Drag & drop for desktop icons with localStorage persistence
(function () {
    const STORAGE_PREFIX = 'dbos-icon-pos:';
    const DRAG_THRESHOLD = 6; // pixels before drag starts

    let dragState = {
        active: false,
        icon: null,
        startX: 0,
        startY: 0,
        offsetX: 0,
        offsetY: 0,
        pending: false // tracks if we're waiting to see if it's a drag
    };

    function getIconId(icon) {
        // Use data-icon-id, data-window, or fallback to index
        return icon.dataset.iconId || icon.dataset.window || icon.id ||
            Array.from(icon.parentElement.children).indexOf(icon).toString();
    }

    function savePosition(icon) {
        const id = getIconId(icon);
        const pos = { left: icon.style.left, top: icon.style.top };
        localStorage.setItem(STORAGE_PREFIX + id, JSON.stringify(pos));
    }

    function loadPosition(icon) {
        const id = getIconId(icon);
        const saved = localStorage.getItem(STORAGE_PREFIX + id);
        if (saved) {
            try {
                const pos = JSON.parse(saved);
                if (pos.left) icon.style.left = pos.left;
                if (pos.top) icon.style.top = pos.top;
                return true;
            } catch (e) {
                console.warn('Failed to parse icon position:', e);
            }
        }
        return false;
    }

    function setDefaultPositions(icons) {
        const startX = 20;
        const startY = 20;
        const iconHeight = 90;
        const maxY = window.innerHeight - 100;

        let x = startX;
        let y = startY;

        icons.forEach((icon) => {
            if (!loadPosition(icon)) {
                icon.style.left = x + 'px';
                icon.style.top = y + 'px';
            }
            y += iconHeight;
            if (y > maxY) {
                y = startY;
                x += 100;
            }
        });
    }

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function initDrag() {
        const desktop = document.getElementById('desktop');
        const iconsContainer = document.getElementById('desktop-icons');
        if (!desktop || !iconsContainer) return;

        const icons = Array.from(iconsContainer.querySelectorAll('.desktop-icon'));
        if (!icons.length) return;

        setDefaultPositions(icons);

        icons.forEach((icon) => {
            icon.addEventListener('mousedown', (e) => {
                // Only left click
                if (e.button !== 0) return;

                // Check if clicking on a link - let it handle normally
                const link = e.target.closest('a');
                if (link) {
                    // Don't interfere with links at all
                    return;
                }

                const rect = icon.getBoundingClientRect();

                dragState.icon = icon;
                dragState.startX = e.clientX;
                dragState.startY = e.clientY;
                dragState.offsetX = e.clientX - rect.left;
                dragState.offsetY = e.clientY - rect.top;
                dragState.pending = true;
                dragState.active = false;

                // Don't preventDefault here - allow clicks to work normally
            });
        });

        document.addEventListener('mousemove', (e) => {
            if (!dragState.icon || !dragState.pending) return;

            const dx = e.clientX - dragState.startX;
            const dy = e.clientY - dragState.startY;
            const distance = Math.sqrt(dx * dx + dy * dy);

            // Only start drag after threshold is exceeded
            if (!dragState.active && distance >= DRAG_THRESHOLD) {
                dragState.active = true;
                dragState.pending = false;
                dragState.icon.classList.add('is-dragging');

                // Now prevent text selection during drag
                e.preventDefault();
            }

            if (!dragState.active) return;

            e.preventDefault();

            const desktopRect = desktop.getBoundingClientRect();
            const iconWidth = dragState.icon.offsetWidth;
            const iconHeight = dragState.icon.offsetHeight;

            let newX = e.clientX - dragState.offsetX - desktopRect.left;
            let newY = e.clientY - dragState.offsetY - desktopRect.top;

            newX = clamp(newX, 0, desktopRect.width - iconWidth);
            newY = clamp(newY, 0, desktopRect.height - iconHeight - 40);

            dragState.icon.style.left = newX + 'px';
            dragState.icon.style.top = newY + 'px';
        });

        document.addEventListener('mouseup', () => {
            if (dragState.icon) {
                dragState.icon.classList.remove('is-dragging');

                if (dragState.active) {
                    savePosition(dragState.icon);
                }
            }

            dragState.active = false;
            dragState.pending = false;
            dragState.icon = null;
        });

        // Prevent drag from triggering clicks after movement
        icons.forEach((icon) => {
            icon.addEventListener('click', (e) => {
                // If we just finished dragging, prevent the click
                if (dragState.active) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }, true); // capture phase
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDrag);
    } else {
        initDrag();
    }
})();
