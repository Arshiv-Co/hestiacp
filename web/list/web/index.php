<?php
// Sites of an administrator, or the website of a customer with its domains and subdomains
$TAB = "WEB";

// Main include
include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

// Data
exec(HESTIA_CMD . "v-list-web-domains " . $user . " 'json'", $output, $return_var);
$data = json_decode(implode("", $output), true);
if ($_SESSION["userSortOrder"] == "name") {
	ksort($data);
} else {
	$data = array_reverse($data, true);
}
$ips = json_decode(shell_exec(HESTIA_CMD . "v-list-sys-ips json"), true);
$mail_domains = json_decode(shell_exec(HESTIA_CMD . "v-list-mail-domains $user json"), true) ?? [];

if (has_single_site(get_user_data($user_plain)[$user_plain])) {
	// Names the certificate of the website covers, to show SSL per added domain
	$main_name = main_site($data);
	$ssl_names = [];
	if ($main_name !== null && $data[$main_name]["SSL"] === "yes") {
		$ssl = panel_read("v-list-web-domain-ssl", $user_plain, $main_name)[$main_name] ?? [];
		$ssl_names = array_map("trim", explode(",", $ssl["ALIASES"] ?? ""));
	}
	$page = "domains";
} else {
	$page = "sites";
}

// Render page
render_page($user, $TAB, $page);

// Back uri
$_SESSION["back"] = $_SERVER["REQUEST_URI"];
