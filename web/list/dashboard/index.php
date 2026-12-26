<?php
// First page of an account: usage, tools and sites in one place
$TAB = "DASHBOARD";

// Main include
include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

// Data
$read = fn(string $command): array => json_decode(
	(string) shell_exec(HESTIA_CMD . "$command $user json"),
	true,
) ?? [];
$web_domains = $read("v-list-web-domains");
$mail_domains = $read("v-list-mail-domains");
$backups = $read("v-list-user-backups");
$stats = $read("v-list-user-stats");
$ips = json_decode((string) shell_exec(HESTIA_CMD . "v-list-sys-ips json"), true) ?? [];

// Render page
render_page($user, $TAB, "dashboard");

// Back uri
$_SESSION["back"] = $_SERVER["REQUEST_URI"];
