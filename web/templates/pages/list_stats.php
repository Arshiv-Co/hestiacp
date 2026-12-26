<?php
// Statistics: this month in boxes, earlier months as rows that open
$can_pick_customer = $_SESSION["userContext"] === "admin" && $_SESSION["look"] === "";
$picked = $_GET["user"] ?? "";
$customers = [];
if ($can_pick_customer) {
	$hidden = $_SESSION["POLICY_SYSTEM_HIDE_ADMIN"] === "yes" ? [$_SESSION["ROOT_USER"]] : [];
	$names = array_diff($users, $hidden);
	$customers = ["" => ui_text("All customers")] + array_combine($names, $names);
}
$month_name = fn(string $date): string => _(date("M", strtotime($date))) . " " . date("Y", strtotime($date));
$latest = array_key_first($data ?? []);
$earlier = array_slice($data ?? [], 1, null, true);
$peak = max(1, ...array_map(fn($month) => (float) $month["U_BANDWIDTH"], array_values($data ?? [])));

/** Bandwidth and disk space with their limits. */
$usage_cells = function (array $month): void {
	$cells = ["Bandwidth" => ["U_BANDWIDTH", "BANDWIDTH", "line-traffic"], "Disk space" => ["U_DISK", "DISK_QUOTA", "line-disk"]];
	foreach ($cells as $label => [$used, $limit, $icon]) { ?>
		<div class="strip-cell">
			<h2><?= ui_icon($icon) ?><?= ui_text($label) ?></h2>
			<p class="amount"><strong><?= implode("</strong> ", ui_size($month[$used])) ?></p>
			<?= part_meter($label, (int) get_percentage($month[$used], $month[$limit]), $month[$limit]) ?>
			<p class="muted"><?= ui_of_limit($month[$limit]) ?></p>
		</div>
	<?php }
};

/** @return array<string, array<int, array{string, string, string}>> facts of one month, by box */
$box_icons = ["Disk space by type" => "chart", "Sites and domains" => "site", "Email and data" => "mail"];
$month_facts = function (array $month): array {
	$size = fn(string $key): string => tohtml(ui_size_text($month[$key]));
	$count = fn(string $key): string => tohtml($month[$key]);
	$shows_ips = $_SESSION["userContext"] === "admin" || $month["IP_OWNED"] != "0";
	return [
		"Disk space by type" => [
			["Sites", $size("U_DISK_WEB"), "line-site"],
			["Databases", $size("U_DISK_DB"), "line-database"],
			["Email", $size("U_DISK_MAIL"), "line-mail"],
			["Home folder", $size("U_DISK_DIRS"), "line-home"],
		],
		"Sites and domains" => [
			["Sites", $count("U_WEB_DOMAINS"), "line-site"],
			["Sites with SSL", $count("U_WEB_SSL"), "line-shield"],
			["Aliases", $count("U_WEB_ALIASES"), "line-alias"],
			["DNS zones", $count("U_DNS_DOMAINS"), "line-dns"],
			["DNS records", $count("U_DNS_RECORDS"), "line-records"],
		],
		"Email and data" => array_values(array_filter([
			["Mail domains", $count("U_MAIL_DOMAINS"), "line-mail"],
			["Mailboxes", $count("U_MAIL_ACCOUNTS"), "line-inbox"],
			["Databases", $count("U_DATABASES"), "line-database"],
			["Scheduled tasks", $count("U_CRON_JOBS"), "line-clock"],
			["Backups", $count("U_BACKUPS"), "line-backup"],
			$shows_ips ? ["IP addresses", $count("IP_OWNED"), "line-ip"] : null,
		])),
	];
};
?>
<?php if ($can_pick_customer) { ?>
	<!-- Section: Customer picker -->
	<form class="tools-bar" action="/list/stats/" method="get">
		<input type="hidden" name="token" value="<?= tohtml($_SESSION["token"]) ?>">
		<label class="field-sort stats-picker">
			<?= ui_icon("customers") ?>
			<span class="sr-only"><?= ui_text("Customer") ?></span>
			<select name="user"><?= form_options($customers, $picked) ?></select>
		</label>
		<button type="submit" class="btn"><?= ui_text("Show") ?></button>
	</form>
<?php } ?>

<?php if ($latest === null) { ?>
	<div class="box empty">
		<?= ui_icon("chart", "empty-icon") ?>
		<h2><?= ui_text("No statistics yet") ?></h2>
		<p><?= ui_text("Usage is counted every night. The first numbers show up tomorrow.") ?></p>
	</div>
<?php } else { ?>
	<!-- Section: Latest month -->
	<h2 class="section-title"><?= $month_name($latest) ?></h2>
	<div class="strip strip-pair"><?php $usage_cells($data[$latest]); ?></div>
	<div class="box-grid">
		<?php foreach ($month_facts($data[$latest]) as $title => $facts) { ?>
			<section class="box">
				<h3><?= ui_icon($box_icons[$title]) ?><?= ui_text($title) ?></h3>
				<?= part_facts($facts) ?>
			</section>
		<?php } ?>
	</div>
<?php } ?>

<?php if ($earlier !== []) { ?>
	<!-- Section: Earlier months -->
	<h2 class="section-title"><?= ui_text("Earlier months") ?></h2>
	<div class="box months">
		<?php foreach ($earlier as $date => $month) {
			$share = round((100 * (float) $month["U_BANDWIDTH"]) / $peak); ?>
			<details class="month">
				<summary>
					<strong><?= $month_name($date) ?></strong>
					<span class="month-bar" aria-hidden="true"><span style="inline-size: <?= $share ?>%"></span></span>
					<span><small><?= ui_icon("line-traffic") ?><?= ui_text("Bandwidth") ?></small> <?= tohtml(ui_size_text($month["U_BANDWIDTH"])) ?></span>
					<span><small><?= ui_icon("line-disk") ?><?= ui_text("Disk space") ?></small> <?= tohtml(ui_size_text($month["U_DISK"])) ?></span>
				</summary>
				<div class="month-details">
					<?php foreach ($month_facts($month) as $title => $facts) { ?>
						<section>
							<h3><?= ui_icon($box_icons[$title]) ?><?= ui_text($title) ?></h3>
							<?= part_facts($facts) ?>
						</section>
					<?php } ?>
				</div>
			</details>
		<?php } ?>
	</div>
<?php } ?>
