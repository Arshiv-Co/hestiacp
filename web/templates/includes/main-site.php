<?php
// The one website of a customer with its everyday tools; $main is a row of ui_sites()
?>
<!-- Section: Main website -->
<section class="box main-site">
	<div class="main-site-head">
		<div class="item-cell">
			<?= part_item_tile($main) ?>
			<div>
				<h2><?= part_item_name($main) ?></h2>
				<?= part_item_status($main) ?>
			</div>
		</div>
		<?= part_item_visit($main, true) ?>
		<?= part_item_menu($main) ?>
	</div>
	<?= part_item_shortcuts($main) ?>
</section>
