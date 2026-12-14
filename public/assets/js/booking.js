import { enhanceBookingCalendar } from './calendar.js';
import { showWebsiteFeedback } from './experience-feedback.js?v=feedback';

const requiredMessages = {
    full_name: 'Enter your full name.',
    contact_number: 'Enter your Philippine mobile number.',
    email: 'Email address is required to submit a booking request.',
    package_id: 'Choose a package or offer.',
    booking_purpose: 'Enter the purpose of your gathering.',
    guest_count: 'Enter the number of guests.',
    preferred_date: 'Select your preferred date.',
    preferred_time: 'Select an hour and minute for your preferred time.',
};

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
    const packageInput = fields.get('package_id')?.input;
    const purposeInput = fields.get('booking_purpose')?.input;
    const purposeRequired = form.querySelector('#purpose-required');
    const purposeLabelNote = form.querySelector('#purpose-label-note');
    const purposeNote = form.querySelector('#purpose-note');
    const packageDescription = form.querySelector('#package-description');
    if (!dateField || !timeField || !packageInput || !purposeInput || !purposeRequired || !purposeLabelNote || !purposeNote || !packageDescription) return;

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
        if (event.target.name !== 'package_id') refreshField(event.target);
    });

    // Only the enhanced form handles submission. The widgets update the native fields.
    form.addEventListener('submit', async event => {
        if (event.defaultPrevented) return;
        event.preventDefault();
        if (submitting || submitButton.disabled || form.hidden) return;

        const invalid = showFieldErrors(validationMessage);
        if (invalid) {
            showSubmissionError('Check the highlighted fields and try again.', invalid);
            return;
        }

        const payload = new FormData(form);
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

function setFieldError({ error, target }, message) {
    target.classList.toggle('is-invalid', Boolean(message));
    if (message) target.setAttribute('aria-invalid', 'true');
    else target.removeAttribute('aria-invalid');
    error.textContent = message;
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
    if (input.required && !value) return requiredMessages[input.name] ?? 'Complete this field.';
    if (input.name === 'full_name' && value.length < 2) return 'Enter at least two characters for your name.';
    if (input.name === 'contact_number' && !/^(?:09\d{9}|\+639\d{9}|639\d{9})$/.test(value.replace(/[\s().-]/g, ''))) {
        return 'Enter a Philippine mobile number such as 0917 123 4567.';
    }
    if (input.name === 'email' && validity.typeMismatch) return 'Please enter a valid email address.';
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
    return { target: picker, focusTarget: hourInput };
}
