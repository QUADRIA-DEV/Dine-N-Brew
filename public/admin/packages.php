<?php
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/admin_packages.php';
require_once __DIR__ . '/../../src/includes/admin_view.php';

$administrator = requireAdministrator();
$rawId = $_GET['id'] ?? null;
$id = $rawId === null ? null : filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$creating = $rawId === null && ($_GET['add'] ?? null) === '1';
$editing = $rawId !== null;
$packages = [];
$package = null;
$errors = [];
$error = '';
$values = ['name' => '', 'base_price' => '', 'description' => '', 'inclusions' => '', 'is_active' => '0'];
$notice = $_SESSION['package_notice'] ?? '';
unset($_SESSION['package_notice']);

try {
    $db = adminDatabase();
    $packages = adminPartyPackages($db);
    if ($editing) {
        foreach ($packages as $row) {
            if ((int) $row['id'] === $id) {
                $package = $row;
                break;
            }
        }
        if ($package === null) {
            http_response_code(404);
            $error = 'Party package not found.';
        } else {
            $details = json_decode($package['details_json'], true);
            $values = [
                'name' => $package['name'],
                'base_price' => $package['base_price'],
                'description' => $package['description'],
                'inclusions' => implode("\n", packageInclusions($details)),
                'is_active' => $package['is_active'] ? '1' : '0',
            ];
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
        if (!validAdminCsrf($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $error = 'Your session token is invalid. Reload the page and try again.';
        } elseif (($creating || $editing) && ($_POST['action'] ?? null) === 'save') {
            $input = $editing ? array_replace($_POST, ['is_active' => $values['is_active']]) : $_POST;
            [$values, $errors, $image] = validatePartyPackage($input, $_FILES['image'] ?? [], $creating);
            if ($errors) {
                http_response_code(422);
            } elseif (savePartyPackage($db, $id, $values, $image)) {
                $_SESSION['package_notice'] = $creating ? 'Party package added.' : 'Party package updated.';
                header('Location: packages.php', true, 303);
                exit;
            } else {
                http_response_code(404);
                $error = 'Party package not found.';
            }
        } elseif (!$creating && !$editing && in_array($_POST['action'] ?? null, ['activate', 'deactivate'], true)) {
            $target = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $active = $_POST['action'] === 'activate';
            if ($target !== false && setPartyPackageStatus($db, $target, $active)) {
                $_SESSION['package_notice'] = $active ? 'Party package activated.' : 'Party package deactivated.';
                header('Location: packages.php', true, 303);
                exit;
            }
            http_response_code(404);
            $error = 'Party package not found.';
        } else {
            http_response_code(400);
            $error = 'The package action was invalid.';
        }
    }
} catch (Throwable $exception) {
    if ($exception instanceof PDOException && (string) $exception->getCode() === '23505') {
        http_response_code(422);
        $errors['name'] = 'A package already uses that name.';
    } else {
        error_log('Party package management failed with code ' . $exception->getCode());
        http_response_code(503);
        $error = 'Party package management is temporarily unavailable. Please try again.';
    }
}

$pageTitle = $creating ? 'Add Party Package' : ($editing ? 'Edit Party Package' : 'Package Management');
$activePage = 'packages';
require __DIR__ . '/../../src/includes/admin_header.php';
?>
<div class="d-xl-flex align-items-xl-start">
    <?php require __DIR__ . '/../../src/includes/admin_navbar.php'; ?>
    <main id="main" class="admin-main container-fluid px-3 px-md-4 px-xxl-5 py-3 py-md-4">
        <header class="admin-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <?php if ($creating || $editing): ?><a class="admin-text-link" href="packages.php">Back to packages</a><?php endif; ?>
                <h1 class="admin-title"><?= adminEscape($pageTitle) ?></h1>
            </div>
            <?php if (!$creating && !$editing): ?><a class="btn admin-primary" href="packages.php?add=1">Add party package</a><?php endif; ?>
        </header>

        <?php if ($notice !== ''): ?><p class="alert alert-success" role="status"><?= adminEscape($notice) ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="alert alert-danger" role="alert"><?= adminEscape($error) ?></p><?php endif; ?>

        <?php if ($creating || $editing): ?>
            <?php if ($creating || $package): ?>
                <?php if ($errors): ?><p class="alert alert-danger" role="alert">Check the highlighted fields and choose your image again if you selected one.</p><?php endif; ?>
                <form method="post" enctype="multipart/form-data" class="admin-panel p-3 p-md-4">
                    <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                    <input type="hidden" name="action" value="save">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label" for="name">Package name</label>
                            <input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" maxlength="160" value="<?= adminEscape($values['name']) ?>" aria-describedby="name-error" required>
                            <div class="invalid-feedback" id="name-error"><?= adminEscape($errors['name'] ?? '') ?></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="base_price">Price (PHP)</label>
                            <input class="form-control<?= isset($errors['base_price']) ? ' is-invalid' : '' ?>" type="number" id="base_price" name="base_price" min="0" max="9999999999.99" step="0.01" value="<?= adminEscape($values['base_price']) ?>" aria-describedby="base-price-error" required>
                            <div class="invalid-feedback" id="base-price-error"><?= adminEscape($errors['base_price'] ?? '') ?></div>
                        </div>
                        <?php foreach (['description' => ['Description', 2000], 'inclusions' => ['Inclusions', 3000]] as $field => [$label, $limit]): ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                                <textarea class="form-control<?= isset($errors[$field]) ? ' is-invalid' : '' ?>" id="<?= $field ?>" name="<?= $field ?>" rows="5" maxlength="<?= $limit ?>" aria-describedby="<?= $field ?>-error<?= $field === 'inclusions' ? ' inclusions-help' : '' ?>" required><?= adminEscape($values[$field]) ?></textarea>
                                <?php if ($field === 'inclusions'): ?><div class="form-text" id="inclusions-help">Enter one inclusion per line.</div><?php endif; ?>
                                <div class="invalid-feedback" id="<?= $field ?>-error"><?= adminEscape($errors[$field] ?? '') ?></div>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="image">Package image<?= $editing ? ' (optional replacement)' : '' ?></label>
                            <?php if ($editing && isset($details['image_type'])): ?>
                                <img class="d-block img-thumbnail mb-2" width="160" src="../package-image.php?id=<?= $id ?>&amp;preview=1" alt="Current package image">
                            <?php endif; ?>
                            <input type="file" class="form-control<?= isset($errors['image']) ? ' is-invalid' : '' ?>" id="image" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help image-error"<?= $creating ? ' required' : '' ?>>
                            <div class="form-text" id="image-help">JPG, PNG, or WebP, up to 2 MB.</div>
                            <div class="invalid-feedback" id="image-error"><?= adminEscape($errors['image'] ?? '') ?></div>
                        </div>
                        <?php if ($creating): ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="is_active">Status</label>
                                <select class="form-select<?= isset($errors['is_active']) ? ' is-invalid' : '' ?>" id="is_active" name="is_active" aria-describedby="status-error" required>
                                    <option value="0"<?= $values['is_active'] === '0' ? ' selected' : '' ?>>Inactive</option>
                                    <option value="1"<?= $values['is_active'] === '1' ? ' selected' : '' ?>>Active</option>
                                </select>
                                <div class="invalid-feedback" id="status-error"><?= adminEscape($errors['is_active'] ?? '') ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button class="btn admin-primary" type="submit">Save package</button>
                        <a class="btn admin-secondary" href="packages.php">Cancel</a>
                    </div>
                </form>
            <?php endif; ?>
        <?php elseif ($packages): ?>
            <div class="row row-cols-1 row-cols-lg-2 row-cols-xxl-3 g-3">
                <?php foreach ($packages as $package):
                    $details = json_decode($package['details_json'], true);
                    $active = (bool) $package['is_active'];
                    $packageId = (int) $package['id'];
                ?>
                    <div class="col">
                        <article class="admin-panel h-100 p-3 p-md-4 d-flex flex-column">
                            <?php if (isset($details['image_type'])): ?>
                                <img class="img-fluid rounded mb-3" width="240" src="../package-image.php?id=<?= $packageId ?>&amp;preview=1" alt="" loading="lazy">
                            <?php endif; ?>
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <h2 class="admin-subtitle text-break"><?= adminEscape($package['name']) ?></h2>
                                <span class="badge <?= $active ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
                            </div>
                            <p class="fw-bold mb-2">PHP <?= number_format((float) $package['base_price'], 2) ?></p>
                            <p class="text-break"><?= adminEscape($package['description']) ?></p>
                            <ul class="text-break">
                                <?php foreach (packageInclusions($details) as $inclusion): ?><li><?= adminEscape($inclusion) ?></li><?php endforeach; ?>
                            </ul>
                            <div class="d-flex flex-wrap gap-2 mt-auto">
                                <a class="btn admin-secondary" href="packages.php?id=<?= $packageId ?>">Edit<span class="visually-hidden"> <?= adminEscape($package['name']) ?></span></a>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['admin_csrf']) ?>">
                                    <input type="hidden" name="id" value="<?= $packageId ?>">
                                    <button class="btn admin-secondary" name="action" value="<?= $active ? 'deactivate' : 'activate' ?>"><?= $active ? 'Deactivate' : 'Reactivate' ?><span class="visually-hidden"> <?= adminEscape($package['name']) ?></span></button>
                                </form>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($error === ''): ?>
            <p>No party packages yet.</p>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
