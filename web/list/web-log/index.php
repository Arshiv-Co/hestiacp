<?php
use function Hestiacp\quoteshellarg\quoteshellarg;

$TAB = "WEB";

include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

if (empty($_GET["domain"])) {
	header("Location: /list/web/");
	exit();
}

$type = ($_GET["type"] ?? "") === "error" ? "error" : "access";
$output = [];
exec(
	HESTIA_CMD . "v-list-web-domain-" . $type . "log $user " . quoteshellarg($_GET["domain"]),
	$output,
	$return_var,
);
if ($return_var !== 0) {
	$output = [];
}

// Render page
render_page($user, $TAB, "list_weblog");
