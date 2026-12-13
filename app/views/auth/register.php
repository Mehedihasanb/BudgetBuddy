<?php

use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;

// given by the controller
/** @var array $errors */

// helpers for the bootstrap error classes and messages
$invalid = fn(string $field) => isset($errors[$field]) ? ' is-invalid' : '';
$describedBy = fn(string $field) => isset($errors[$field]) ? ' aria-describedby="' . $field . '-error"' : '';
$error = function (string $field) use ($errors) {
    if (!isset($errors[$field])) {
        return '';
    }
    return '<div id="' . $field . '-error" class="invalid-feedback">' . View::e($errors[$field]) . '</div>';
};
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-4">Create an account</h1>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">Please fix the errors below.</div>
                <?php endif; ?>

                <form method="POST" action="/register" novalidate>
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control<?= $invalid('name') ?>" id="name" name="name"
                               required maxlength="100" autocomplete="name"
                               value="<?= View::e(Session::old('name')) ?>"<?= $describedBy('name') ?>>
                        <?= $error('name') ?>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control<?= $invalid('email') ?>" id="email" name="email"
                               required autocomplete="email"
                               value="<?= View::e(Session::old('email')) ?>"<?= $describedBy('email') ?>>
                        <?= $error('email') ?>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control<?= $invalid('password') ?>" id="password"
                               name="password" required autocomplete="new-password"
                               aria-describedby="password-help<?= isset($errors['password']) ? ' password-error' : '' ?>">
                        <div id="password-help" class="form-text">At least 8 characters, with a letter and a number.</div>
                        <?= $error('password') ?>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirm" class="form-label">Repeat password</label>
                        <input type="password" class="form-control<?= $invalid('password_confirm') ?>"
                               id="password_confirm" name="password_confirm" required autocomplete="new-password"
                               <?= $describedBy('password_confirm') ?>>
                        <?= $error('password_confirm') ?>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input<?= $invalid('privacy') ?>" type="checkbox" id="privacy"
                               name="privacy" value="1" required<?= $describedBy('privacy') ?>>
                        <label class="form-check-label" for="privacy">
                            I have read the <a href="/privacy" target="_blank">privacy statement</a>
                        </label>
                        <?= $error('privacy') ?>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Create account</button>
                </form>
                <p class="mt-3 mb-0 text-center">Already have an account? <a href="/login">Log in</a></p>
            </div>
        </div>
    </div>
</div>
