// profileDraft.js
// Auto-save profile form drafts to localStorage and sync to windows
(function () {
    const DRAFT_PREFIX = 'dbos-draft:';

    // Fields to auto-save
    const DRAFT_FIELDS = [
        'about_me',
        'projects',
        'contact_email',
        'contact_phone',
        'contact_extra',
        'instagram_url',
        'github_url',
        'linkedin_url'
    ];

    function getDraftKey(fieldName) {
        return DRAFT_PREFIX + fieldName;
    }

    function saveDraft(fieldName, value) {
        localStorage.setItem(getDraftKey(fieldName), value);
    }

    function loadDraft(fieldName) {
        return localStorage.getItem(getDraftKey(fieldName));
    }

    function clearDraft(fieldName) {
        localStorage.removeItem(getDraftKey(fieldName));
    }

    function clearAllDrafts() {
        DRAFT_FIELDS.forEach(field => clearDraft(field));
    }

    // Get value: prefer draft, fallback to server value from window
    function getDisplayValue(fieldName, serverValue) {
        const draft = loadDraft(fieldName);
        if (draft && draft.trim() !== '') {
            return { value: draft, isDraft: true };
        }
        return { value: serverValue || '', isDraft: false };
    }

    function init() {
        // Find the settings form
        const form = document.querySelector('.settings-form');
        if (form) {
            initForm(form);
        }

        // Update all windows with draft content
        updateAllWindows();
    }

    function initForm(form) {
        // Load drafts and attach listeners to each field
        DRAFT_FIELDS.forEach(fieldName => {
            const field = form.querySelector(`[name="${fieldName}"]`);
            if (!field) return;

            // Load saved draft if it exists
            const draft = loadDraft(fieldName);
            const serverValue = field.value || '';

            // Restore draft if different from server value
            if (draft && draft !== serverValue && draft.trim() !== '') {
                field.value = draft;
                field.style.borderColor = '#f0ad4e';
                field.title = 'Draft restored - remember to save!';
            }

            // Auto-save on input and update windows
            field.addEventListener('input', () => {
                saveDraft(fieldName, field.value);
                updateAllWindows();
            });
        });

        // Clear drafts on successful form submit
        form.addEventListener('submit', () => {
            clearAllDrafts();
        });
    }

    function updateAllWindows() {
        updateAboutMeWindow();
        updateProjectsWindow();
        updateContactWindow();
    }

    function updateAboutMeWindow() {
        const aboutWindow = document.getElementById('win-about');
        if (!aboutWindow) return;

        const windowBody = aboutWindow.querySelector('.window-body');
        if (!windowBody) return;

        const draft = loadDraft('about_me');
        const currentText = windowBody.textContent.trim();
        const isDefault = currentText.includes('No About content yet');

        if (draft && draft.trim() !== '') {
            const draftLabel = '<br><br><em style="color:#888;font-size:0.8em;">(Draft - not saved yet)</em>';
            windowBody.innerHTML = draft.replace(/\n/g, '<br>') + draftLabel;
        } else if (isDefault) {
            // Keep default message
        }
    }

    function updateProjectsWindow() {
        const projectsWindow = document.getElementById('win-projects');
        if (!projectsWindow) return;

        const windowBody = projectsWindow.querySelector('.window-body');
        if (!windowBody) return;

        const draft = loadDraft('projects');
        const currentText = windowBody.textContent.trim();
        const isDefault = currentText.includes('No projects added yet');

        if (draft && draft.trim() !== '') {
            const draftLabel = '<br><br><em style="color:#888;font-size:0.8em;">(Draft - not saved yet)</em>';
            windowBody.innerHTML = draft.replace(/\n/g, '<br>') + draftLabel;
        } else if (isDefault) {
            // Keep default message
        }
    }

    function updateContactWindow() {
        const contactWindow = document.getElementById('win-contact');
        if (!contactWindow) return;

        const windowBody = contactWindow.querySelector('.window-body');
        if (!windowBody) return;

        const emailDraft = loadDraft('contact_email');
        const phoneDraft = loadDraft('contact_phone');
        const extraDraft = loadDraft('contact_extra');

        // Check if any drafts exist
        const hasDrafts = (emailDraft && emailDraft.trim()) ||
            (phoneDraft && phoneDraft.trim()) ||
            (extraDraft && extraDraft.trim());

        if (hasDrafts) {
            let html = '';

            // Email
            const emailValue = (emailDraft && emailDraft.trim()) ? emailDraft : 'not set';
            html += `<p><strong>Email:</strong> ${escapeHtml(emailValue)}</p>`;

            // Phone
            const phoneValue = (phoneDraft && phoneDraft.trim()) ? phoneDraft : 'not set';
            html += `<p><strong>Phone:</strong> ${escapeHtml(phoneValue)}</p>`;

            // Extra
            if (extraDraft && extraDraft.trim()) {
                html += `<p>${escapeHtml(extraDraft).replace(/\n/g, '<br>')}</p>`;
            }

            html += '<p><em style="color:#888;font-size:0.8em;">(Draft - not saved yet)</em></p>';

            windowBody.innerHTML = html;
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
