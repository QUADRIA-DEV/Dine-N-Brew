import { enhanceBookingCalendar } from './calendar.js';
import { enhanceBookingPhone, localMobileDigits, validateBookingPhone } from './booking-phone.js';
import { showWebsiteFeedback } from './experience-feedback.js?v=feedback';

const requiredMessages = {
    full_name: 'Enter your full name.',
    email: 'Email address is required.',
    package_id: 'Choose a package or offer.',
    booking_purpose: 'Enter the purpose of your gathering.',
    guest_count: 'Enter the number of guests.',
    preferred_date: 'Select your preferred date.',
    preferred_time: 'Select an hour and minute for your preferred time.',
};

const invalidNameCharacters = /[^\p{L}\p{M} .'’-]/gu;
const nameCharacterMessage = 'Use letters, spaces, hyphens, apostrophes, and periods in your name.';
const namePeriodMessage = 'Use one period only after a title, middle initial, or suffix.';
const unsupportedEmailCharacters = /[^a-z0-9._+%@-]/i;
const nativeEmailInput = document.createElement('input');
nativeEmailInput.type = 'email';

const bookingForm = document.querySelector('#booking-form');
if (bookingForm && !bookingForm.hidden) enhanceBookingForm(bookingForm);

function enhanceBookingForm(form) {
    const feedback = document.querySelector('#booking-feedback');
    const progress = document.querySelector('#booking-progress');
    const submitButton = form.querySelector('#booking-submit');
    if (!feedback || !progress || !submitButton || typeof fetch !== 'function') return;

    const fields = new Map();
    for (const input of form.querySelectorAll('input[name]:not([type="hidden"]), select[name], textarea[name]')) {
        const error = document.getElementById(input.name + '-error');
        if (!error || !form.contains(error)) return;
        fields.set(input.name, { input, error, target: input, focusTarget: input });
    }

    const dateField = fields.get('preferred_date');
    const timeField = fields.get('preferred_time');
    const nameInput = fields.get('full_name')?.input;
    const phoneField = fields.get('contact_number');
    const emailField = fields.get('email');
    const packageInput = fields.get('package_id')?.input;
    const purposeInput = fields.get('booking_purpose')?.input;
    const purposeRequired = form.querySelector('#purpose-required');
    const purposeLabelNote = form.querySelector('#purpose-label-note');
    const purposeNote = form.querySelector('#purpose-note');
    const packageDescription = form.querySelector('#package-description');
    const packagePreviews = form.querySelectorAll('[data-package-preview]');
    if (!nameInput || !phoneField || !dateField || !timeField || !packageInput || !purposeInput || !purposeRequired || !purposeLabelNote || !purposeNote || !packageDescription) return;

    enhanceNameInput(nameInput);
    if (emailField) enhanceEmailInput(emailField.input);
    enhanceBookingPhone(phoneField.input, message => {
        if (message) setFieldError(phoneField, message);
        else refreshField(phoneField.input);
    });

    const dateWidget = enhanceBookingCalendar(form);
    const timeWidget = enhanceTimePicker(form, timeField.input);
    for (const [field, widget] of [[dateField, dateWidget], [timeField, timeWidget]]) {
        if (!widget) continue;
        field.input.classList.remove('is-invalid');
        field.input.removeAttribute('aria-invalid');
        Object.assign(field, widget);
        setFieldError(field, field.error.textContent);
    }

    const fieldsets = [...form.querySelectorAll('fieldset:not(:disabled)')];
    const submitLabel = submitButton.textContent;
    let submitting = false;
    let purposeFromPackage = false;
    let hasFieldErrors = false;

    function updatePackage() {
        const option = packageInput.selectedOptions[0];
        const purpose = option?.dataset.purpose || '';
        const needsPurpose = Boolean(packageInput.value) && !purpose;
        purposeInput.required = needsPurpose;
        purposeInput.readOnly = Boolean(purpose);
        if (purpose || purposeFromPackage) purposeInput.value = purpose;
        purposeFromPackage = Boolean(purpose);
        purposeRequired.hidden = !needsPurpose;
        purposeLabelNote.textContent = purpose ? '(included in package)' : needsPurpose ? '' : '(if not included in package)';
        purposeNote.textContent = purpose ? 'Purpose included in your selected package.' :
            'Enter a purpose if your package does not include one.';
        packageDescription.textContent = option?.dataset.description || '';
        for (const preview of packagePreviews) {
            preview.hidden = preview.dataset.packagePreview !== packageInput.value;
        }
    }

    function showFeedback(kind, message, id) {
        feedback.className = kind ? 'alert alert-' + kind : '';
        feedback.replaceChildren();
        hasFieldErrors = false;
        if (id) {
            const title = document.createElement('h2');
            title.textContent = 'Request submitted';
            feedback.append(title);
        }
        if (message) {
            const body = document.createElement('p');
            body.textContent = message;
            feedback.append(body);
        }
        if (id) {
            const reference = document.createElement('p');
            reference.textContent = 'Status: Pending · Request #' + id;
            feedback.append(reference);
        }
    }

    function showSubmissionError(message, firstInvalid) {
        showFeedback('danger', message);
        hasFieldErrors = Boolean(firstInvalid);
        (firstInvalid?.focusTarget ?? feedback).focus();
    }

    function refreshField(input) {
        const field = fields.get(input.name);
        if (!field?.target.classList.contains('is-invalid')) return;
        setFieldError(field, validationMessage(input));
        if (hasFieldErrors && ![...fields.values()].some(({ target }) => target.classList.contains('is-invalid'))) {
            showFeedback();
        }
    }

    function showFieldErrors(messageFor) {
        let firstInvalid;
        for (const field of fields.values()) {
            const message = messageFor(field.input);
            setFieldError(field, message);
            if (message && !firstInvalid) firstInvalid = field;
        }
        return firstInvalid;
    }

    function setSubmitting(active) {
        submitting = active;
        submitButton.disabled = active;
        submitButton.textContent = active ? 'SENDING REQUEST…' : submitLabel;
        fieldsets.forEach(fieldset => { fieldset.disabled = active; });
        progress.textContent = active ? 'Sending your booking request.' : '';
        if (active) form.setAttribute('aria-busy', 'true');
        else form.removeAttribute('aria-busy');
    }

    updatePackage();
    packageInput.addEventListener('change', () => {
        updatePackage();
        refreshField(packageInput);
        refreshField(purposeInput);
    });
    form.addEventListener('input', event => {
        if (event.target.name !== 'package_id' && event.target !== phoneField.input) refreshField(event.target);
    });
    emailField?.input.addEventListener('blur', () => {
        emailField.input.value = emailField.input.value.trim();
        setFieldError(emailField, validationMessage(emailField.input));
    });

    // Only the enhanced form handles submission. The widgets update the native fields.
    form.addEventListener('submit', async event => {
        if (event.defaultPrevented) return;
        event.preventDefault();
        if (submitting || submitButton.disabled || form.hidden) return;

        nameInput.value = capitalizeName(nameInput.value.replace(/^ +| +$/g, ''));
        if (emailField) emailField.input.value = emailField.input.value.trim();
        const invalid = showFieldErrors(validationMessage);
        if (invalid) {
            showSubmissionError('Check the highlighted fields and try again.', invalid);
            return;
        }

        const payload = new FormData(form);
        payload.set('contact_number', '+63' + localMobileDigits(phoneField.input.value));
        showFeedback();
        setSubmitting(true);

        let response;
        let result;
        try {
            response = await fetch('api/submit_booking.php', {
                method: 'POST',
                body: payload,
                headers: { Accept: 'application/json' },
            });
            result = await response.json();
        } catch {
            showSubmissionError('We couldn’t verify that your request was saved. Your details are still here. Try submitting again.');
            return;
        } finally {
            setSubmitting(false);
        }

        if (response.ok && result?.id) {
            form.hidden = true;
            showFeedback('success', 'Our team will review your preferred schedule and contact you.', result.id);
            showWebsiteFeedback(result.feedback_token);
            feedback.focus();
            return;
        }

        const invalidResponse = showFieldErrors(input => {
            const message = result?.errors?.[input.name];
            return typeof message === 'string' ? message : '';
        });
        const message = typeof result?.message === 'string' ? result.message :
            'We couldn’t save your request. Your details are still here. Please try again.';
        showSubmissionError(message, invalidResponse);
    });

    form.noValidate = true;
}

function setFieldError({ error, target, describedControls = [] }, message) {
    for (const control of [target, ...describedControls]) {
        control.classList.toggle('is-invalid', Boolean(message));
        if (message) control.setAttribute('aria-invalid', 'true');
        else control.removeAttribute('aria-invalid');
    }
    error.textContent = message;
}

function capitalizeName(value) {
    const formatted = value.replace(/\p{L}[\p{L}\p{M}]*/gu, word =>
        word.toLowerCase().replace(/^\p{L}/u, letter => letter.toUpperCase()));
    return formatted.replace(/(\p{L}\.? +)(i{1,3}|iv|vi{0,3}|ix|x)(\.? *)$/iu,
        (_, name, suffix, ending) => name + suffix.toUpperCase() + ending);
}

function hasInvalidNamePeriods(value, complete = false) {
    if (!value.includes('.')) return false;

    const words = value.trim().split(/ +/);
    const isNameWord = word => !word.includes('.') && /\p{L}/u.test(word);
    const firstName = words.findIndex(isNameWord);
    return words.some((word, index) => {
        if (!word.includes('.')) return false;
        if (index === 0 && /^(?:dr|mr|mrs|ms|mx|prof|rev)\.$/i.test(word)) return complete && firstName === -1;
        if (firstName === -1 || index <= firstName) return true;
        if (/^(?:jr|sr)\.$/i.test(word)) return index !== words.length - 1;
        if (!/^\p{L}\p{M}*\.$/u.test(word)) return true;
        return complete && !words.slice(index + 1).some(isNameWord);
    });
}

function enhanceNameInput(input) {
    const notice = document.createElement('p');
    notice.id = 'full-name-input-notice';
    notice.className = 'form-text visually-hidden';
    notice.setAttribute('role', 'status');
    input.insertAdjacentElement('afterend', notice);
    input.setAttribute('aria-describedby', input.getAttribute('aria-describedby') + ' ' + notice.id);

    let previous;
    let composing = false;

    function rememberEdit() {
        previous = {
            value: input.value,
            start: input.selectionStart,
            end: input.selectionEnd,
            direction: input.selectionDirection,
        };
    }

    function showNotice(message = '') {
        notice.classList.toggle('visually-hidden', !message);
        notice.textContent = message;
    }

    const spaceNamePeriods = value => value.replace(/\.(?=[^ .])/g, '. ');

    function invalidPeriodEdit(value, event, text, following) {
        const isPaste = event.type === 'paste' || event.inputType === 'insertFromPaste';
        return (text === '.' && Boolean(following) && following !== ' ') ||
            value.includes('..') || hasInvalidNamePeriods(isPaste ? value : spaceNamePeriods(value));
    }

    function blockInvalidEdit(event, text) {
        if (!event.cancelable || !text) return;
        const next = input.value.slice(0, input.selectionStart) + text + input.value.slice(input.selectionEnd);
        const message = text.match(invalidNameCharacters) ? nameCharacterMessage
            : invalidPeriodEdit(next, event, text, input.value[input.selectionEnd]) ? namePeriodMessage : '';
        if (!message) return;
        event.preventDefault();
        showNotice(message);
    }

    function checkEdit(event) {
        const value = input.value;
        if (value === previous.value) return;
        const invalid = value.match(invalidNameCharacters);
        const invalidCharacters = invalid && invalid.length >= (previous.value.match(invalidNameCharacters)?.length ?? 0);
        const deleting = event.inputType?.startsWith('delete');
        const invalidPeriods = !deleting && invalidPeriodEdit(value, event, event.data, previous.value[previous.end]);
        if (invalidCharacters || invalidPeriods) {
            input.value = previous.value;
            input.setSelectionRange(previous.start, previous.end, previous.direction);
            showNotice(invalidCharacters ? nameCharacterMessage : namePeriodMessage);
            return;
        }

        const formatEdit = text => capitalizeName(deleting ? text : spaceNamePeriods(text));
        const formatted = formatEdit(value);
        if (formatted !== value) {
            const positionAfterFormatting = position => {
                const insertedSpace = !deleting && value[position - 1] === '.' && /[^ .]/.test(value[position] ?? '');
                return formatEdit(value.slice(0, position)).length + (insertedSpace ? 1 : 0);
            };
            const start = positionAfterFormatting(input.selectionStart);
            const end = positionAfterFormatting(input.selectionEnd);
            const direction = input.selectionDirection;
            input.value = formatted;
            input.setSelectionRange(start, end, direction);
        }
        rememberEdit();
        showNotice(hasInvalidNamePeriods(formatted) ? namePeriodMessage : '');
    }

    rememberEdit();
    input.addEventListener('paste', event => blockInvalidEdit(event, event.clipboardData?.getData('text/plain')));
    input.addEventListener('beforeinput', event => {
        if (composing || event.isComposing) return;
        rememberEdit();
        blockInvalidEdit(event, event.data ?? event.dataTransfer?.getData('text/plain'));
    });
    input.addEventListener('input', event => {
        if (!composing && !event.isComposing) checkEdit(event);
    });
    input.addEventListener('compositionstart', () => {
        rememberEdit();
        composing = true;
    });
    input.addEventListener('compositionend', event => {
        composing = false;
        checkEdit(event);
    });
}

function hasInvalidEmailEdit(value) {
    return unsupportedEmailCharacters.test(value) || value.startsWith('.') ||
        value.includes('..') || value.includes('.@') || value.indexOf('@') !== value.lastIndexOf('@');
}

function enhanceEmailInput(input) {
    // Email inputs do not expose selection offsets for checking replacements.
    input.type = 'text';
    input.inputMode = 'email';

    let previous = [input.value, input.selectionStart, input.selectionEnd, input.selectionDirection];
    const rememberEdit = () => {
        previous = [input.value, input.selectionStart, input.selectionEnd, input.selectionDirection];
    };
    const checkInsertion = (event, text) => {
        const next = input.value.slice(0, input.selectionStart) + text + input.value.slice(input.selectionEnd);
        if (hasInvalidEmailEdit(next) || next.length > input.maxLength) event.preventDefault();
    };
    const checkInput = () => {
        if (hasInvalidEmailEdit(input.value) || input.value.length > input.maxLength) {
            const [value, start, end, direction] = previous;
            input.value = value;
            input.setSelectionRange(start, end, direction);
        }
        rememberEdit();
    };

    input.addEventListener('paste', event => {
        const text = event.clipboardData?.getData('text/plain');
        if (text) checkInsertion(event, text);
    });
    input.addEventListener('beforeinput', event => {
        if (event.isComposing) return;
        rememberEdit();
        if (event.cancelable && event.inputType === 'insertText' && event.data) checkInsertion(event, event.data);
    });
    input.addEventListener('input', event => {
        if (event.isComposing) return;
        if (event.inputType.startsWith('delete') || event.inputType.startsWith('history')) rememberEdit();
        else checkInput();
    });
    input.addEventListener('compositionstart', rememberEdit);
    input.addEventListener('compositionend', checkInput);
}

function validationMessage(input) {
    const value = input.value.trim();
    const validity = input.validity;

    if (input.name === 'preferred_date') {
        if (validity.badInput) return 'Enter a valid date.';
        if (validity.rangeUnderflow) return 'Choose today or a future date.';
        if (validity.rangeOverflow) return 'Choose a date no later than December 31, 9999.';
    }
    if (input.name === 'guest_count') {
        if (validity.badInput || validity.rangeUnderflow || validity.stepMismatch) return 'Enter a positive whole number of guests.';
        if (validity.rangeOverflow) return 'Enter a guest count of ' + Number(input.max).toLocaleString('en-PH') + ' or fewer.';
    }
    if (input.name === 'contact_number') return validateBookingPhone(value);
    if (input.required && !value) return requiredMessages[input.name] ?? 'Complete this field.';
    if (input.name === 'full_name') {
        if (/\p{N}/u.test(value)) return 'Please enter a valid name. Numbers are not allowed.';
        if (value.match(invalidNameCharacters) || !/\p{L}/u.test(value)) return nameCharacterMessage;
        if (hasInvalidNamePeriods(value, true)) return namePeriodMessage;
        if (value.length < 2) return 'Enter at least two characters for your name.';
        if (value.length > input.maxLength) return 'Use ' + input.maxLength + ' characters or fewer.';
    }
    if (input.name === 'email') {
        const [local, domain] = value.split('@');
        const publicDomainEnding = /\.(?:[a-z]{2,63}|xn--[a-z0-9-]{1,59})$/i;
        nativeEmailInput.value = value;
        if (nativeEmailInput.validity.typeMismatch || hasInvalidEmailEdit(value) ||
            !domain || !publicDomainEnding.test(domain) || local.length > 64 || value.length > input.maxLength) {
            return 'Please enter a valid email address.';
        }
    }
    if (validity.tooLong) return 'Use ' + input.maxLength + ' characters or fewer.';
    return validity.valid ? '' : 'Enter a valid value for this field.';
}

function enhanceTimePicker(form, input) {
    const picker = form.querySelector('#schedule-time');
    const hourInput = picker?.querySelector('#schedule-hour');
    const minuteInput = picker?.querySelector('#schedule-minute');
    const periodInput = picker?.querySelector('#schedule-period');
    const label = input.labels?.[0];
    if (!hourInput || !minuteInput || !periodInput || !label) return null;

    if (input.value) {
        const [hour, minute] = input.value.split(':');
        hourInput.value = String(Number(hour) % 12 || 12).padStart(2, '0');
        minuteInput.value = minute;
        periodInput.value = Number(hour) >= 12 ? 'PM' : 'AM';
    }

    picker.addEventListener('change', () => {
        const hour = Number(hourInput.value) % 12 + (periodInput.value === 'PM' ? 12 : 0);
        input.value = hourInput.value && minuteInput.value ? String(hour).padStart(2, '0') + ':' + minuteInput.value : '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });

    label.hidden = true;
    input.hidden = true;
    hourInput.required = minuteInput.required = true;
    picker.hidden = false;
    return { target: picker, focusTarget: hourInput, describedControls: [hourInput, minuteInput, periodInput] };
}
