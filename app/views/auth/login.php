<?php

use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-4">Log in</h1>
                <form method="POST" action="/login">
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" required autocomplete="email"
                               value="<?= View::e(Session::old('email')) ?>">
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required
                               autocomplete="current-password">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Log in</button>
                </form>
                <p class="mt-3 mb-0 text-center">No account yet? <a href="/register">Sign up</a></p>
            </div>
        </div>
    </div>
</div>
