<?php
$err = fn(string $k) => $errors[$k] ?? null;
$inv = fn(string $k) => isset($errors[$k]) ? ' is-invalid' : '';
$domain = '@' . UNIVERSITY_EMAIL_DOMAIN;
$field = function (string $name, string $label, string $type, string $auto, string $extra = '', ?string $hint = null) use ($old, $err, $inv) {
    $id = $name;
    $describe = $err($name) ? $id . '-error' : ($hint ? $id . '-hint' : '');
    $value = in_array($type, ['password'], true) ? '' : ($old[$name] ?? '');
    $html = '<div class="field"><label for="' . $id . '">' . e($label) . '</label>';
    $html .= '<input class="form-control' . $inv($name) . '" id="' . $id . '" name="' . $name . '" type="' . $type . '" autocomplete="' . $auto . '" required value="' . e($value) . '"' . ($describe ? ' aria-describedby="' . $describe . '"' : '') . ' ' . $extra . '>';
    if ($err($name)) {
        $html .= '<p class="field-error" id="' . $id . '-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>' . e($err($name)) . '</p>';
    } elseif ($hint) {
        $html .= '<p class="hint" id="' . $id . '-hint">' . e($hint) . '</p>';
    }
    return $html . '</div>';
};
?>
<section class="slab slab-coral">
  <div class="row g-4 align-items-start">
    <div class="col-lg-5">
      <p class="hand-note mb-2">students only</p>
      <h1 class="mb-3" style="font-size:clamp(2.8rem,1.4rem+5vw,6rem)" data-split>Join the loop</h1>
      <p class="lead-copy">Register with your ECU email so everyone you meet on BookLoop is a student at your university.</p>
    </div>
    <div class="col-lg-7">
      <form class="form-card" action="<?= e(url('/register')) ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <?= $field('name', 'Full name', 'text', 'name', 'maxlength="100"') ?>
        <?= $field('email', 'University email', 'email', 'email', 'maxlength="150" placeholder="name' . e($domain) . '"', 'Must end with ' . $domain) ?>
        <?= $field('phone', 'Phone', 'tel', 'tel', 'inputmode="numeric" maxlength="11" placeholder="01012345678"', 'Egyptian mobile, 11 digits starting with 01. Only the other person in an active hold sees it.') ?>
        <div class="row g-3">
          <div class="col-sm-6"><?= $field('password', 'Password', 'password', 'new-password', 'minlength="8"', 'At least 8 characters') ?></div>
          <div class="col-sm-6"><?= $field('password_confirm', 'Confirm password', 'password', 'new-password', 'minlength="8"') ?></div>
        </div>
        <button class="btn-loop w-100" type="submit"><span class="btn-label flex-grow-1">Register</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></button>
        <p class="mt-3 mb-0 fw-semibold">Already registered? <a href="<?= e(url('/login')) ?>">Log in</a></p>
      </form>
    </div>
  </div>
</section>
