<?php
// Adds a name to a customer's website: a domain that opens the same site, or a subdomain with its own folder

ob_start();
$TAB = "WEB";

// Main include
include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

$account = get_user_data($user_plain)[$user_plain];
$rows = panel_read("v-list-web-domains", $user_plain);
$main = main_site($rows);
if (!has_single_site($account) || $main === null) {
	header("Location: " . (can_manage_main_site() ? "/add/web/" : "/list/web/"));
	exit();
}

$is_subdomain = ($_GET["type"] ?? "") === "subdomain";
$parents = [$main, ...added_domains($main, $rows[$main])];
$form = [
	"v_domain" => "",
	"v_parent" => $main,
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
		"v_parent" => (string) ($_POST["v_parent"] ?? $main),
		"v_dns" => !empty($_POST["v_dns"]),
		"v_mail" => !empty($_POST["v_mail"]),
		"v_ssl" => !empty($_POST["v_ssl"]),
	];
	$domain = $form["v_domain"];
	if ($is_subdomain) {
		// WHY: subdomains only belong under the customer's own names, never under a posted one
		if (!in_array($form["v_parent"], $parents, true)) {
			$form["v_parent"] = $main;
		}
		$suffix = "." . $form["v_parent"];
		// "blog.example.com" typed in full means the same as "blog"
		$form["v_domain"] = str_ends_with($domain, $suffix)
			? substr($domain, 0, -strlen($suffix))
			: $domain;
		$domain = $form["v_domain"] . $suffix;
	}

	if ($is_subdomain && (!is_site_domain($domain) || $form["v_domain"] === "")) {
		$errors["v_domain"] = _("Enter a name such as blog");
	} elseif (!$is_subdomain && !is_site_domain($domain)) {
		$errors["v_domain"] = _("Enter a domain such as example.com");
	} elseif (!$is_subdomain && in_array($domain, $parents, true)) {
		$errors["v_domain"] = _("This domain already opens your website");
	} else {
		$site = $is_subdomain
			? add_subdomain($user_plain, $domain, $form["v_parent"], $rows[$main], $form["v_ssl"])
			: add_site_domain($user_plain, $domain, $main, $rows[$main], [
				"dns" => $form["v_dns"],
				"mail" => $form["v_mail"],
				"ssl" => $form["v_ssl"],
			]);
		if ($site["steps"][0]["state"] === "failed") {
			// Nothing was created, so the form stays open with the reason
			$errors["v_domain"] = $site["steps"][0]["note"];
		} else {
			$_SESSION["created"] = [
				"type" => $is_subdomain ? "subdomain" : "domain",
				"user" => $user_plain,
				"password" => "",
				"domain" => $domain,
				"site" => $is_subdomain ? $domain : $main,
				"ip" => $site["ip"],
				"steps" => $site["steps"],
			];
			header("Location: /add/done/");
			exit();
		}
	}
}

// Render page
render_page($user, $TAB, "new_domain");
