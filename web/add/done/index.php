<?php
// Result of the new customer, site, domain and subdomain forms; also emails the login to the customer

// Main include
include $_SERVER["DOCUMENT_ROOT"] . "/inc/main.php";

$created = $_SESSION["created"] ?? null;
if ($created === null) {
	header("Location: /login/");
	exit();
}
$TAB = $created["type"] === "customer" ? "USER" : "WEB";
$owner = panel_read("v-list-user", $created["user"])[$created["user"]] ?? [];
$nameservers = array_filter(array_map("trim", explode(",", $owner["NS"] ?? "")));
$has_dns =
	(array_column($created["steps"], "state", "label")["DNS"] ?? "") === "done" &&
	$nameservers !== [];

// The page still shows the password, so it sends it along; nothing on the server keeps it
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	verify_csrf($_POST);
	if (
		$_SESSION["userContext"] !== "admin" ||
		$created["type"] !== "customer" ||
		!$created["can_login"] ||
		empty($_POST["password"])
	) {
		http_response_code(400);
		exit();
	}
	$is_sent = send_welcome_email([
		"v_username" => $created["user"],
		"v_password" => (string) $_POST["password"],
		"v_email" => $created["email"],
		"v_name" => $created["name"],
		"v_language" => $created["language"],
		"domain" => $created["domain"],
		"nameservers" => $has_dns ? implode(", ", $nameservers) : "",
	]);
	http_response_code($is_sent ? 204 : 500);
	exit();
}

// Render page
render_page($user, $TAB, "created");

// The password is shown once and never kept
$_SESSION["created"]["password"] = "";
