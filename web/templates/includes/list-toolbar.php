<?php
// Search, status filter, sorting and bulk actions above a list; $list describes the page

$filters = ["all" => ["All", count($list["items"])]];
foreach ($list["states"] as $state => $label) {
	$filters[$state] = [$label, count(array_filter($list["items"], fn($item) => $item["state"] === $state))];
}
$sort_default = $_SESSION["userSortOrder"] === "name" ? "name" : "date";
?>
<!-- Section: List toolbar -->
<div class="tools-bar">
	<label class="field-search">
		<?= ui_icon("search") ?>
		<input type="search" class="js-search-input" data-list-search placeholder="<?= ui_text($list["find"]) ?>" aria-label="<?= ui_text($list["find"]) ?>">
	</label>
	<div class="chips" role="group" aria-label="<?= ui_text("Filter by status") ?>">
		<?php foreach ($filters as $state => [$label, $count]) { ?>
			<?php if ($state === "all" || $count > 0) { ?>
				<button type="button" class="chip" data-list-filter="<?= $state ?>" aria-pressed="<?= $state === "all" ? "true" : "false" ?>">
					<?= ui_text($label) ?> <span><?= tohtml($count) ?></span>
				</button>
			<?php } ?>
		<?php } ?>
	</div>
	<label class="field-sort">
		<?= ui_icon("sort") ?>
		<select data-list-sort aria-label="<?= ui_text("Sort by") ?>">
			<?php foreach (["name" => "Name", "date" => "Newest", "disk" => "Disk usage", "bandwidth" => "Bandwidth usage"] as $value => $label) { ?>
				<option value="<?= $value ?>"<?= $value === $sort_default ? " selected" : "" ?>><?= ui_text($label) ?></option>
			<?php } ?>
		</select>
	</label>
</div>

<?php if (!$read_only) { ?>
	<!-- Section: Bulk actions -->
	<form class="bulk" action="<?= $list["action"] ?>" method="post" data-list-bulk data-confirm-message="<?= ui_text("Apply this action to the selected items?") ?>" hidden>
		<input type="hidden" name="token" value="<?= tohtml($_SESSION["token"]) ?>">
		<strong data-list-selected data-text="<?= ui_text("%s selected", "{n}") ?>" role="status"></strong>
		<select name="action" required aria-label="<?= ui_text("Choose an action") ?>">
			<option value=""><?= ui_text("Choose an action") ?></option>
			<?php foreach ($list["actions"] as $value => $label) { ?>
				<option value="<?= $value ?>"><?= ui_text($label) ?></option>
			<?php } ?>
		</select>
		<button type="submit" class="btn btn-main"><?= ui_text("Apply") ?></button>
		<button type="button" class="btn" data-list-clear><?= ui_text("Clear selection") ?></button>
	</form>
<?php } ?>
