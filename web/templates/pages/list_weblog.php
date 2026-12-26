<?php
// Access or error log of one site
$log_query = ["domain" => $_GET["domain"], "type" => $type, "token" => $_SESSION["token"]];
?>
<!-- Begin toolbar -->
<div class="toolbar">
	<div class="toolbar-inner">
		<div class="toolbar-buttons">
			<a class="button button-secondary button-back js-button-back" href="/list/web/">
				<i class="fas fa-arrow-left"></i><?= ui_text("Back") ?>
			</a>
			<?php foreach (["access" => ["Access log", "line-log"], "error" => ["Error log", "line-warning"]] as $key => [$label, $icon]) { ?>
				<a class="toolbar-link<?= $key === $type ? " selected" : "" ?>" href="/list/web-log/?<?= tohtml(http_build_query(["type" => $key] + $log_query)) ?>"<?= $key === $type ? ' aria-current="page"' : "" ?>><?= ui_icon($icon) ?><?= ui_text($label) ?></a>
			<?php } ?>
		</div>
		<div class="toolbar-buttons">
			<a href="/download/web-log/?<?= tohtml(http_build_query($log_query)) ?>" class="button button-secondary">
				<i class="fas fa-download"></i><?= ui_text("Download") ?>
			</a>
			<a href="javascript:location.reload();" class="button button-secondary">
				<i class="fas fa-arrow-rotate-right"></i><?= ui_text("Refresh") ?>
			</a>
		</div>
	</div>
</div>
<!-- End toolbar -->

<p class="muted u-mb10"><?= ui_text("Last 70 lines of %s.%s.log", $_GET["domain"], $type) ?></p>
<div class="logs-container">
	<pre class="console-output"><?= $output === [] ? ui_text("The log is empty") : tohtml(implode("\n", $output)) ?></pre>
</div>
