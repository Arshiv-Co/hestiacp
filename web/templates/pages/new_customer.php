<?php
// One form for a customer's account, website, DNS, email and SSL
$has_dns = !empty($_SESSION["DNS_SYSTEM"]);
$has_mail = !empty($_SESSION["MAIL_SYSTEM"]);
$package_names = array_combine(array_keys($packages), array_keys($packages));
$advanced_open = array_intersect_key($errors, ["v_name" => 1]) !== [];
?>
<form id="main-form" class="create" method="post" novalidate>
	<input type="hidden" name="token" value="<?= tohtml($_SESSION["token"]) ?>">
	<input type="hidden" name="ok" value="Add">

	<h1><?= ui_text("New customer") ?></h1>
	<p><?= ui_text("The account, website, DNS and email are set up together.") ?></p>

	<?php if (isset($errors["form"])) { ?>
		<p class="alert alert-danger note" role="alert"><?= tohtml($errors["form"]) ?></p>
	<?php } ?>

	<!-- Section: Website -->
	<div class="fields">
		<div class="field">
			<label class="form-label" for="v_domain"><?= ui_text("Domain") ?></label>
			<input type="text" class="form-control" <?= form_input_attributes("v_domain", $errors, "hint") ?> value="<?= tohtml($form["v_domain"]) ?>" placeholder="example.com" autocomplete="off" autocapitalize="none" spellcheck="false" required data-create-domain>
			<?= form_notes("v_domain", $errors, "The customer's website. Domains and subdomains can be added to it later.") ?>
		</div>
	</div>

	<!-- Section: Login -->
	<div class="fields">
		<div class="field">
			<label class="form-label" for="v_username"><?= ui_text("Username") ?></label>
			<input type="text" class="form-control" <?= form_input_attributes("v_username", $errors) ?> value="<?= tohtml($form["v_username"]) ?>" maxlength="30" autocomplete="off" autocapitalize="none" spellcheck="false" required data-create-username data-taken="<?= tohtml(json_encode($taken_names)) ?>">
			<?= form_notes("v_username", $errors) ?>
		</div>
		<div class="field">
			<label class="form-label" for="v_password"><?= ui_text("Password") ?></label>
			<div class="field-row">
				<div class="u-pos-relative">
					<input type="text" class="form-control js-password-input" <?= form_input_attributes("v_password", $errors) ?> value="<?= tohtml($form["v_password"]) ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required data-create-password>
					<div class="password-meter">
						<meter max="4" class="password-meter-input js-password-meter" aria-label="<?= ui_text("Password strength") ?>"></meter>
					</div>
				</div>
				<button type="button" class="btn" data-create-generate><?= ui_icon("refresh") ?><?= ui_text("Generate") ?></button>
				<button type="button" class="btn" data-copy data-copy-from="v_password" data-copied="<?= ui_text("Copied") ?>"><?= ui_icon("copy") ?><span><?= ui_text("Copy") ?></span></button>
			</div>
			<?= form_notes("v_password", $errors) ?>
		</div>
		<div class="field">
			<label class="form-label" for="v_email"><?= ui_text("Customer's email") ?></label>
			<input type="email" class="form-control" <?= form_input_attributes("v_email", $errors) ?> value="<?= tohtml($form["v_email"]) ?>" autocomplete="off" required>
			<?= form_notes("v_email", $errors) ?>
		</div>
	</div>

	<!-- Section: Package -->
	<div class="fields">
		<div class="field">
			<label class="form-label" for="v_package"><?= ui_text("Package") ?></label>
			<select class="form-select" <?= form_input_attributes("v_package", $errors) ?> data-create-package>
				<?= form_options($package_names, $form["v_package"]) ?>
			</select>
			<?= form_notes("v_package", $errors) ?>
			<?php foreach ($packages as $name => $package) { ?>
				<p class="limits" data-package-limits="<?= tohtml($name) ?>"<?= $name === $form["v_package"] ? "" : " hidden" ?>>
					<?php foreach (ui_package_limits($package) as $label => $value) { ?>
						<span><?= ui_text($label) ?> <strong><?= $value ?></strong></span>
					<?php } ?>
				</p>
			<?php } ?>
		</div>
	</div>

	<!-- Section: Advanced -->
	<details class="collapse"<?= $advanced_open ? " open" : "" ?>>
		<summary class="collapse-header"><?= ui_text("Advanced options") ?></summary>
		<div class="collapse-content fields-plain">
			<div>
				<?= $has_dns ? form_check("v_dns", "Create a DNS zone for the domain", $form["v_dns"]) : "" ?>
				<?= $has_mail ? form_check("v_mail", "Turn on email for the domain", $form["v_mail"]) : "" ?>
				<?= form_check("v_ssl", "Turn on free SSL when the domain points here", $form["v_ssl"]) ?>
				<?= form_check("v_login_disabled", "Do not allow the customer to log in to the panel", $form["v_login_disabled"]) ?>
			</div>
			<div class="field">
				<label class="form-label" for="v_name"><?= ui_text("Contact name") ?></label>
				<input type="text" class="form-control" id="v_name" name="v_name" value="<?= tohtml($form["v_name"]) ?>" autocomplete="off">
			</div>
			<div class="fields-pair">
				<div class="field">
					<label class="form-label" for="v_language"><?= ui_text("Language") ?></label>
					<select class="form-select" id="v_language" name="v_language"><?= form_options($languages, $form["v_language"]) ?></select>
				</div>
				<div class="field">
					<label class="form-label" for="v_role"><?= ui_text("Role") ?></label>
					<select class="form-select" id="v_role" name="v_role"><?= form_options(array_map("_", $roles), $form["v_role"]) ?></select>
				</div>
			</div>
		</div>
	</details>

	<div class="create-actions">
		<button type="submit" class="btn btn-main btn-large"><?= ui_text("Create customer") ?></button>
		<a class="btn btn-large js-button-back" href="/list/user/"><?= ui_text("Cancel") ?></a>
	</div>
</form>
