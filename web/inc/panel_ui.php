<?php
// View helpers for the panel: text, numbers, icons, menu, page titles, tools and list data

/** The account's theme; everything except "dark" uses the light colours. */
function ui_theme(): string {
	$theme = $_SESSION["userTheme"] ?? "" ?: $_SESSION["THEME"] ?? "";
	return $theme === "dark" ? "dark" : "light";
}

// #region Text and numbers
/** Translated text, already escaped for HTML; extra arguments fill the %s placeholders. */
function ui_text(string $text, string|int ...$values): string {
	return tohtml($values === [] ? _($text) : sprintf(_($text), ...$values));
}

/** @return array{0: string, 1: string} amount and unit for a size in megabytes */
function ui_size(string|int|float $megabytes): array {
	if ($megabytes === "unlimited") {
		return [ui_text("Unlimited"), ""];
	}
	$size = (float) $megabytes;
	$units = ["MB", "GB", "TB"];
	while ($size >= 1000 && count($units) > 1) {
		$size /= 1024;
		array_shift($units);
	}
	return [(string) round($size, $size < 100 ? 1 : 0), ui_text($units[0])];
}

function ui_size_text(string|int|float $megabytes): string {
	return trim(implode(" ", ui_size($megabytes)));
}

/** Quota behind an amount: "of 50 GB", "of 25", or "Unlimited". */
function ui_of_limit(string $limit, bool $isSize = true): string {
	if ($limit === "unlimited") {
		return ui_text("Unlimited");
	}
	return ui_text("of %s", $isSize ? ui_size_text($limit) : $limit);
}

/** Date such as "25 Dec 2026". */
function ui_date(string $date): string {
	$time = strtotime($date);
	return $time === false ? "–" : date("j M Y", $time);
}

/** Decorative icon from the sprite; the text next to it carries the meaning. */
function ui_icon(string $name, string $class = ""): string {
	$class = trim("icon $class");
	// The build number makes browsers fetch the icon file again when it changes
	$href = "/images/icons.svg?" . JS_LATEST_UPDATE . "#" . $name;
	return "<svg class=\"$class\" aria-hidden=\"true\"><use href=\"$href\"></use></svg>";
}
// #endregion

// #region Menu and tools
/** Hides features the server lacks or the account's package does not include. */
function ui_features(array $account): array {
	$has = fn(string $system, string $limit): bool => !empty($_SESSION[$system]) &&
		$account[$limit] != "0";
	$isAdmin = $_SESSION["userContext"] === "admin";
	$look = $_SESSION["look"] ?? "";
	$isProtectedAdmin =
		$isAdmin &&
		$look !== "" &&
		$look === $_SESSION["ROOT_USER"] &&
		$_SESSION["POLICY_SYSTEM_PROTECTED_ADMIN"] === "yes";
	return [
		"web" => $has("WEB_SYSTEM", "WEB_DOMAINS"),
		"dns" => $has("DNS_SYSTEM", "DNS_DOMAINS"),
		"mail" => $has("MAIL_SYSTEM", "MAIL_DOMAINS"),
		"db" => $has("DB_SYSTEM", "DATABASES"),
		"cron" => $has("CRON_SYSTEM", "CRON_JOBS"),
		"backup" =>
			!empty($_SESSION["BACKUP_SYSTEM"]) &&
			($account["BACKUPS"] != "0" ||
				$account["U_BACKUPS"] != "0" ||
				$account["BACKUPS_INCREMENTAL"] === "yes"),
		"files" => ($_SESSION["FILE_MANAGER"] ?? "") === "true" && !$isProtectedAdmin,
		"terminal" =>
			($_SESSION["WEB_TERMINAL"] ?? "") === "true" &&
			!$isProtectedAdmin &&
			$_SESSION["login_shell"] !== "nologin",
		"apps" => ($_SESSION["PLUGIN_APP_INSTALLER"] ?? "") !== "false",
		"customers" => $isAdmin && $look === "",
		"server" => $isAdmin && $look === "" && $_SESSION["POLICY_SYSTEM_HIDE_SERVICES"] !== "yes",
	];
}

