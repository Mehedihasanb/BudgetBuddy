<?php use App\Core\View; ?>
<h1 class="h3">Hi, <?= View::e($user->name) ?></h1>
<p class="text-muted">Your dashboard with transactions and charts will be here.</p>
