<?php
// Requests a free certificate for a website and every name of it that already reaches this server

ob_start();
include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

// Check token
verify_csrf($_GET);

$domain = (string) ($_GET["domain"] ?? "");
$rows = panel_read("v-list-web-domains", $user_plain);
$main = main_site($rows);
// An added domain shares the certificate of the main website
$site =
	$main !== null && in_array($domain, added_domains($main, $rows[$main]), true) ? $main : $domain;

if (isset($rows[$site])) {
	$ip = public_ip($user_plain, $rows[$site]["IP"]);
	$_SESSION["error_msg"] =
		domain_resolves_to($domain, $ip) && domain_resolves_to($site, $ip)
			? request_ssl($user_plain, $site, $rows[$site], $ip) ??
				_("The certificate is being issued and will be active in a few minutes")
			: sprintf(
				_("%s does not point to this server yet. Point it to %s and try again."),
				$domain,
				$ip,
			);
}

header("Location: /list/web/");
