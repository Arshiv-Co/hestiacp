<?php
// New customer: account, website, DNS, email and SSL from one form

ob_start();
$TAB = "USER";

// Main include
include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

// Check user
if ($_SESSION["userContext"] != "admin") {
	header("Location: /list/user/");
	exit();
}

$packages = panel_read("v-list-user-packages");
$taken_names = panel_read("v-list-sys-users");
$languages = [];
foreach (panel_read("v-list-sys-languages") as $code) {
	$languages[$code] = translate_json($code);
}
asort($languages);
$roles = ["user" => "Customer", "admin" => "Administrator", "dns-cluster" => "DNS Sync User"];

$form = [
	"v_domain" => "",
	"v_username" => "",
	"v_password" => "",
	"v_email" => "",
	"v_package" => isset($packages["default"]) ? "default" : (string) array_key_first($packages),
	"v_name" => "",
	"v_language" => $_SESSION["LANGUAGE"] ?? "en",
	"v_role" => "user",
	"v_login_disabled" => false,
	"v_dns" => true,
	"v_mail" => true,
	"v_ssl" => true,
];
$errors = [];

// Check POST request
if (!empty($_POST["ok"]) && $read_only !== true) {
	// Check token
	verify_csrf($_POST);

	foreach ($form as $field => $default) {
		$value = $_POST[$field] ?? "";
		// WHY: spaces may be part of a password, everything else is trimmed
		$form[$field] = is_bool($default)
			? $value !== ""
			: ($field === "v_password"
				? $value
				: trim($value));
	}
	$form["v_domain"] = site_domain($form["v_domain"]);

	// #region Validation
	if (!isset($roles[$form["v_role"]])) {
		$form["v_role"] = "user";
	}
	// Every customer comes with a website; other roles may do without one
	if ($form["v_domain"] === "" && $form["v_role"] === "user") {
		$errors["v_domain"] = _("Enter the domain of the customer's website");
	} elseif ($form["v_domain"] !== "" && !is_site_domain($form["v_domain"])) {
		$errors["v_domain"] = _("Enter a domain such as example.com");
	} elseif ($form["v_domain"] !== "" && is_domain_taken($form["v_domain"])) {
		$errors["v_domain"] = _("This domain is already on this server");
	}
	if (!preg_match('/^[a-z0-9][-._a-z0-9]{0,28}[a-z0-9]$/i', $form["v_username"])) {
		$errors["v_username"] = _("Use 2 to 30 letters and digits");
	} elseif (
		in_array(strtolower($form["v_username"]), array_map("strtolower", $taken_names), true)
	) {
		$errors["v_username"] = _("This username is taken");
	}
	if (!validate_password($form["v_password"])) {
		$errors["v_password"] = _(
			"Use at least 8 characters with an uppercase letter, a lowercase letter and a number",
		);
	}
	if (!filter_var($form["v_email"], FILTER_VALIDATE_EMAIL)) {
		$errors["v_email"] = _("Please enter a valid email address.");
	}
	if (!isset($packages[$form["v_package"]])) {
		$errors["v_package"] = _("Choose a package");
	}
	if (!isset($languages[$form["v_language"]])) {
		$form["v_language"] = "en";
	}
	// #endregion

	if ($errors === []) {
		$account_error = create_account($form);
		if ($account_error !== null) {
			$errors["form"] = $account_error;
		}
	}

	if ($errors === []) {
		$steps = [site_step("Account", set_account_options($form))];
		$site = ["ip" => "", "steps" => []];
		if ($form["v_domain"] !== "") {
			$site = create_site($form["v_username"], $form["v_domain"], [
				"dns" => $form["v_dns"],
				"mail" => $form["v_mail"],
				"ssl" => $form["v_ssl"],
			]);
		}
		$_SESSION["created"] = [
			"type" => "customer",
			"user" => $form["v_username"],
			"password" => $form["v_password"],
			"domain" => $form["v_domain"],
			"site" => $form["v_domain"],
			"name" => $form["v_name"],
			"email" => $form["v_email"],
			"language" => $form["v_language"],
			"can_login" => !$form["v_login_disabled"],
			"ip" => $site["ip"],
			"steps" => [...$steps, ...$site["steps"]],
		];
		header("Location: /add/done/");
		exit();
	}
}

// Render page
render_page($user, $TAB, "new_customer");