/** @return array<string, array<int, array>> menu entries by group title */
function ui_menu(array $account): array {
	$features = ui_features($account);
	$single = has_single_site($account);
	$entry = fn(string $id, string $label, string $icon, string $href, ?string $count = null) => [
		"id" => $id,
		"label" => $label,
		"icon" => $icon,
		"href" => $href,
		"count" => $count,
	];
	$management = [
		$features["customers"]
			? $entry("USER", "Customers", "customers", "/list/user/", $account["U_USERS"])
			: null,
		$features["customers"] ? $entry("PACKAGE", "Packages", "package", "/list/package/") : null,
		$features["server"] ? $entry("SERVER", "Server", "server", "/list/server/") : null,
	];
	$groups = [
		// Administrators come for their customers first, the way WHM opens
		"Management" => $management,
		$features["customers"] ? "My account" : "" => [
			$entry("DASHBOARD", "Dashboard", "home", "/list/dashboard/"),
			$features["web"]
				? $entry(
					"WEB",
					$single ? "Domains" : "Sites",
					"site",
					"/list/web/",
					$single ? null : $account["U_WEB_DOMAINS"],
				)
				: null,
			$features["files"] ? $entry("FM", "Files", "files", "/fm/") : null,
			$features["mail"]
				? $entry("MAIL", "Email", "mail", "/list/mail/", $account["U_MAIL_ACCOUNTS"])
				: null,
			$features["db"]
				? $entry("DB", "Databases", "database", "/list/db/", $account["U_DATABASES"])
				: null,
			$features["dns"]
				? $entry(
					"DNS",
					$single ? "DNS records" : "Domains & DNS",
					"dns",
					"/list/dns/",
					$account["U_DNS_DOMAINS"],
				)
				: null,
			$features["backup"] ? $entry("BACKUP", "Backups", "backup", "/list/backup/") : null,
		],
		"Advanced" => [
			$features["cron"] ? $entry("CRON", "Scheduled tasks", "clock", "/list/cron/") : null,
			$entry("STATS", "Statistics", "chart", "/list/stats/"),
			$features["terminal"]
				? $entry("TERMINAL", "Terminal", "terminal", "/list/terminal/")
				: null,
		],
	];
	return array_filter(array_map(fn($items) => array_values(array_filter($items)), $groups));
}

/**
 * Title and menu position of a page.
 *
 * @return array{menu: string, section: string, href: string, title: string, object: string, isList: bool, create: ?array}
 */
function ui_heading(string $tab, string $page, array $openAccount): array {
	$single = has_single_site($openAccount);
	$ownAccount = $_SESSION["userContext"] !== "admin" || ($_SESSION["look"] ?? "") !== "";
	$server = ["SERVER", "Server", "/list/server/"];
	$account = $ownAccount
		? ["DASHBOARD", "Dashboard", "/list/dashboard/"]
		: ["USER", "Customers", "/list/user/"];
	[$menu, $section, $href] = match ($tab) {
		"DASHBOARD" => ["DASHBOARD", "Dashboard", "/list/dashboard/"],
		"WEB" => ["WEB", $single ? "Domains" : "Sites", "/list/web/"],
		"DNS" => ["DNS", $single ? "DNS records" : "Domains & DNS", "/list/dns/"],
		"MAIL" => ["MAIL", "Email", "/list/mail/"],
		"DB" => ["DB", "Databases", "/list/db/"],
		"CRON" => ["CRON", "Scheduled tasks", "/list/cron/"],
		"BACKUP" => ["BACKUP", "Backups", "/list/backup/"],
		"STATS" => ["STATS", "Statistics", "/list/stats/"],
		"TERMINAL" => ["TERMINAL", "Terminal", "/list/terminal/"],
		"PACKAGE" => ["PACKAGE", "Packages", "/list/package/"],
		"SERVER", "RRD" => $server,
		"UPDATES" => ["SERVER", "Updates", "/list/updates/"],
		"FIREWALL" => ["SERVER", "Firewall", "/list/firewall/"],
		"IP" => ["SERVER", "IP addresses", "/list/ip/"],
		"LOG" => ["LOG", "Activity log", "/list/log/"],
		"SEARCH" => ["", "Search results", "/search/"],
		default => $account,
	};
	// Lists whose name differs from their section
	$titles = [
		"list_dns_rec" => "DNS records",
		"list_mail_acc" => "Mailboxes",
		"list_mail_dns" => "DNS records for email",
		"list_weblog" => "Logs",
		"list_backup_detail" => "Restore a backup",
		"list_backup_detail_incremental" => "Restore a snapshot",
		"list_backup_incremental" => "Snapshots",
		"list_files_incremental" => "Files in the snapshot",
		"list_backup_exclusions" => "Backup exclusions",
		"list_firewall_banlist" => "Banned IP addresses",
		"list_firewall_ipset" => "IP lists",
		"list_access_keys" => "Access keys",
		"list_key" => "SSH keys",
		"list_log_auth" => "Login history",
		"list_rrd" => "Usage charts",
		"list_server_info" => "Server reports",
		"list_server_preview" => "Preview features",
	];
	// These print their own heading, like the forms do
	$isForm = in_array(
		$page,
		["list_access_key", "list_dns_public", "list_webapps", "list_ssl"],
		true,
	);
	$object = in_array(
		$page,
		["list_dns_rec", "list_mail_acc", "list_mail_dns", "list_weblog"],
		true,
	)
		? (string) ($_GET["domain"] ?? "")
		: "";
	return [
		"menu" => $menu,
		"section" => $section,
		"href" => $href,
		"title" => $titles[$page] ?? $section,
		"object" => $object,
		"isList" =>
			!$isForm &&
			(str_starts_with($page, "list_") ||
				in_array($page, ["dashboard", "sites", "domains", "customers"], true)),
		"create" => match ($page) {
			"customers" => ["New customer", "/add/user/"],
			"dashboard", "sites" => $single
				? ["Add domain", "/add/domain/"]
				: ["New site", "/add/web/"],
			default => null,
		},
	];
}

