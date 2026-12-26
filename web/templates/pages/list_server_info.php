<?php // Server reports: one tab per report, plain command output below ?>
<!-- Begin toolbar -->
<div class="toolbar">
	<div class="toolbar-inner">
		<div class="toolbar-buttons">
			<a class="button button-secondary button-back js-button-back" href="/list/rrd/">
				<i class="fas fa-arrow-left"></i><?= ui_text("Back") ?>
			</a>
			<?php foreach ($reports as $key => [$label, , $icon]) { ?>
				<a class="toolbar-link<?= $key === $report ? " selected" : "" ?>" href="/list/server/?<?= $key ?>"<?= $key === $report ? ' aria-current="page"' : "" ?>><?= ui_icon($icon) ?><?= ui_text($label) ?></a>
			<?php } ?>
		</div>
		<div class="toolbar-buttons">
			<a href="javascript:location.reload();" class="button button-secondary">
				<i class="fas fa-arrow-rotate-right"></i><?= ui_text("Refresh") ?>
			</a>
		</div>
	</div>
</div>
<!-- End toolbar -->

<div class="logs-container">
	<pre class="console-output"><?= $report_text ?></pre>
</div>
