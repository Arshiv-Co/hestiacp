<?php
// Dashboard: usage strip, tools grouped by task and the account facts

$account = $panel[$user_plain];
$features = ui_features($account);
$sites = ui_sites($web_domains, $account, array_keys($mail_domains), $ips, $read_only);
usort($sites, fn($a, $b) => [$a["suspended"], -$a["bandwidth"]] <=> [$b["suspended"], -$b["bandwidth"]]);

$backup_dates = array_column($backups, "DATE");
$last_backup = $backup_dates === [] ? null : max($backup_dates);
$is_single = has_single_site($account);
$main = $is_single ? array_column($sites, null, "name")[main_site($web_domains)] ?? null : null;
$alerts = ui_alerts($sites, $account, $last_backup);
$tools = ui_tools($account, $read_only);

$disk_percent = (int) get_percentage($account["U_DISK"], $account["DISK_QUOTA"]);
$bandwidth_percent = (int) get_percentage($account["U_BANDWIDTH"], $account["BANDWIDTH"]);
$counts = array_filter([
	$features["web"] && !$is_single ? ["Sites", $account["U_WEB_DOMAINS"], $account["WEB_DOMAINS"], "/list/web/", "line-site"] : null,
	// The website itself takes the first domain of the package
	$features["web"] && $is_single ? ["Subdomains", max(0, count($sites) - 1), $account["WEB_DOMAINS"] === "unlimited" ? "unlimited" : (string) max(0, $account["WEB_DOMAINS"] - 1), "/list/web/", "line-site"] : null,
	$features["mail"] ? ["Mailboxes", $account["U_MAIL_ACCOUNTS"], "", "/list/mail/", "line-inbox"] : null,
	$features["db"] ? ["Databases", $account["U_DATABASES"], $account["DATABASES"], "/list/db/", "line-database"] : null,
]);
$facts = [
	["Package", tohtml($account["PACKAGE"]), "line-package"],
	["IP address", tohtml($sites[0]["ip"] ?? "–"), "line-ip"],
	["PHP version", tohtml($account["PHPCLI"] ?? "–"), "line-code"],
	["Last backup", $last_backup === null ? ui_text("No backup") : ui_date($last_backup), "line-backup"],
];

?>
<?php if ($main !== null) {
	include dirname(__DIR__) . "/includes/main-site.php";
} ?>

<!-- Section: Usage strip -->
<section class="strip" aria-label="<?= ui_text("Usage") ?>">
	<div class="strip-cell">
		<h2><?= ui_icon("line-disk") ?><?= ui_text("Disk space") ?></h2>
		<p class="amount"><strong><?= implode("</strong> ", ui_size($account["U_DISK"])) ?></p>
		<?= part_meter("Disk space", $disk_percent, $account["DISK_QUOTA"]) ?>
		<p class="muted"><?= ui_of_limit($account["DISK_QUOTA"]) ?></p>
	</div>
	<div class="strip-cell">
		<h2><?= ui_icon("line-traffic") ?><?= ui_text("Bandwidth this month") ?></h2>
		<p class="amount"><strong><?= implode("</strong> ", ui_size($account["U_BANDWIDTH"])) ?></p>
		<?= part_meter("Bandwidth", $bandwidth_percent, $account["BANDWIDTH"]) ?>
		<p class="muted"><?= ui_of_limit($account["BANDWIDTH"]) ?></p>
	</div>
	<?php foreach ($counts as [$label, $used, $limit, $href, $icon]) { ?>
		<a class="strip-cell strip-count" href="<?= $href ?>">
			<h2><?= ui_icon($icon) ?><?= ui_text($label) ?></h2>
			<p class="amount"><strong><?= tohtml($used) ?></strong></p>
			<?php if ($limit !== "") { ?>
				<p class="muted"><?= ui_of_limit($limit, false) ?></p>
			<?php } ?>
		</a>
	<?php } ?>
</section>

<div class="split-layout">
	<!-- Section: Tools -->
	<section class="tool-groups" aria-label="<?= ui_text("Tools") ?>">
		<?php foreach ($tools as $group => $items) { ?>
			<div class="tool-group box">
				<h2><?= ui_text($group) ?></h2>
				<div class="tool-list"><?= implode("", array_map("part_tool", $items)) ?></div>
			</div>
		<?php } ?>
	</section>

	<!-- Section: Account -->
	<div class="stack">
		<section class="box">
			<h2><?= ui_text("Needs attention") ?></h2>
			<?= part_alerts($alerts) ?>
		</section>
		<section class="box">
			<h2><?= ui_text("Account") ?></h2>
			<?= part_facts($facts) ?>
		</section>
	</div>
</div>
