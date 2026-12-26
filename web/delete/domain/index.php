<?php
// Takes an added domain off the website; its DNS zone and mailboxes stay

ob_start();
include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

// Check token
verify_csrf($_GET);

$domain = (string) ($_GET["domain"] ?? "");
$rows = panel_read("v-list-web-domains", $user_plain);
$main = main_site($rows);
if ($main !== null && in_array($domain, added_domains($main, $rows[$main]), true)) {
	$names = array_intersect(site_aliases($rows[$main]), [$domain, "www.$domain"]);
	foreach ($names as $name) {
		$error = panel_run("v-delete-web-domain-alias", $user_plain, $main, $name);
		if ($error !== null) {
			$_SESSION["error_msg"] = $error;
			break;
		}
	}
}

header("Location: /list/web/");