/** @return array<string, array<int, array>> popular tools by task, the way cPanel groups them */
function ui_tools(array $account, bool $readOnly): array {
	$features = ui_features($account);
	$tool = fn(
		bool $show,
		string $label,
		string $icon,
		string $href,
		bool $write = false,
	) => $show && !($write && $readOnly)
		? ["label" => $label, "icon" => $icon, "href" => $href]
		: null;
	$single = has_single_site($account);
	$groups = [
		$single ? "Domains" : "Sites" => [
			$tool(
				$features["web"],
				$single ? "Add domain" : "New site",
				"add",
				$single ? "/add/domain/" : "/add/web/",
				true,
			),
			$tool(
				$features["web"] && $single,
				"Add subdomain",
				"add",
				"/add/domain/?type=subdomain",
				true,
			),
			$tool(
				$features["web"],
				$single ? "Manage domains" : "Manage sites",
				"site",
				"/list/web/",
			),
			$tool($features["dns"], "DNS records", "dns", "/list/dns/"),
		],
		"Files & backups" => [
			$tool($features["files"], "File manager", "files", "/fm/"),
			$tool($features["backup"], "Backups", "backup", "/list/backup/"),
			$tool($features["terminal"], "Terminal", "terminal", "/list/terminal/"),
		],
		"Email" => [
			$tool($features["mail"], "Mailboxes", "mail", "/list/mail/"),
			$tool($features["mail"], "New mail domain", "add", "/add/mail/", true),
		],
		"Databases" => [
			$tool($features["db"], "Databases", "database", "/list/db/"),
			$tool($features["db"], "New database", "add", "/add/db/", true),
		],
		"Reports & tasks" => [
			$tool(true, "Statistics", "chart", "/list/stats/"),
			$tool(true, "Activity log", "log", "/list/log/"),
			$tool($features["cron"], "Scheduled tasks", "clock", "/list/cron/"),
		],
	];
	return array_filter(array_map(fn($items) => array_values(array_filter($items)), $groups));
}
// #endregion

