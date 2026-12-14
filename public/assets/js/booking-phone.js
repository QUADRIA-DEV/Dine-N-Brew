const invalidMobileMessage = 'Please enter a valid 10-digit Philippine mobile number.';

function stripPhoneSeparators(value) {
    return value.replace(/[\s().-]/g, '');
}

function digitCount(value) {
    return value.replace(/\D/g, '').length;
}

function editableMobileDigits(value) {
    const digits = value.replace(/ /g, '');
    return /^0?\d{0,10}$/.test(digits) ? localMobileDigits(digits) : null;
}

export function localMobileDigits(value) {
    const number = stripPhoneSeparators(value);
    if (/^\+63\d*$/.test(number)) return number.slice(3);
    if (!/^\d*$/.test(number)) return null;
    if (number.length > 10 && number.startsWith('63')) return number.slice(2);
    return number.startsWith('0') ? number.slice(1) : number;
}

function phoneEditError(digits) {
    if (digits === null || (digits && !digits.startsWith('9')) || digits.length > 10) return invalidMobileMessage;
    return '';
}

export function validateBookingPhone(value) {
    const digits = localMobileDigits(value);
    return phoneEditError(digits) || (digits.length !== 10 ? invalidMobileMessage : '');
}

function formatMobileNumber(digits) {
    return [digits.slice(0, 3), digits.slice(3, 6), digits.slice(6)].filter(Boolean).join(' ');
}

function caretAfterDigits(formatted, count) {
    if (count <= 0) return 0;
    if (count <= 3) return count;
    return Math.min(formatted.length, count + (count <= 6 ? 1 : 2));
}

export function enhanceBookingPhone(input, reportError) {
    const prefix = input.parentElement.querySelector('#booking-phone-prefix');
    prefix.classList.remove('d-none');
    input.placeholder = '9XX XXX XXXX';
    input.form.querySelector('#booking-phone-help').textContent = 'Enter the 10 digits after +63.';
    input.setAttribute('aria-describedby', prefix.id + ' ' + input.getAttribute('aria-describedby'));

    let previous;

    function rememberEdit() {
        previous = [input.value, input.selectionStart, input.selectionEnd, input.selectionDirection];
    }

    function applyEdit(value, start, end = start, direction = 'none', deleting = false) {
        const digits = deleting ? stripPhoneSeparators(value) : editableMobileDigits(value);
        const error = deleting ? '' : phoneEditError(digits);
        if (error) {
            const [lastValue, lastStart, lastEnd, lastDirection] = previous;
            if (input.value !== lastValue) input.value = lastValue;
            input.setSelectionRange(lastStart, lastEnd, lastDirection);
            reportError(error);
            return;
        }

        const removedPrefix = digitCount(value) - digits.length;
        const formatted = /^\d*$/.test(digits) ? formatMobileNumber(digits) : value;
        const caret = position => caretAfterDigits(formatted, digitCount(value.slice(0, position)) - removedPrefix);
        if (input.value !== formatted) {
            input.value = formatted;
            input.setSelectionRange(caret(start), caret(end), direction);
        }
        rememberEdit();
        reportError('');
    }

    rememberEdit();
    const initial = localMobileDigits(input.value);
    if (!phoneEditError(initial)) input.value = formatMobileNumber(initial);
    rememberEdit();

    input.addEventListener('beforeinput', event => {
        rememberEdit();
        if (!event.cancelable || event.isComposing) return;
        const { value, selectionStart: start, selectionEnd: end } = input;
        const backwards = event.inputType === 'deleteContentBackward';
        const forwards = event.inputType === 'deleteContentForward';
        if (start === end && ((backwards && value[start - 1] === ' ') || (forwards && value[start] === ' '))) {
            event.preventDefault();
            const from = backwards ? start - 2 : start;
            const to = backwards ? start : start + 2;
            applyEdit(value.slice(0, from) + value.slice(to), from, from, 'none', true);
            return;
        }
        if (event.inputType !== 'insertText' || !event.data) return;

        const next = value.slice(0, start) + event.data + value.slice(end);
        const error = /^\d+$/.test(event.data) ? phoneEditError(editableMobileDigits(next)) : invalidMobileMessage;
        if (error) {
            event.preventDefault();
            reportError(error);
        }
    });

    input.addEventListener('paste', event => {
        const text = event.clipboardData?.getData('text/plain');
        if (!text) return;
        event.preventDefault();
        rememberEdit();

        const { value, selectionStart: start, selectionEnd: end } = input;
        const replacingAll = start === 0 && end === value.length;
        const pasted = replacingAll ? localMobileDigits(text) : stripPhoneSeparators(text);
        if (!/^\d+$/.test(pasted ?? '') || (!replacingAll && text.includes('+'))) {
            reportError(invalidMobileMessage);
            return;
        }

        applyEdit(value.slice(0, start) + pasted + value.slice(end), start + pasted.length);
    });

    input.addEventListener('input', event => {
        if (!event.isComposing) {
            applyEdit(input.value, input.selectionStart, input.selectionEnd, input.selectionDirection,
                event.inputType?.startsWith('delete'));
        }
    });
    input.addEventListener('compositionstart', rememberEdit);
    input.addEventListener('compositionend', () => {
        applyEdit(input.value, input.selectionStart, input.selectionEnd, input.selectionDirection);
    });
    input.addEventListener('blur', () => {
        reportError(validateBookingPhone(input.value));
    });
}
