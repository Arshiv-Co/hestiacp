<?php
// One form for a website with its DNS, email and SSL
$account = $panel[$user_plain];
$features = ui_features($account);
$ip_names = array_map(fn($ip, $row) => $row["NAT"] ?: $ip, array_keys($ips), $ips);
?>
<form id="main-form" class="create" method="post" novalidate>
	<input type="hidden" name="token" value="<?= tohtml($_SESSION["token"]) ?>">
	<input type="hidden" name="ok" value="Add">

	<h1><?= ui_text(has_single_site($account) ? "Add website" : "New site") ?></h1>
	<p><?= ui_text("The website, DNS and email are set up together.") ?></p>

	<?php if ($features["customers"]) { ?>
		<p class="alert note"><span>
			<?= ui_text("This adds the site to your own account.") ?>
			<a href="/add/user/"><?= ui_text("Create it for a customer instead") ?></a>
		</span></p>
	<?php } ?>

	<!-- Section: Website -->
	<div class="fields">
		<div class="field">
			<label class="form-label" for="v_domain"><?= ui_text("Domain") ?></label>
			<input type="text" class="form-control" <?= form_input_attributes("v_domain", $errors, "hint") ?> value="<?= tohtml($form["v_domain"]) ?>" placeholder="example.com" autocomplete="off" autocapitalize="none" spellcheck="false" required>
			<?= form_notes("v_domain", $errors, "A subdomain such as shop.example.com works too.") ?>
		</div>
		<div>
			<?= $features["dns"] ? form_check("v_dns", "Create a DNS zone for the domain", $form["v_dns"]) : "" ?>
			<?= $features["mail"] ? form_check("v_mail", "Turn on email for the domain", $form["v_mail"]) : "" ?>
			<?= form_check("v_ssl", "Turn on free SSL when the domain points here", $form["v_ssl"]) ?>
		</div>
		<?php if (count($ips) > 1) { ?>
			<div class="field">
				<label class="form-label" for="v_ip"><?= ui_text("IP address") ?></label>
				<select class="form-select" id="v_ip" name="v_ip"><?= form_options(array_combine(array_keys($ips), $ip_names), $form["v_ip"]) ?></select>
			</div>
		<?php } ?>
	</div>

	<div class="create-actions">
		<button type="submit" class="btn btn-main btn-large"><?= ui_text("Create site") ?></button>
		<a class="btn btn-large js-button-back" href="/list/web/"><?= ui_text("Cancel") ?></a>
	</div>
</form>