// #region Sites
/** Everything the templates show about one website, including its action links. */
function ui_site(string $domain, array $row, array $context): array {
	$token = $_SESSION["token"];
	$link = fn(string $path, array $query = []): string => $path .
		"?" .
		http_build_query(["domain" => $domain, "token" => $token] + $query);
	$suspended = $row["SUSPENDED"] === "yes";
	$ssl = $row["SSL"] === "yes";
	$writable = !$context["readOnly"];
	// Customers do not suspend or delete their only website
	$removable = $writable && $domain !== $context["locked"];
	$features = $context["features"];
	$scheme = $ssl ? "https" : "http";
	$ip = $context["ips"][$row["IP"]]["NAT"] ?? "";
	$aliases = array_filter(
		array_map("trim", explode(",", $row["ALIAS"] ?? "")),
		fn($alias) => $alias !== "" && $alias !== "www.$domain",
	);
	$action = fn(
		bool $show,
		string $id,
		string $label,
		string $icon,
		string $href,
		array $more = [],
	) => $show ? ["id" => $id, "label" => $label, "icon" => $icon, "href" => $href] + $more : null;
	$confirm = fn(string $title, string $message): array => [
		"confirmTitle" => $title,
		"confirmMessage" => $message,
	];

	return [
		"name" => $domain,
		"input" => "domain[]",
		"letter" => mb_strtoupper(mb_substr($domain, 0, 1)),
		"tone" => (crc32($domain) % 6) + 1,
		"suspended" => $suspended,
		"ssl" => $ssl,
		"status" => $suspended ? "Suspended" : ($ssl ? "Active" : "No SSL"),
		"state" => $suspended ? "off" : ($ssl ? "ok" : "warn"),
		"disk" => (int) $row["U_DISK"],
		"bandwidth" => (int) $row["U_BANDWIDTH"],
		"php" => str_replace(["PHP-", "_"], ["", "."], $row["BACKEND"] ?? ""),
		"ip" => $ip !== "" ? $ip : $row["IP"],
		"aliases" => array_values($aliases),
		"search" => array_values($aliases),
		"created" => $row["DATE"],
		"createdAt" => strtotime($row["DATE"] . " " . $row["TIME"]),
		"url" => "$scheme://$domain/",
		"link" => $writable && !$suspended ? $link("/edit/web/") : null,

		// The shortcuts people open a site for
		"shortcuts" => array_values(
			array_filter([
				$action(
					$features["files"],
					"files",
					"Files",
					"files",
					"/fm/#/?cd=" . rawurlencode("/web/$domain/public_html"),
				),
				$action(
					$features["mail"],
					"mail",
					"Email",
					"mail",
					in_array($domain, $context["mailDomains"], true)
						? $link("/list/mail/")
						: "/list/mail/",
				),
				$action($features["db"], "db", "Databases", "database", "/list/db/"),
				$action(
					$writable && !$suspended && $features["apps"],
					"apps",
					"Install app",
					"app",
					"/add/webapp/?" . http_build_query(["domain" => $domain]),
				),
				$action($writable && !$suspended, "ssl", "SSL", "shield", $link("/edit/web/")),
			]),
		),

		// The rest, behind the "more" button
		"menu" => array_values(
			array_filter([
				$action(
					$writable && !$suspended,
					"enter",
					"Settings",
					"settings",
					$link("/edit/web/"),
				),
				$action(
					!empty($row["STATS"]),
					"w",
					"Visitor statistics",
					"chart",
					"$scheme://$domain/vstats/",
					[
						"external" => true,
					],
				),
				$action(
					$writable,
					"l",
					"Logs",
					"log",
					"/list/web-log/?" .
						http_build_query(["domain" => $domain, "type" => "access"]) .
						"#",
				),
				$action(
					$writable && !$suspended,
					"",
					"Download copy",
					"download",
					"/download/site/?" . http_build_query(["site" => $domain, "token" => $token]),
				),
				$suspended
					? $action(
						$removable,
						"s",
						"Unsuspend",
						"play",
						$link("/unsuspend/web/"),
						$confirm("Unsuspend", "Are you sure you want to unsuspend domain %s?"),
					)
					: $action(
						$removable,
						"s",
						"Suspend",
						"pause",
						$link("/suspend/web/"),
						$confirm("Suspend", "Are you sure you want to suspend domain %s?"),
					),
				$action(
					$removable,
					"delete",
					"Delete",
					"trash",
					$link("/delete/web/"),
					["danger" => true] +
						$confirm("Delete", "Are you sure you want to delete domain %s?"),
				),
			]),
		),
	];
}

