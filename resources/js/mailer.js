import $ from 'jquery';
import tinymce from 'tinymce/tinymce';

// TinyMCE core modules (GPL free self-hosted bundle via Vite)
import 'tinymce/models/dom/model';
import 'tinymce/themes/silver/theme';
import 'tinymce/icons/default/icons';
import 'tinymce/skins/ui/oxide/skin.min.css';
import contentUiCss from 'tinymce/skins/ui/oxide/content.min.css?inline';
import contentCss from 'tinymce/skins/content/default/content.min.css?inline';

// TinyMCE rich text plugins (explicitly excluding image & media attachment plugins)
import 'tinymce/plugins/advlist';
import 'tinymce/plugins/autolink';
import 'tinymce/plugins/charmap';
import 'tinymce/plugins/code';
import 'tinymce/plugins/fullscreen';
import 'tinymce/plugins/link';
import 'tinymce/plugins/lists';
import 'tinymce/plugins/preview';
import 'tinymce/plugins/searchreplace';
import 'tinymce/plugins/table';
import 'tinymce/plugins/visualblocks';
import 'tinymce/plugins/wordcount';

const EMAIL_REGEX = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+$/;

/**
 * Display a polished light-theme toast notification.
 */
function showToast(type, title, message) {
    const $container = $('#toast-container');
    if (!$container.length) return;

    const isSuccess = type === 'success';
    const isWarning = type === 'warning';

    let borderClass = 'border-rose-200 bg-white';
    let iconBgClass = 'bg-rose-100 text-rose-600';
    let titleClass = 'text-rose-900';
    let iconSvg = '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />';

    if (isSuccess) {
        borderClass = 'border-emerald-200 bg-white';
        iconBgClass = 'bg-emerald-100 text-emerald-600';
        titleClass = 'text-emerald-900';
        iconSvg = '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />';
    } else if (isWarning) {
        borderClass = 'border-amber-200 bg-white';
        iconBgClass = 'bg-amber-100 text-amber-600';
        titleClass = 'text-amber-900';
        iconSvg = '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />';
    }

    const $toast = $(`
        <div class="ruhee-toast pointer-events-auto w-full rounded-xl border ${borderClass} shadow-lg shadow-slate-900/10 p-4 flex items-start gap-3" role="status">
            <span class="shrink-0 w-8 h-8 rounded-lg ${iconBgClass} flex items-center justify-center mt-0.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">${iconSvg}</svg>
            </span>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold ${titleClass} toast-title"></p>
                <p class="text-xs text-slate-600 mt-0.5 break-words toast-message"></p>
            </div>
            <button type="button" class="toast-close shrink-0 text-slate-400 hover:text-slate-600 p-1 rounded-md transition-colors cursor-pointer" aria-label="Close notification">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    `);

    $toast.find('.toast-title').text(title);
    $toast.find('.toast-message').text(message);

    const dismiss = () => {
        $toast.addClass('is-leaving');
        setTimeout(() => $toast.remove(), 260);
    };

    $toast.find('.toast-close').on('click', dismiss);
    $container.append($toast);

    setTimeout(dismiss, isSuccess ? 5500 : 7500);
}

/**
 * Reusable Email Badge Input Controller for To and CC panels.
 * Converts comma- or space-delimited emails into removable badges with a cross icon.
 */
class EmailBadgeField {
    constructor({ panelSelector, listSelector, inputSelector, counterSelector, errorSelector, maxItems, badgeTone }) {
        this.$panel = $(panelSelector);
        this.$list = $(listSelector);
        this.$input = $(inputSelector);
        this.$counter = $(counterSelector);
        this.$error = $(errorSelector);
        this.maxItems = maxItems;
        this.badgeTone = badgeTone;
        this.emails = [];

        this.bindEvents();
        this.updateCounter();
    }

