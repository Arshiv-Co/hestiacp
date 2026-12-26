<?php
// Domains of a customer: the website, the domains that open it and its subdomains

$account = $panel[$user_plain];
$sites = array_column(ui_sites($data ?? [], $account, array_keys($mail_domains), $ips ?? [], $read_only), null, "name");
$main_name = main_site($data ?? []);
$main = $sites[$main_name] ?? null;
$subdomains = array_diff_key($sites, [$main_name => true]);
$domains = $main === null ? [] : ui_added_domains($main_name, $data[$main_name], $ssl_names, $read_only);
// The package counts the website itself as one of its domains
$has_room = $account["WEB_DOMAINS"] === "unlimited" || count($sites) < (int) $account["WEB_DOMAINS"];

if ($main === null) { ?>
	<!-- Section: Account without a website -->
	<section class="empty">
		<?= ui_icon("site", "empty-icon") ?>
		<h2><?= ui_text("No website yet") ?></h2>
		<?php if (can_manage_main_site() && !$read_only) { ?>
			<p><?= ui_text("Add the website of this customer. Domains and subdomains come after it.") ?></p>
			<a class="btn btn-main" href="/add/web/"><?= ui_icon("add") ?><?= ui_text("Add website") ?></a>
		<?php } else { ?>
			<p><?= ui_text("Your hosting provider sets up the website for this account.") ?></p>
		<?php } ?>
	</section>
<?php } else { ?>
	<div class="stack">
		<?php include dirname(__DIR__) . "/includes/main-site.php"; ?>

		<!-- Section: Main and added domains -->
		<section class="box name-list">
			<div class="result-head">
				<h2><?= ui_text("Domains") ?></h2>
				<?php if (!$read_only) { ?>
					<a class="btn js-button-create" href="/add/domain/"><?= ui_icon("add") ?><?= ui_text("Add domain") ?></a>
				<?php } ?>
			</div>
			<p class="muted"><?= ui_text("Every domain here opens the same website.") ?></p>
			<ul>
				<!-- The menu of the main domain is in the box above -->
				<li class="name-row">
					<div class="name-text">
						<span class="item-name"><?= tohtml($main_name) ?> <small class="name-main"><?= ui_text("Main domain") ?></small></span>
						<?= part_item_status($main) ?>
					</div>
					<div class="row-actions"><?= part_item_visit($main) ?></div>
				</li>
				<?php foreach ($domains as $item) { ?>
					<li class="name-row">
						<div class="name-text">
							<?= part_item_name($item) ?>
							<?= part_item_status($item) ?>
						</div>
						<div class="row-actions">
							<?= part_item_visit($item) ?>
							<?= part_item_menu($item) ?>
						</div>
					</li>
				<?php } ?>
			</ul>
		</section>

		<!-- Section: Subdomains -->
		<section class="box name-list">
			<div class="result-head">
				<h2><?= ui_text("Subdomains") ?></h2>
				<?php if (!$read_only && $has_room) { ?>
					<a class="btn" href="/add/domain/?type=subdomain"><?= ui_icon("add") ?><?= ui_text("Add subdomain") ?></a>
				<?php } ?>
			</div>
			<p class="muted"><?= $has_room
				? ui_text("Each subdomain has its own folder.")
				: ui_text("Your package has no room for more subdomains.") ?></p>
			<?php if ($subdomains === []) { ?>
				<p class="name-list-empty"><?= ui_text("No subdomains yet") ?></p>
			<?php } ?>
			<ul>
				<?php foreach ($subdomains as $item) { ?>
					<li class="name-row<?= $item["suspended"] ? " is-off" : "" ?>">
						<div class="name-text">
							<?= part_item_name($item) ?>
							<?= part_item_status($item) ?>
						</div>
						<div class="row-actions">
							<?= part_item_shortcuts($item, false, 1) ?>
							<?= part_item_visit($item) ?>
							<?= part_item_menu($item) ?>
						</div>
					</li>
				<?php } ?>
			</ul>
		</section>
	</div>
<?php }
