<?php
// One field for a domain or a subdomain of the customer's website
$features = ui_features($panel[$user_plain]);
?>
<form id="main-form" class="create" method="post" novalidate>
	<input type="hidden" name="token" value="<?= tohtml($_SESSION["token"]) ?>">
	<input type="hidden" name="ok" value="Add">

	<h1><?= ui_text($is_subdomain ? "Add subdomain" : "Add domain") ?></h1>
	<p><?= $is_subdomain
		? ui_text("A subdomain has its own folder, for a blog or a shop next to the website.")
		: ui_text("The domain opens the same website as %s.", $main) ?></p>

	<!-- Section: Name -->
	<div class="fields">
		<div class="field">
			<label class="form-label" for="v_domain"><?= ui_text($is_subdomain ? "Subdomain" : "Domain") ?></label>
			<?php if ($is_subdomain) { ?>
				<div class="name-parts">
					<input type="text" class="form-control" <?= form_input_attributes("v_domain", $errors) ?> value="<?= tohtml($form["v_domain"]) ?>" placeholder="blog" autocomplete="off" autocapitalize="none" spellcheck="false" required>
					<?php if (count($parents) > 1) { ?>
						<select class="form-select" name="v_parent" aria-label="<?= ui_text("Domain") ?>"><?= form_options(array_combine($parents, array_map(fn($name) => ".$name", $parents)), $form["v_parent"]) ?></select>
					<?php } else { ?>
						<span>.<?= tohtml($main) ?></span>
					<?php } ?>
				</div>
			<?php } else { ?>
				<input type="text" class="form-control" <?= form_input_attributes("v_domain", $errors) ?> value="<?= tohtml($form["v_domain"]) ?>" placeholder="example.com" autocomplete="off" autocapitalize="none" spellcheck="false" required>
			<?php } ?>
			<?= form_notes("v_domain", $errors) ?>
		</div>
		<div>
			<?php if (!$is_subdomain) { ?>
				<?= $features["dns"] ? form_check("v_dns", "Create a DNS zone for the domain", $form["v_dns"]) : "" ?>
				<?= $features["mail"] ? form_check("v_mail", "Turn on email for the domain", $form["v_mail"]) : "" ?>
			<?php } ?>
			<?= form_check("v_ssl", "Turn on free SSL when the domain points here", $form["v_ssl"]) ?>
		</div>
	</div>

	<div class="create-actions">
		<button type="submit" class="btn btn-main btn-large"><?= ui_text($is_subdomain ? "Add subdomain" : "Add domain") ?></button>
		<a class="btn btn-large js-button-back" href="/list/web/"><?= ui_text("Cancel") ?></a>
	</div>
</form>
