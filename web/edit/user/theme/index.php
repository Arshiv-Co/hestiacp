<?php
// Saves the light or dark theme picked with the switch in the page header
use function Hestiacp\quoteshellarg\quoteshellarg;

include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

verify_csrf($_POST);

$theme = $_POST["theme"] ?? "";
if (
	$_SERVER["REQUEST_METHOD"] !== "POST" ||
	$_SESSION["POLICY_USER_CHANGE_THEME"] === "no" ||
	!in_array($theme, ["default", "dark"], true)
) {
	http_response_code(400);
	exit();
}

// WHY: the signed-in account, never the customer whose account is being viewed
exec(
	HESTIA_CMD . "v-change-user-theme " . quoteshellarg($_SESSION["user"]) . " " . $theme,
	$output,
	$return_var,
);
if ($return_var !== 0) {
	http_response_code(500);
	exit();
}
$_SESSION["userTheme"] = $theme;
http_response_code(204);
