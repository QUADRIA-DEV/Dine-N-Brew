<?php
require __DIR__ . '/../src/includes/homepage.php';
$feedbackPage = true;
$pageTitle = 'Party Package Feedback · Dine N’ Brew';
require __DIR__ . '/../src/includes/header.php';
require __DIR__ . '/../src/includes/navbar.php';
?>
<main id="main" class="page-gutter py-4 py-md-5">
    <div class="mx-auto experience-feedback-page">
        <h1 class="mb-3">Party package feedback</h1>
        <?php
        $feedbackExperience = 'party_package_experience';
        $feedbackTitle = 'YOUR PARTY PACKAGE EXPERIENCE';
        $feedbackQuestion = 'How satisfied were you with your party package experience?';
        $feedbackVisible = true;
        $feedbackToken = '';
        require __DIR__ . '/../src/includes/experience_feedback.php';
        ?>
    </div>
</main>
<?php require __DIR__ . '/../src/includes/footer.php'; ?>
