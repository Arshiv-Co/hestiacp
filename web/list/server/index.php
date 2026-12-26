<?php
$TAB = "SERVER";

// Main include
include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

// Check user
if ($_SESSION["userContext"] !== "admin") {
	header("Location: /list/user/");
	exit();
}

// Reports from the server's own tools: /list/server/?cpu and so on => label, command, icon
$reports = [
	"cpu" => ["CPU", "v-list-sys-cpu-status", "line-cpu"],
	"mem" => ["RAM", "v-list-sys-memory-status", "line-memory"],
	"disk" => ["Disk", "v-list-sys-disk-status", "line-disk"],
	"net" => ["Network", "v-list-sys-network-status", "line-traffic"],
	"web" => empty($_SESSION["WEB_SYSTEM"]) ? null : ["Web", "v-list-sys-web-status", "line-site"],
	"dns" => empty($_SESSION["DNS_SYSTEM"]) ? null : ["DNS", "v-list-sys-dns-status", "line-dns"],
	"mail" => empty($_SESSION["MAIL_SYSTEM"])
		? null
		: ["Mail", "v-list-sys-mail-status", "line-mail"],
	"db" => empty($_SESSION["DB_SYSTEM"])
		? null
		: ["Databases", "v-list-sys-db-status", "line-database"],
];
$reports = array_filter($reports);
$report = array_key_first(array_intersect_key($reports, $_GET));
if ($report !== null) {
	exec(HESTIA_CMD . $reports[$report][1], $output, $return_var);
	$report_text = implode("\n", $output);
	if ($report === "web") {
		// The web server answers with an HTML page; its fixed colours do not suit the panel
		$report_text = str_replace(
			['border="0"', 'bgcolor="#ffffff"', 'bgcolor="#000000"'],
			['border="1"', "", ""],
			$report_text,
		);
	} else {
		$report_text = tohtml($report_text);
	}
	render_page($user, $TAB, "list_server_info");
	exit();
}

// Data
exec(HESTIA_CMD . "v-list-sys-info json", $output, $return_var);
$sys = json_decode(implode("", $output), true);
unset($output);

exec(HESTIA_CMD . "v-list-sys-php json", $output, $return_var);
$php = json_decode(implode("", $output), true);
unset($output);
$phpfpm = [];
foreach ($php as $version) {
	$phpfpm[] = "php" . $version . "-fpm";
}

exec(HESTIA_CMD . "v-list-sys-services json", $output, $return_var);
$data = json_decode(implode("", $output), true);
ksort($data);

unset($output);

// Render page
render_page($user, $TAB, "list_services");

// Back uri
$_SESSION["back"] = $_SERVER["REQUEST_URI"];
