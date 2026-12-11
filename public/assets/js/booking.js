const bookingForm = document.querySelector('#booking-form');

if (bookingForm) {
    const packageSelect = document.querySelector('#package_id');
    const purposeInput = document.querySelector('#booking_purpose');
    const phoneInput = document.querySelector('#contact_number');
    const submitButton = document.querySelector('#booking-submit');
    const feedback = document.querySelector('#booking-feedback');
    let submitting = false;

    function updatePackage() {
        const option = packageSelect.selectedOptions[0];
        const purpose = option?.dataset.purpose || '';
        purposeInput.required = !purpose;
        document.querySelector('label[for="booking_purpose"]').textContent = purpose ? 'Purpose of gathering (included in package)' : 'Purpose of gathering *';
        purposeInput.readOnly = Boolean(purpose);
        if (purpose || purposeInput.dataset.fromPackage === 'true') purposeInput.value = purpose;
        purposeInput.dataset.fromPackage = String(Boolean(purpose));
        document.querySelector('#package-description').textContent = option?.dataset.description || '';
        document.querySelector('#purpose-note').textContent = purpose ? 'Purpose included in your selected package.' : 'Please enter the purpose of your gathering.';
    }

    function validatePhone() {
        const value = phoneInput.value.replace(/[\s().-]/g, '');
        phoneInput.setCustomValidity(/^(?:09\d{9}|\+639\d{9}|639\d{9})$/.test(value) ? '' : 'Enter a Philippine mobile number, such as 0917 123 4567.');
    }

    function showFeedback(message, success = false, id = null) {
        feedback.className = `alert ${success ? 'alert-success' : 'alert-danger'}`;
        feedback.replaceChildren();
        const text = document.createElement('p');
        text.textContent = message;
        feedback.append(text);
        if (id) {
            const status = document.createElement('p');
            status.textContent = `Status: Pending · Request #${id}`;
            feedback.append(status);
        }
        feedback.focus();
    }

    packageSelect.addEventListener('change', updatePackage);
    phoneInput.addEventListener('input', validatePhone);
    updatePackage();
    phoneInput.addEventListener('blur', validatePhone);
    bookingForm.addEventListener('input', (event) => {
        event.target.classList.remove('is-invalid');
        event.target.removeAttribute('aria-invalid');
    });
    bookingForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submitting || submitButton.disabled) return;
        validatePhone();
        if (!bookingForm.reportValidity()) return;
        submitting = true;
        submitButton.disabled = true;
        submitButton.textContent = 'SUBMITTING…';
        bookingForm.setAttribute('aria-busy', 'true');
        bookingForm.querySelectorAll('.is-invalid').forEach(field => { field.classList.remove('is-invalid'); field.removeAttribute('aria-invalid'); });
        try {
            const response = await fetch('api/submit_booking.php', { method: 'POST', body: new FormData(bookingForm), headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok || !result.id) {
                for (const [name, message] of Object.entries(result.errors || {})) {
                    const field = bookingForm.elements.namedItem(name);
                    if (!field) continue;
                    field.classList.add('is-invalid');
                    field.setAttribute('aria-invalid', 'true');
                    document.getElementById(`${name}-error`).textContent = message;
                }
                showFeedback(result.message || 'We could not save your request. Please try again.');
                bookingForm.querySelector('.is-invalid')?.focus();
            } else {
                showFeedback('Your booking request has been submitted! Our team will review your details and contact you for confirmation.', true, result.id);
                bookingForm.hidden = true;
            }
        } catch {
            showFeedback('We could not save your request. Your details are still here. Check your connection and try again, or call 0956 018 7724.');
        } finally {
            submitting = false;
            submitButton.disabled = false;
            submitButton.textContent = 'SUBMIT BOOKING REQUEST';
            bookingForm.removeAttribute('aria-busy');
        }
    });
}
