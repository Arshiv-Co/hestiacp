<?php
// Customers list: search, filters, bulk actions and one table row per account

$list = [
	"find" => "Find a customer",
	"empty" => "No customer matches your search",
	"reset" => "Show all customers",
	"action" => "/bulk/user/",
	"actions" => [
		"suspend" => "Suspend",
		"unsuspend" => "Unsuspend",
		"update counters" => "Update usage numbers",
		"rebuild" => "Rebuild everything",
		"rebuild user" => "Rebuild accounts",
		"rebuild web" => "Rebuild websites",
		"rebuild dns" => "Rebuild DNS",
		"rebuild mail" => "Rebuild email",
		"rebuild db" => "Rebuild databases",
		"rebuild cron" => "Rebuild scheduled tasks",
		"delete" => "Delete",
	],
	"states" => ["ok" => "Active", "off" => "Suspended"],
	"items" => ui_customers($data, $user_plain),
];
?>
<div class="list" data-list>
	<?php include dirname(__DIR__) . "/includes/list-toolbar.php"; ?>

	<!-- Section: Customers table -->
	<div class="table-wrap">
		<table class="list-table">
			<thead>
				<tr>
					<?php if (!$read_only) { ?>
						<th class="cell-check"><label class="check"><input type="checkbox" data-list-all><span class="sr-only"><?= ui_text("Select all") ?></span></label></th>
					<?php } ?>
					<th><?= ui_text("Customer") ?></th>
					<th><?= ui_text("Status") ?></th>
					<th class="cell-extra"><?= ui_text("Package") ?></th>
					<th class="cell-extra"><?= ui_text("Domains") ?></th>
					<th><?= ui_text("Disk space") ?></th>
					<th><?= ui_text("Bandwidth") ?></th>
					<th class="cell-actions"><span class="sr-only"><?= ui_text("Tools") ?></span></th>
				</tr>
			</thead>
			<tbody class="js-units-container" data-list-items>
				<?php foreach ($list["items"] as $customer) { ?>
					<tr class="js-unit<?= $customer["suspended"] ? " is-off" : "" ?>" <?= part_item_attributes($customer) ?>>
						<?php if (!$read_only) { ?>
							<td class="cell-check"><?= part_item_checkbox($customer, $read_only) ?></td>
						<?php } ?>
						<td class="cell-name">
							<div class="item-cell">
								<?= part_item_tile($customer) ?>
								<div>
									<?= part_item_name($customer) ?>
									<small><?= tohtml($customer["contact"] ?: $customer["email"]) ?></small>
								</div>
							</div>
						</td>
						<td class="cell-status"><?= part_item_status($customer) ?></td>
						<td class="cell-extra">
							<?php if ($customer["packageLink"] === null) { ?>
								<?= tohtml($customer["package"]) ?>
							<?php } else { ?>
								<a href="<?= tohtml($customer["packageLink"]) ?>"><?= tohtml($customer["package"]) ?></a>
							<?php } ?>
						</td>
						<td class="cell-extra"><?= tohtml($customer["sites"]) ?></td>
						<?php foreach (["disk" => "Disk space", "bandwidth" => "Bandwidth"] as $key => $label) { ?>
							<td class="cell-num" data-label="<?= ui_text($label) ?>">
								<?= ui_size_text($customer[$key]) ?>
								<?php if ($customer["{$key}Limit"] !== "unlimited") { ?>
									<span class="muted"><?= ui_of_limit($customer["{$key}Limit"]) ?></span>
								<?php } ?>
							</td>
						<?php } ?>
						<td class="cell-actions">
							<div class="row-actions">
								<?= part_item_shortcuts($customer, false) ?>
								<?= part_item_menu($customer) ?>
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
