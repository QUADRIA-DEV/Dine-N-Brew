const invitationMessages = new Map([
    ['already_submitted', 'Feedback for this booking has already been submitted. Thank you.'],
    ['event_not_completed', 'Catering feedback opens after your event is marked as completed.'],
    ['invalid_invitation', 'This feedback link is invalid or has expired.'],
]);

const panel = document.querySelector('[data-experience-feedback]');
const openFeedback = panel && initializeFeedback(panel);

export function showWebsiteFeedback(token) {
    if (panel?.dataset.experienceFeedback === 'user_experience') openFeedback(token);
}

function initializeFeedback(panel) {
    const form = panel.querySelector('[data-feedback-form]');
    const status = panel.querySelector('[data-feedback-status]');
    const submit = form.querySelector('[type="submit"]');
    const type = panel.dataset.experienceFeedback;
    let token = panel.dataset.feedbackToken;
    let pending = false;

    function showForm() {
        panel.hidden = false;
        form.hidden = false;
        submit.disabled = !token || !panel.dataset.feedbackSubmitUrl;
        status.textContent = submit.disabled ? 'Feedback submission is currently unavailable.' : '';
    }

    function closeForm(message) {
        form.hidden = true;
        status.textContent = message;
        status.tabIndex = -1;
        status.focus();
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (pending || submit.disabled || form.hidden) return;

        const values = new FormData(form);
        pending = true;
        submit.disabled = true;
        status.textContent = 'Sending your feedback…';
        try {
            const result = await postFeedback(panel.dataset.feedbackSubmitUrl, {
                token,
                feedback_type: type,
                rating: Number(values.get('rating')),
                message: values.get('message').trim(),
            });
            const invitationMessage = invitationMessages.get(result?.code);
            if (invitationMessage) {
                closeForm(invitationMessage);
            } else if (result?.success === true) {
                closeForm('Thank you. Your feedback was submitted.');
            } else {
                throw new Error('Feedback was not saved.');
            }
        } catch {
            status.textContent = 'We couldn’t send your feedback. Your rating and comment are still here. Please try again.';
        } finally {
            pending = false;
            submit.disabled = form.hidden;
        }
    });

    if (type === 'user_experience') {
        if (!panel.hidden) showForm();
    } else {
        checkCateringInvitation();
    }

    async function checkCateringInvitation() {
        const invitation = new URLSearchParams(location.hash.slice(1)).get('token');
        if (!invitation) {
            status.textContent = 'Open the feedback link provided for your completed event.';
            return;
        }
        const eligibilityUrl = panel.dataset.feedbackEligibilityUrl;
        if (!eligibilityUrl) {
            status.textContent = 'Catering feedback is currently unavailable.';
            return;
        }
        status.textContent = 'Checking your feedback link…';
        try {
            const result = await postFeedback(eligibilityUrl, { token: invitation, feedback_type: type });
            if (result?.eligible === true && result.status === 'Completed' && result.submitted === false) {
                token = invitation;
                showForm();
            } else {
                status.textContent = invitationMessages.get(result?.code)
                    ?? 'This link doesn’t have feedback available for a completed event.';
            }
        } catch {
            status.textContent = 'We couldn’t verify your feedback link. Refresh the page to try again.';
        }
    }

    return feedbackToken => {
        token = feedbackToken;
        showForm();
    };
}

async function postFeedback(path, payload) {
    const url = new URL(path, location.href);
    if (url.origin !== location.origin) throw new Error('Feedback URL must be on this site.');

    const response = await fetch(url, {
        method: 'POST',
        cache: 'no-store',
        redirect: 'error',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
    });
    const result = await response.json();
    if (response.ok) return result;
    if ([403, 404, 409, 410].includes(response.status) && invitationMessages.has(result?.code)) {
        return { code: result.code };
    }
    throw new Error('Feedback request failed.');
}
