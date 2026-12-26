<?php
// Sites list: search, filters, bulk actions and one table row per site

$account = $panel[$user_plain];
$sites = ui_sites($data ?? [], $account, array_keys($mail_domains), $ips ?? [], $read_only);
$list = [
	"find" => "Find a site",
	"empty" => "No site matches your search",
	"reset" => "Show all sites",
	"action" => "/bulk/web/",
	"actions" => array_filter([
		"rebuild" => $_SESSION["userContext"] === "admin" ? "Rebuild" : null,
		"suspend" => "Suspend",
		"unsuspend" => "Unsuspend",
		"purge" => in_array("nginx", [$_SESSION["PROXY_SYSTEM"] ?? "", $_SESSION["WEB_SYSTEM"] ?? ""], true)
			? "Purge Nginx Cache"
			: null,
		"delete" => "Delete",
	]),
	"states" => ["ok" => "Active", "warn" => "No SSL", "off" => "Suspended"],
	"items" => $sites,
];

if ($sites === []) { ?>
	<!-- Section: Empty account -->
	<section class="empty">
		<?= ui_icon("site", "empty-icon") ?>
		<h2><?= ui_text("No sites yet") ?></h2>
		<p><?= ui_text("Add your first site to get its files, email and SSL in one place.") ?></p>
		<?php if (!$read_only) { ?>
			<a class="btn btn-main" href="/add/web/"><?= ui_icon("add") ?><?= ui_text("New site") ?></a>
		<?php } ?>
	</section>
<?php } else { ?>
	<div class="list" data-list>
		<?php include dirname(__DIR__) . "/includes/list-toolbar.php"; ?>

		<!-- Section: Sites table -->
		<div class="table-wrap">
			<table class="list-table">
				<thead>
					<tr>
						<?php if (!$read_only) { ?>
							<th class="cell-check"><label class="check"><input type="checkbox" data-list-all><span class="sr-only"><?= ui_text("Select all") ?></span></label></th>
						<?php } ?>
						<th><?= ui_text("Site") ?></th>
						<th><?= ui_text("Status") ?></th>
						<th><?= ui_text("Disk space") ?></th>
						<th><?= ui_text("Bandwidth") ?></th>
						<th class="cell-extra">PHP</th>
						<th class="cell-actions"><span class="sr-only"><?= ui_text("Tools") ?></span></th>
					</tr>
				</thead>
				<tbody class="js-units-container" data-list-items>
					<?php foreach ($sites as $site) { ?>
						<tr class="js-unit<?= $site["suspended"] ? " is-off" : "" ?>" <?= part_item_attributes($site) ?>>
							<?php if (!$read_only) { ?>
								<td class="cell-check"><?= part_item_checkbox($site, $read_only) ?></td>
							<?php } ?>
							<td class="cell-name">
								<div class="item-cell">
									<?= part_item_tile($site) ?>
									<div>
										<?= part_item_name($site) ?>
										<?php if ($site["aliases"] !== []) { ?>
											<small><?= tohtml(implode(", ", $site["aliases"])) ?></small>
										<?php } ?>
									</div>
								</div>
							</td>
							<td class="cell-status"><?= part_item_status($site) ?></td>
							<td class="cell-num" data-label="<?= ui_text("Disk space") ?>"><?= ui_size_text($site["disk"]) ?></td>
							<td class="cell-num" data-label="<?= ui_text("Bandwidth") ?>"><?= ui_size_text($site["bandwidth"]) ?></td>
							<td class="cell-extra"><?= tohtml($site["php"]) ?></td>
							<td class="cell-actions">
								<div class="row-actions">
									<?= part_item_shortcuts($site, false, 3) ?>
									<?= part_item_visit($site) ?>
									<?= part_item_menu($site) ?>
								</div>
							</td>
						</tr>
					<?php } ?>
				</tbody>
			</table>
		</div>
		<p class="empty empty-small" data-list-empty role="status" hidden>
			<?= ui_text($list["empty"]) ?>
			<button type="button" class="btn" data-list-reset><?= ui_text($list["reset"]) ?></button>
		</p>
	</div>
<?php }