    bindEvents() {
        this.$panel.on('click', (e) => {
            if (!$(e.target).closest('.email-badge-remove').length) {
                this.$input.trigger('focus');
            }
        });

        this.$input.on('keydown', (e) => {
            const key = e.key;
            if (key === ',' || key === ' ' || key === 'Enter' || key === 'Tab') {
                const rawValue = this.$input.val().trim();
                if (rawValue !== '') {
                    e.preventDefault();
                    this.addFromString(rawValue);
                } else if (key === ',' || key === ' ') {
                    e.preventDefault();
                }
            } else if (key === 'Backspace' && this.$input.val() === '' && this.emails.length > 0) {
                this.removeAt(this.emails.length - 1);
            }
        });

        // Handle mobile keyboards or IME input where comma/space is inserted directly
        this.$input.on('input', () => {
            const val = this.$input.val();
            if (/[\s,]/.test(val)) {
                this.addFromString(val);
            }
        });

        this.$input.on('paste', (e) => {
            const pastedText = (e.originalEvent.clipboardData || window.clipboardData)?.getData('text') || '';
            if (/[\s,;]+/.test(pastedText)) {
                e.preventDefault();
                this.addFromString(pastedText.replace(/;/g, ','));
            }
        });

        this.$input.on('blur', () => {
            const rawValue = this.$input.val().trim();
            if (rawValue !== '') {
                this.addFromString(rawValue);
            }
        });
    }

    addFromString(raw) {
        const tokens = raw
            .split(/[\s,;]+/)
            .map((t) => t.trim().toLowerCase())
            .filter(Boolean);

        const rejected = [];
        let errorMessage = '';

        for (const token of tokens) {
            if (this.emails.length >= this.maxItems) {
                errorMessage = `Maximum of ${this.maxItems} recipients allowed.`;
                break;
            }

            if (!EMAIL_REGEX.test(token)) {
                rejected.push(token);
                errorMessage = `"${token}" is not a valid email address.`;
                continue;
            }

            if (this.emails.includes(token)) {
                errorMessage = `"${token}" has already been added.`;
                continue;
            }

            this.emails.push(token);
            this.renderBadge(token);
        }

        // Keep invalid leftover token in input so user can fix a typo immediately
        this.$input.val(rejected.join(' '));
        this.updateCounter();

        if (errorMessage) {
            this.setError(errorMessage);
        } else {
            this.clearError();
        }
    }

    renderBadge(email) {
        const toneClasses =
            this.badgeTone === 'indigo'
                ? 'bg-indigo-50 text-indigo-800 border-indigo-200/90 hover:border-indigo-300'
                : 'bg-sky-50 text-sky-800 border-sky-200/90 hover:border-sky-300';

        const removeBtnClasses =
            this.badgeTone === 'indigo'
                ? 'text-indigo-500 hover:bg-indigo-200/70 hover:text-indigo-900'
                : 'text-sky-500 hover:bg-sky-200/70 hover:text-sky-900';

        const $badge = $(`
            <span class="email-badge inline-flex items-center gap-1.5 pl-2.5 pr-1 py-1 rounded-full border text-xs font-medium transition-colors max-w-full ${toneClasses}">
                <span class="badge-email truncate max-w-[230px]"></span>
                <button type="button"
                    class="email-badge-remove shrink-0 w-4 h-4 rounded-full inline-flex items-center justify-center transition-colors cursor-pointer focus:outline-none ${removeBtnClasses}"
                    aria-label="Remove recipient">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </span>
        `);

        $badge.find('.badge-email').text(email);
        $badge.attr('data-email', email);
        $badge.find('.email-badge-remove').on('click', (e) => {
            e.stopPropagation();
            const idx = this.emails.indexOf(email);
            if (idx !== -1) {
                this.removeAt(idx);
            }
        });

        this.$list.append($badge);
    }

    removeAt(index) {
        const [removed] = this.emails.splice(index, 1);
        if (removed) {
            this.$list.find(`.email-badge[data-email="${CSS.escape(removed)}"]`).remove();
        }
        this.updateCounter();
        this.clearError();
        this.$input.trigger('focus');
    }

    commitPending() {
        const pending = this.$input.val().trim();
        if (pending !== '') {
            this.addFromString(pending);
        }
        return this.$input.val().trim() === '';
    }

    getValues() {
        return [...this.emails];
    }