/** @return array<int, array> view data for every row of v-list-web-domains */
function ui_sites(
	array $rows,
	array $account,
	array $mailDomains,
	array $ips,
	bool $readOnly,
): array {
	$context = [
		"features" => ui_features($account),
		"mailDomains" => $mailDomains,
		"ips" => $ips,
		"readOnly" => $readOnly,
		"locked" => has_single_site($account) && !can_manage_main_site() ? main_site($rows) : null,
	];
	return array_map(
		fn($domain, $row) => ui_site((string) $domain, $row, $context),
		array_keys($rows),
		$rows,
	);
}

/**
 * Domains that open the customer's website, shown with the same list pieces as sites.
 *
 * @param string[] $sslNames names the certificate of the website covers
 * @return array<int, array>
 */
function ui_added_domains(string $site, array $row, array $sslNames, bool $readOnly): array {
	$suspended = $row["SUSPENDED"] === "yes";
	return array_map(function (string $domain) use ($sslNames, $readOnly, $suspended): array {
		$ssl = in_array($domain, $sslNames, true);
		$query = "?" . http_build_query(["domain" => $domain, "token" => $_SESSION["token"]]);
		return [
			"name" => $domain,
			"link" => null,
			"url" => ($ssl ? "https" : "http") . "://$domain/",
			"status" => $suspended ? "Suspended" : ($ssl ? "Active" : "No SSL"),
			"state" => $suspended ? "off" : ($ssl ? "ok" : "warn"),
			"menu" => $readOnly
				? []
				: array_values(
					array_filter([
						$ssl || $suspended
							? null
							: [
								"id" => "",
								"label" => "Turn on SSL",
								"icon" => "shield",
								"href" => "/update/ssl/$query",
							],
						[
							"id" => "delete",
							"label" => "Remove",
							"icon" => "trash",
							"href" => "/delete/domain/$query",
							"danger" => true,
							"confirmTitle" => "Remove",
							"confirmMessage" =>
								"Remove %s from the website? Its DNS records and mailboxes stay.",
						],
					]),
				),
		];
	}, added_domains($site, $row));
}

/** @return array<int, array{text: string, href: string, action: string}> things worth fixing */
function ui_alerts(array $sites, array $account, ?string $lastBackup): array {
	$alerts = [];
	foreach (
		["DISK_QUOTA" => "Disk space is %s%% full", "BANDWIDTH" => "Bandwidth is %s%% used"]
		as $limit => $text
	) {
		$percent = (int) get_percentage($account["U_" . strtok($limit, "_")], $account[$limit]);
		if ($percent >= 80) {
			$alerts[] = [
				"text" => ui_text($text, $percent),
				"href" => "/list/stats/",
				"action" => "View usage",
			];
		}
	}
	foreach ($sites as $site) {
		if ($site["state"] === "warn" && $site["link"] !== null) {
			$alerts[] = [
				"text" => ui_text("%s has no SSL certificate", $site["name"]),
				"href" => $site["link"],
				"action" => "Turn on SSL",
			];
		}
	}
	if ($lastBackup === null && ui_features($account)["backup"]) {
		$alerts[] = [
			"text" => ui_text("There is no backup yet"),
			"href" => "/list/backup/",
			"action" => "Backups",
		];
	}
	return $alerts;
}
// #endregion

