<?php
$isWebsiteFeedback = $feedbackExperience === 'user_experience';
$feedbackSubmitUrl ??= 'api/submit_feedback.php';
$feedbackEligibilityUrl ??= 'api/check_feedback_invitation.php';
?>
<section class="experience-feedback p-3 p-sm-4" aria-labelledby="experience-feedback-title"
    data-experience-feedback="<?= htmlspecialchars($feedbackExperience) ?>"
    data-feedback-token="<?= htmlspecialchars(is_string($feedbackToken) ? $feedbackToken : '') ?>"
    data-feedback-submit-url="<?= htmlspecialchars($feedbackSubmitUrl) ?>"
    data-feedback-eligibility-url="<?= htmlspecialchars($feedbackEligibilityUrl) ?>" <?= $feedbackVisible ? '' : 'hidden' ?>>
    <h2 id="experience-feedback-title"><?= htmlspecialchars($feedbackTitle) ?></h2>
    <p class="mt-2" data-feedback-status role="status"><?= $isWebsiteFeedback ? 'Feedback submission is currently unavailable.' : '' ?></p>
    <form class="mt-3" data-feedback-form <?= $isWebsiteFeedback && $feedbackVisible ? '' : 'hidden' ?>>
        <fieldset>
            <legend class="fs-5 fw-semibold mb-2"><?= htmlspecialchars($feedbackQuestion) ?></legend>
            <div class="experience-rating mb-3">
                <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                    <label class="experience-star">
                        <input class="visually-hidden" type="radio" name="rating" value="<?= $rating ?>" required>
                        <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round">
                            <path d="m12 2.75 2.85 5.78 6.38.93-4.62 4.5 1.09 6.36L12 17.32l-5.7 3 1.09-6.36-4.62-4.5 6.38-.93L12 2.75Z"/>
                        </svg>
                        <span class="visually-hidden"><?= $rating ?> <?= $rating === 1 ? 'star' : 'stars' ?></span>
                    </label>
                <?php endfor; ?>
            </div>
        </fieldset>
        <label class="form-label fw-semibold" for="experience-comment">Comment (optional)</label>
        <textarea class="form-control" id="experience-comment" name="message" rows="3" maxlength="3000"></textarea>
        <button class="btn button button-brown mt-3" type="submit" disabled>Send feedback</button>
    </form>
</section>