    reset() {
        this.emails = [];
        this.$list.empty();
        this.$input.val('');
        this.updateCounter();
        this.clearError();
    }

    updateCounter() {
        this.$counter.text(`${this.emails.length} / ${this.maxItems}`);
        this.$counter.toggleClass('text-amber-600 font-semibold', this.emails.length >= this.maxItems);
        this.$counter.toggleClass('text-slate-500', this.emails.length < this.maxItems);
        this.$input.prop('disabled', this.emails.length >= this.maxItems);
        if (this.emails.length >= this.maxItems) {
            this.$input.attr('placeholder', `Limit reached (${this.maxItems} max)`);
        } else {
            this.$input.attr(
                'placeholder',
                this.badgeTone === 'indigo'
                    ? 'Type recipient email and press Space or Comma...'
                    : 'Type CC email and press Space or Comma...'
            );
        }
    }

    setError(message) {
        this.$error.text(message).removeClass('hidden');
        this.$panel.addClass('border-rose-400').removeClass('border-slate-300');
    }

    clearError() {
        this.$error.text('').addClass('hidden');
        this.$panel.removeClass('border-rose-400').addClass('border-slate-300');
    }
}

$(function () {
    const $form = $('#mailer-form');
    if (!$form.length) return;

    const sendUrl = $form.data('send-url');
    const maxTo = Number($form.data('max-to')) || 10;
    const maxCc = Number($form.data('max-cc')) || 10;
    const maxSubject = Number($form.data('max-subject')) || 200;

    // 1. Initialize To & CC Badge Fields
    const toField = new EmailBadgeField({
        panelSelector: '#to-badge-panel',
        listSelector: '#to-badges-list',
        inputSelector: '#to_email_input',
        counterSelector: '#to-counter',
        errorSelector: '#error-to_emails',
        maxItems: maxTo,
        badgeTone: 'indigo',
    });

    const ccField = new EmailBadgeField({
        panelSelector: '#cc-badge-panel',
        listSelector: '#cc-badges-list',
        inputSelector: '#cc_email_input',
        counterSelector: '#cc-counter',
        errorSelector: '#error-cc_emails',
        maxItems: maxCc,
        badgeTone: 'sky',
    });

    // 2. Password Visibility Toggle
    $('#toggle-password-btn').on('click', function () {
        const $pw = $('#mail_password');
        const isPassword = $pw.attr('type') === 'password';
        $pw.attr('type', isPassword ? 'text' : 'password');
        $('#eye-icon-open').toggleClass('hidden', isPassword);
        $('#eye-icon-closed').toggleClass('hidden', !isPassword);
        $(this).attr('aria-label', isPassword ? 'Hide password' : 'Show password');
    });

    // 3. Subject Live Character Counter (max 200)
    const $subject = $('#subject');
    const $subjectCounter = $('#subject-counter');

    function updateSubjectCounter() {
        const len = ($subject.val() || '').length;
        $subjectCounter.text(`${len} / ${maxSubject}`);
        $subjectCounter.toggleClass('text-amber-600 font-semibold', len >= maxSubject - 15);
        $subjectCounter.toggleClass('text-slate-500', len < maxSubject - 15);
    }

    $subject.on('input', () => {
        updateSubjectCounter();
        clearFieldError('subject');
    });
    updateSubjectCounter();

    $('#from_email').on('input', () => clearFieldError('from_email'));
    $('#mail_password').on('input', () => clearFieldError('mail_password'));

    // 4. Initialize TinyMCE (Free Open-Source GPL, Self-Hosted, No Image Attachments)
    let editorInstance = null;

    tinymce.init({
        selector: '#mail_content',
        license_key: 'gpl',
        skin: false,
        content_css: false,
        content_style: `
            ${contentUiCss}
            ${contentCss}
            body {
                font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                font-size: 14px;
                line-height: 1.65;
                color: #1e293b;
                padding: 12px 14px;
            }
            p { margin: 0 0 0.75em; }
            a { color: #4f46e5; }
        `,
        height: 290,
        min_height: 240,
        menubar: false,
        branding: false,
        promotion: false,
        statusbar: true,
        resize: true,
        elementpath: false,
        plugins: 'advlist autolink charmap code fullscreen link lists preview searchreplace table visualblocks wordcount',
        toolbar:
            'undo redo | blocks fontsize | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link table blockquote hr | removeformat code preview fullscreen',
        paste_data_images: false,
        images_file_types: '',
        invalid_elements: 'img,picture,source,script,iframe,object,embed,svg,video,audio',
        paste_preprocess: (_editor, args) => {
            if (/<img\b|data:image\//i.test(args.content)) {
                args.content = args.content.replace(/<img\b[^>]*>/gi, '');
                showToast('warning', 'Images Not Allowed', 'Image attachments and inline images are disabled for mail content.');
            }
        },
        setup: (editor) => {
            editorInstance = editor;

            editor.on('change keyup', () => {
                clearFieldError('content');
            });

            // Block dragging & dropping image or binary files into the editor
            editor.on('drop', (e) => {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    e.preventDefault();
                    e.stopPropagation();
                    showToast('warning', 'Attachments Disabled', 'Attaching or dropping image/files into mail content is not allowed.');
                }
            });
        },
    });

    // Helper: Field error display
    function setFieldError(field, message) {
        if (field === 'to_emails') {
            toField.setError(message);
            return;
        }
        if (field === 'cc_emails') {
            ccField.setError(message);
            return;
        }
        const $err = $(`#error-${field}`);
        if ($err.length) {
            $err.text(message).removeClass('hidden');
        }
        const $input = $(`#${field}`);
        if ($input.length) {
            $input.addClass('border-rose-400').removeClass('border-slate-300');
        }
    }

    function clearFieldError(field) {
        if (field === 'to_emails') {
            toField.clearError();
            return;
        }
        if (field === 'cc_emails') {
            ccField.clearError();
            return;
        }
        const $err = $(`#error-${field}`);
        if ($err.length) {
            $err.text('').addClass('hidden');
        }
        const $input = $(`#${field}`);
        if ($input.length) {
            $input.removeClass('border-rose-400').addClass('border-slate-300');
        }
    }

    function clearAllErrors() {
        ['from_email', 'mail_password', 'to_emails', 'cc_emails', 'subject', 'content'].forEach(clearFieldError);
    }

    function resetForm() {
        $form[0].reset();
        toField.reset();
        ccField.reset();
        updateSubjectCounter();
        clearAllErrors();

        if (editorInstance) {
            editorInstance.setContent('');
        } else {
            $('#mail_content').val('');
        }

        // Reset password visibility back to hidden
        $('#mail_password').attr('type', 'password');
        $('#eye-icon-open').removeClass('hidden');
        $('#eye-icon-closed').addClass('hidden');
    }

    let isSubmitting = false;

    function setLoadingState(isLoading) {
        isSubmitting = isLoading;

        const $btn = $('#send-mail-btn');
        const $resetBtn = $('#reset-mail-btn');

        $form.toggleClass('mailer-form-processing', isLoading);
        $form.attr('aria-busy', isLoading ? 'true' : 'false');
        $('#mailer-processing-bar').toggleClass('hidden', !isLoading);
        $('#mailer-processing-overlay').toggleClass('hidden', !isLoading);

        $btn.prop('disabled', isLoading);
        $resetBtn.prop('disabled', isLoading);
        $('#from_email, #mail_password, #toggle-password-btn, #subject').prop('disabled', isLoading);
        $form.find('.email-badge-remove').prop('disabled', isLoading);

        if (isLoading) {
            $('#to_email_input, #cc_email_input').prop('disabled', true);
        } else {
            toField.updateCounter();
            ccField.updateCounter();
        }

        if (editorInstance) {
            editorInstance.mode.set(isLoading ? 'readonly' : 'design');
            const editorBody = editorInstance.getBody();
            if (editorBody) {
                editorBody.style.backgroundColor = isLoading ? '#f1f5f9' : '#ffffff';
                editorBody.style.color = isLoading ? '#64748b' : '#1e293b';
            }
        } else {
            $('#mail_content').prop('disabled', isLoading);
        }

        $('#send-btn-icon').toggleClass('hidden', isLoading);
        $('#send-btn-spinner').toggleClass('hidden', !isLoading);
        $('#send-btn-label').text(isLoading ? 'Sending...' : 'Send Mail');
    }

    // 5. Reset Button Handler
    $('#reset-mail-btn').on('click', function () {
        if (isSubmitting) return;
        resetForm();
        showToast('success', 'Form Cleared', 'All composer fields have been reset.');
    });

    // 6. Form Submit via jQuery AJAX
    $form.on('submit', function (e) {
        e.preventDefault();
        if (isSubmitting) return;
        clearAllErrors();

        // Commit any un-badged email still typed inside To or CC inputs
        const toClean = toField.commitPending();
        const ccClean = ccField.commitPending();

        const fromEmail = ($('#from_email').val() || '').trim();
        const mailPassword = $('#mail_password').val() || '';
        const toEmails = toField.getValues();
        const ccEmails = ccField.getValues();
        const subject = ($subject.val() || '').trim();
        const htmlContent = editorInstance ? editorInstance.getContent() : ($('#mail_content').val() || '');
        const plainContent = editorInstance
            ? editorInstance.getContent({ format: 'text' }).trim()
            : htmlContent.replace(/<[^>]*>/g, '').trim();

        let hasErrors = false;

        if (!fromEmail || !EMAIL_REGEX.test(fromEmail)) {
            setFieldError('from_email', 'Please enter a valid Sender (From) email address.');
            hasErrors = true;
        }

        if (!mailPassword) {
            setFieldError('mail_password', 'Please enter your mailbox password.');
            hasErrors = true;
        }

        if (!toClean || toEmails.length === 0) {
            if (toEmails.length === 0 && toClean) {
                setFieldError('to_emails', 'Please add at least one valid recipient in the To field.');
            }
            hasErrors = true;
        }

        if (!ccClean) {
            hasErrors = true;
        }

        if (!subject) {
            setFieldError('subject', 'Subject is required.');
            hasErrors = true;
        } else if (subject.length > maxSubject) {
            setFieldError('subject', `Subject must not exceed ${maxSubject} characters.`);
            hasErrors = true;
        }

        if (!plainContent) {
            setFieldError('content', 'Mail content cannot be empty.');
            hasErrors = true;
        } else if (/<img\b|data:image\//i.test(htmlContent)) {
            setFieldError('content', 'Image files and inline images are not allowed.');
            hasErrors = true;
        }

        if (hasErrors) {
            showToast('error', 'Validation Error', 'Please review the highlighted fields and try again.');
            return;
        }

        setLoadingState(true);

        $.ajax({
            url: sendUrl,
            method: 'POST',
            dataType: 'json',
            contentType: 'application/json; charset=utf-8',
            data: JSON.stringify({
                from_email: fromEmail,
                mail_password: mailPassword,
                to_emails: toEmails,
                cc_emails: ccEmails,
                subject: subject,
                content: htmlContent,
            }),
            success: function (response) {
                setLoadingState(false);
                resetForm();
                showToast(
                    'success',
                    'Mail Sent Successfully',
                    response?.message || 'Your email has been sent and logged.'
                );
            },
            error: function (xhr) {
                const res = xhr.responseJSON || {};

                if (xhr.status === 422 && res.errors) {
                    Object.keys(res.errors).forEach((key) => {
                        const baseField = key.split('.')[0];
                        const firstError = Array.isArray(res.errors[key]) ? res.errors[key][0] : res.errors[key];
                        setFieldError(baseField, firstError);
                    });
                }

                const message =
                    res.message ||
                    (xhr.status === 419
                        ? 'Your session expired. Please refresh the page and try again.'
                        : xhr.status === 429
                            ? 'Too many requests. Please wait a moment before sending again.'
                            : 'An unexpected error occurred while sending the email.');

                showToast('error', 'Mail Delivery Failed', message);
            },
            complete: function () {
                setLoadingState(false);
            },
        });
    });
});
