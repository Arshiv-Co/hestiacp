<?php
// New site: website, DNS, email and SSL from one form.
// Customers have one site, made by an administrator; everything after it is a domain or subdomain

ob_start();
$TAB = "WEB";

// Main include
include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

if (has_single_site(get_user_data($user_plain)[$user_plain])) {
	$has_site = main_site(panel_read("v-list-web-domains", $user_plain)) !== null;
	if ($has_site || !can_manage_main_site()) {
		header("Location: " . ($has_site ? "/add/domain/" : "/list/web/"));
		exit();
	}
}

$ips = panel_read("v-list-user-ips", $user_plain);
$form = [
	// Links from the customers list and the result page may bring the domain along
	"v_domain" => site_domain((string) ($_GET["domain"] ?? "")),
	"v_ip" => (string) array_key_first($ips),
	"v_dns" => true,
	"v_mail" => true,
	"v_ssl" => true,
];
$errors = [];

// Check POST request
if (!empty($_POST["ok"]) && $read_only !== true) {
	// Check token
	verify_csrf($_POST);

	$form = [
		"v_domain" => site_domain((string) ($_POST["v_domain"] ?? "")),
		"v_ip" => (string) ($_POST["v_ip"] ?? $form["v_ip"]),
		"v_dns" => !empty($_POST["v_dns"]),
		"v_mail" => !empty($_POST["v_mail"]),
		"v_ssl" => !empty($_POST["v_ssl"]),
	];

	if (!is_site_domain($form["v_domain"])) {
		$errors["v_domain"] = _("Enter a domain such as example.com");
	} else {
		$site = create_site(
			$user_plain,
			$form["v_domain"],
			["dns" => $form["v_dns"], "mail" => $form["v_mail"], "ssl" => $form["v_ssl"]],
			$form["v_ip"],
		);
		if ($site["steps"][0]["state"] === "failed") {
			// Nothing was created, so the form stays open with the reason
			$errors["v_domain"] = $site["steps"][0]["note"];
		} else {
			$_SESSION["created"] = [
				"type" => "site",
				"user" => $user_plain,
				"password" => "",
				"domain" => $form["v_domain"],
				"site" => $form["v_domain"],
				"ip" => $site["ip"],
				"steps" => $site["steps"],
			];
			header("Location: /add/done/");
			exit();
		}
	}
}

// Render page
render_page($user, $TAB, "new_site");