// #region Customers
/** One row of the customers list; the name opens the account, the way WHM does. */
function ui_customer(string $name, array $row, string $current): array {
	$token = $_SESSION["token"];
	$query = fn(array $values): string => "?" . http_build_query($values + ["token" => $token]);
	$isOwn = $name === $current;
	$isRoot = $name === $_SESSION["ROOT_USER"];
	$suspended = $row["SUSPENDED"] === "yes";
	$settings = $isOwn
		? "/edit/user/" . $query(["user" => $name])
		: "/login/" . $query(["loginas" => $name, "edit_link" => "/edit/user/"]);
	$canEdit = !$isRoot || $_SESSION["user"] === $_SESSION["ROOT_USER"];
	$canRemove = !$isRoot && !$isOwn;
	$canOpenFiles =
		($_SESSION["FILE_MANAGER"] ?? "") === "true" &&
		!($isRoot && !$isOwn && $_SESSION["POLICY_SYSTEM_PROTECTED_ADMIN"] === "yes");
	$action = fn(string $id, string $label, string $icon, string $href, array $more = []) => [
		"id" => $id,
		"label" => $label,
		"icon" => $icon,
		"href" => $href,
	] + $more;
	$change = $suspended ? "Unsuspend" : "Suspend";

	return [
		"name" => $name,
		"input" => "user[]",
		"letter" => mb_strtoupper(mb_substr($name, 0, 1)),
		"tone" => (crc32($name) % 6) + 1,
		"contact" => $row["NAME"],
		"email" => $row["CONTACT"],
		"package" => $row["PACKAGE"],
		"packageLink" =>
			$row["PACKAGE"] === "system"
				? null
				: "/edit/package/" . $query(["package" => $row["PACKAGE"]]),
		"sites" => $row["U_WEB_DOMAINS"],
		"suspended" => $suspended,
		"status" => $suspended ? "Suspended" : "Active",
		"state" => $suspended ? "off" : "ok",
		"disk" => (int) $row["U_DISK"],
		"diskLimit" => $row["DISK_QUOTA"],
		"bandwidth" => (int) $row["U_BANDWIDTH"],
		"bandwidthLimit" => $row["BANDWIDTH"],
		"search" => [$row["NAME"], $row["CONTACT"], $row["PACKAGE"]],
		"createdAt" => strtotime($row["DATE"] . " " . $row["TIME"]),
		"link" => $isOwn ? "/list/dashboard/" : "/login/" . $query(["loginas" => $name]),
		"shortcuts" => array_values(
			array_filter([
				$canOpenFiles
					? $action("files", "Files", "files", ui_open_url($name, "files"))
					: null,
				$isOwn
					? null
					: $action("login", "Log in", "login", "/login/" . $query(["loginas" => $name])),
			]),
		),
		"menu" => array_values(
			array_filter([
				$canEdit ? $action("enter", "Settings", "settings", $settings) : null,
				!$suspended && ($row["ROLE"] === "admin" || $row["U_WEB_DOMAINS"] === "0")
					? $action("", "New site", "add", ui_open_url($name, "site"))
					: null,
				$canRemove
					? $action(
						"s",
						$change,
						$suspended ? "play" : "pause",
						"/" . strtolower($change) . "/user/" . $query(["user" => $name]),
						[
							"confirmTitle" => $change,
							"confirmMessage" =>
								"Are you sure you want to " . strtolower($change) . " user %s?",
						],
					)
					: null,
				$canRemove
					? $action(
						"delete",
						"Delete",
						"trash",
						"/delete/user/" . $query(["user" => $name]),
						[
							"danger" => true,
							"confirmTitle" => "Delete",
							"confirmMessage" => "Are you sure you want to delete user %s?",
						],
					)
					: null,
			]),
		),
	];
}

/** @return array<int, array> rows of v-list-users this administrator may see */
function ui_customers(array $rows, string $current): array {
	if (
		$_SESSION["POLICY_SYSTEM_HIDE_ADMIN"] === "yes" &&
		$_SESSION["user"] !== $_SESSION["ROOT_USER"]
	) {
		unset($rows[$_SESSION["ROOT_USER"]]);
	}
	return array_map(
		fn($name, $row) => ui_customer((string) $name, $row, $current),
		array_keys($rows),
		$rows,
	);
}

/** Limits of a package in a few words, for the new customer form. */
function ui_package_limits(array $package): array {
	$count = fn(string $limit): string => $package[$limit] === "unlimited"
		? ui_text("Unlimited")
		: tohtml($package[$limit]);
	return [
		"Disk space" => ui_size_text($package["DISK_QUOTA"]),
		"Bandwidth" => ui_size_text($package["BANDWIDTH"]),
		// The website itself takes the first one
		"Subdomains" =>
			$package["WEB_DOMAINS"] === "unlimited"
				? ui_text("Unlimited")
				: (string) max(0, (int) $package["WEB_DOMAINS"] - 1),
		"Mailboxes per domain" => $count("MAIL_ACCOUNTS"),
		"Databases" => $count("DATABASES"),
	];
}
// #endregion
