<?php
// Websites and their names: the one-site-per-customer rule, creating accounts and sites, login details
use function Hestiacp\quoteshellarg\quoteshellarg;

// #region Server commands
/** Runs a server command; returns its error message, or null when it worked. */
function panel_run(string $command, string ...$args): ?string {
	$quoted = implode(" ", array_map(fn($arg) => quoteshellarg($arg), $args));
	exec(HESTIA_CMD . "$command $quoted", $output, $code);
	if ($code === 0) {
		return null;
	}
	$message = ucfirst(preg_replace("/^Error: /", "", trim(implode(" ", $output))));
	return $message !== "" ? $message : sprintf(_("Error code: %s"), $code);
}

function panel_read(string $command, string ...$args): array {
	$quoted = implode(" ", array_map(fn($arg) => quoteshellarg($arg), [...$args, "json"]));
	return json_decode((string) shell_exec(HESTIA_CMD . "$command $quoted"), true) ?? [];
}
// #endregion

// #region Domain names
/** Accepts what people paste: "https://www.Example.com/shop" becomes "example.com". */
function site_domain(string $input): string {
	$domain = mb_strtolower(trim($input));
	$domain = preg_replace("#^[a-z]+://#", "", $domain);
	$domain = preg_replace('#[/?\#:].*$#', "", $domain);
	return rtrim(preg_replace("/^www\./", "", $domain), ".");
}

function is_site_domain(string $domain): bool {
	$label = "[\p{L}\p{N}](?:[\p{L}\p{N}-]{0,61}[\p{L}\p{N}])?";
	return strlen($domain) <= 253 && preg_match("/^(?:$label\.)+$label$/u", $domain) === 1;
}

function domain_resolves_to(string $domain, string $ip): bool {
	return gethostbyname($domain) === $ip;
}

/** Let's Encrypt only works once the domain and its www name reach this server. */
function site_points_here(string $domain, string $ip): bool {
	return domain_resolves_to($domain, $ip) && domain_resolves_to("www.$domain", $ip);
}

/** Whether any account on this server already uses the domain. */
function is_domain_taken(string $domain): bool {
	return panel_run("v-search-domain-owner", $domain) === null;
}
// #endregion

// #region One website per customer
/** Customers have one website, the way cPanel accounts do; administrators may host more. */
function has_single_site(array $account): bool {
	return $account["ROLE"] !== "admin";
}

/** Only administrators create, suspend or delete the website of a customer. */
function can_manage_main_site(): bool {
	return $_SESSION["userContext"] === "admin";
}

/**
 * The website of a customer: the first one created that is not a subdomain of another.
 *
 * @param array<string, array> $rows v-list-web-domains, oldest first
 */
function main_site(array $rows): ?string {
	$names = array_map("strval", array_keys($rows));
	foreach ($names as $name) {
		if (!array_filter($names, fn($other) => str_ends_with($name, ".$other"))) {
			return $name;
		}
	}
	return null;
}

/** @return string[] */
function site_aliases(array $row): array {
	return array_values(array_filter(array_map("trim", explode(",", $row["ALIAS"] ?? ""))));
}

/** @return string[] domains that open the website too, without the www names */
function added_domains(string $site, array $row): array {
	$aliases = site_aliases($row);
	$names = [$site, ...$aliases];
	return array_values(
		array_filter(
			$aliases,
			fn($alias) => !(
				str_starts_with($alias, "www.") && in_array(substr($alias, 4), $names, true)
			),
		),
	);
}

/** Why a posted "delete", "suspend" or "unsuspend" is refused for a site; null when it may run. */
function main_site_error(string $user, string $domain, string $action): ?string {
	if (!has_single_site(get_user_data($user)[$user])) {
		return null;
	}
	$rows = panel_read("v-list-web-domains", $user);
	// WHY: the commands accept other spellings of a name, so only an exact, known name passes
	if (!isset($rows[$domain])) {
		return _("This domain does not exist in the account");
	}
	if (main_site($rows) !== $domain) {
		return null;
	}
	if (!can_manage_main_site()) {
		return _("Only the administrator can change the main website");
	}
	// WHY: a subdomain that is left behind would take the place of the website
	return $action === "delete" && count($rows) > 1
		? _("Delete the subdomains first, then the website")
		: null;
}
// #endregion

/** One line of the "what happened" list on the result page. */
function site_step(string $label, ?string $error, string $done = ""): array {
	return [
		"label" => $label,
		"state" => $error === null ? "done" : "failed",
		"note" => $error ?? $done,
	];
}

/** Behind NAT the outside world needs the public address. */
function public_ip(string $user, string $ip): string {
	return trim(panel_read("v-list-user-ips", $user)[$ip]["NAT"] ?? "") ?: $ip;
}

/**
 * DNS zone and mail domain of a new domain, as far as the server and the package allow them.
 *
 * @param array{dns: bool, mail: bool, ssl: bool} $wanted
 * @return array<int, array{label: string, state: string, note: string}>
 */
function add_domain_services(string $user, string $domain, array $wanted, string $ip): array {
	$account = panel_read("v-list-user", $user)[$user] ?? [];
	$allows = fn(string $system, string $limit): bool => !empty($_SESSION[$system]) &&
		($account[$limit] ?? "0") !== "0";
	$steps = [];
	if ($wanted["dns"] && $allows("DNS_SYSTEM", "DNS_DOMAINS")) {
		$nameservers = array_fill(0, 8, "");
		$steps[] = site_step(
			"DNS",
			panel_run("v-add-dns-domain", $user, $domain, $ip, ...$nameservers, ...["no"]),
		);
	}
	if ($wanted["mail"] && $allows("MAIL_SYSTEM", "MAIL_DOMAINS")) {
		$steps[] = site_step("Email", panel_run("v-add-mail-domain", $user, $domain));
	}
	return $steps;
}

/** SSL line of the result: requested now, or waiting for the domain to point here. */
function ssl_step(bool $pointsHere, callable $request): array {
	return $pointsHere
		? site_step(
			"SSL",
			$request(),
			_("The certificate is being issued and will be active in a few minutes"),
		)
		: [
			"label" => "SSL",
			"state" => "waiting",
			"note" => _("Turn it on after the domain points to this server"),
		];
}

/** Certificate for a website and those of its other names that reach this server; returns the error. */
function request_ssl(string $user, string $site, array $row, string $ip): ?string {
	// WHY: one name that does not resolve makes Let's Encrypt refuse the whole certificate
	$aliases = site_aliases($row);
	$names = array_filter($aliases, fn($alias) => domain_resolves_to($alias, $ip));
	if ($names === [] && $aliases !== []) {
		// The command would fall back to every alias, and that request is refused
		return sprintf(_("%s does not point to this server yet"), $aliases[0]);
	}
	return panel_run("v-schedule-letsencrypt-domain", $user, $site, implode(",", $names));
}

/**
 * Creates the website and, when wanted, its DNS zone, mail domain and SSL certificate.
 *
 * @param array{dns: bool, mail: bool, ssl: bool} $wanted
 * @return array{ip: string, steps: array<int, array{label: string, state: string, note: string}>}
 */
function create_site(string $user, string $domain, array $wanted, string $ip = ""): array {
	$ips = panel_read("v-list-user-ips", $user);
	$ip = isset($ips[$ip]) ? $ip : (string) array_key_first($ips);
	$publicIp = trim($ips[$ip]["NAT"] ?? "") ?: $ip;

	// WHY: checked before the DNS zone exists, because this server would then answer for the domain itself
	$pointsHere = $wanted["ssl"] && site_points_here($domain, $publicIp);

	$steps = [site_step("Website", panel_run("v-add-web-domain", $user, $domain, $ip))];
	if ($steps[0]["state"] === "failed") {
		return ["ip" => $publicIp, "steps" => $steps];
	}
	array_push($steps, ...add_domain_services($user, $domain, $wanted, $publicIp));
	if ($wanted["ssl"]) {
		$steps[] = ssl_step(
			$pointsHere,
			fn() => panel_run("v-schedule-letsencrypt-domain", $user, $domain),
		);
	}
	return ["ip" => $publicIp, "steps" => $steps];
}

/**
 * Lets another domain open the customer's website.
 *
 * @param array{dns: bool, mail: bool, ssl: bool} $wanted
 * @return array{ip: string, steps: array<int, array{label: string, state: string, note: string}>}
 */
function add_site_domain(
	string $user,
	string $domain,
	string $site,
	array $row,
	array $wanted,
): array {
	$ip = public_ip($user, $row["IP"]);
	// WHY: checked before the DNS zone exists, see create_site()
	$pointsHere =
		$wanted["ssl"] && site_points_here($domain, $ip) && domain_resolves_to($site, $ip);
	$names = "$domain,www.$domain";

	$steps = [
		site_step(
			"Website",
			panel_run("v-add-web-domain-alias", $user, $site, $names),
			sprintf(_("Opens %s"), $site),
		),
	];
	if ($steps[0]["state"] === "failed") {
		return ["ip" => $ip, "steps" => $steps];
	}
	array_push($steps, ...add_domain_services($user, $domain, $wanted, $ip));
	if ($wanted["ssl"]) {
		$row["ALIAS"] = trim($row["ALIAS"] . ",$names", ",");
		$steps[] = ssl_step($pointsHere, fn() => request_ssl($user, $site, $row, $ip));
	}
	return ["ip" => $ip, "steps" => $steps];
}

/**
 * Creates a subdomain with its own folder and points it here when the zone is on this server.
 *
 * @return array{ip: string, steps: array<int, array{label: string, state: string, note: string}>}
 */
function add_subdomain(string $user, string $domain, string $parent, array $row, bool $ssl): array {
	$ip = public_ip($user, $row["IP"]);
	// No "www" name: nobody types www.blog.example.com
	$error = panel_run("v-add-web-domain", $user, $domain, $row["IP"], "yes", "none");
	$steps = [site_step("Website", $error)];
	if ($error !== null) {
		return ["ip" => $ip, "steps" => $steps];
	}
	$zones = empty($_SESSION["DNS_SYSTEM"]) ? [] : panel_read("v-list-dns-domains", $user);
	if (isset($zones[$parent])) {
		$name = substr($domain, 0, -strlen(".$parent"));
		$records = array_column(panel_read("v-list-dns-records", $user, $parent), "RECORD");
		$steps[] = site_step(
			"DNS",
			in_array($name, $records, true)
				? null
				: panel_run("v-add-dns-record", $user, $parent, $name, "A", $ip),
		);
	}
	if ($ssl) {
		$steps[] = ssl_step(
			domain_resolves_to($domain, $ip),
			fn() => panel_run("v-schedule-letsencrypt-domain", $user, $domain),
		);
	}
	return ["ip" => $ip, "steps" => $steps];
}

/**
 * Creates the login account of a customer.
 *
 * @param array<string, string> $form
 * @return string|null error message; the account does not exist when there is one
 */
function create_account(array $form): ?string {
	// WHY: the command reads the password from a file, so it never shows up in the process list
	$passwordFile = tempnam("/tmp", "vst");
	file_put_contents($passwordFile, $form["v_password"] . "\n");
	$error = panel_run(
		"v-add-user",
		$form["v_username"],
		$passwordFile,
		$form["v_email"],
		$form["v_package"],
		$form["v_name"] !== "" ? $form["v_name"] : $form["v_username"],
	);
	if (file_exists($passwordFile)) {
		unlink($passwordFile);
	}
	return $error;
}

/** Applies the choices v-add-user has no arguments for; returns the first error. */
function set_account_options(array $form): ?string {
	return panel_run("v-change-user-language", $form["v_username"], $form["v_language"]) ??
		(panel_run("v-change-user-role", $form["v_username"], $form["v_role"]) ??
			($form["v_login_disabled"]
				? panel_run(
					"v-change-user-config-value",
					$form["v_username"],
					"LOGIN_DISABLED",
					"yes",
				)
				: null));
}

/** Address of this panel as the browser sees it, with its port. */
function panel_host(): string {
	$hostname = get_hostname();
	if (!$hostname) {
		return $_SERVER["HTTP_HOST"];
	}
	preg_match('/^(\[[^\]]*\]|[^:]*)(:\d{1,5})?$/', $_SERVER["HTTP_HOST"], $parts);
	$port = ($parts[1] ?? "") === $hostname ? $parts[2] ?? "" : ":" . $_SERVER["SERVER_PORT"];
	return $hostname . $port;
}

/**
 * Sends the login details, using the server's own "account_ready" template when there is one.
 *
 * @param array<string, string> $form login of the customer, with the website and its nameservers
 */
function send_welcome_email(array $form): bool {
	putenv("LANGUAGE=" . $form["v_language"]);
	$name = $form["v_name"] !== "" ? $form["v_name"] : $form["v_username"];
	$subject = "";
	$template = get_email_template("account_ready", $form["v_language"]);
	if (!empty($template)) {
		if (preg_match("/<subject>(.*?)<\/subject>/si", $template, $matches)) {
			$subject = str_replace(
				["{{hostname}}", "{{appname}}", "{{user}}", "{{name}}"],
				[get_hostname(), $_SESSION["APP_NAME"], $form["v_username"], $name],
				$matches[1],
			);
			$template = str_replace($matches[0], "", $template);
		}
	} else {
		$template = _(
			"Hello {{name}},\n" .
				"\n" .
				"Your account has been created and ready to use.\n" .
				"\n" .
				"https://{{hostname}}/login/\n" .
				"Username: {{user}}\n" .
				"Password: {{password}}\n" .
				"\n" .
				"Best regards,\n" .
				"\n" .
				"--\n" .
				"{{appname}}",
		);
		// Added here, so the translations of the text above keep working
		$lines = array_filter([
			$form["domain"] !== "" ? _("Website") . ": {{domain}}" : "",
			$form["nameservers"] !== "" ? _("Nameservers") . ": {{nameservers}}" : "",
		]);
		$template = str_replace(
			"{{password}}",
			implode("\n", ["{{password}}", ...$lines]),
			$template,
		);
	}
	if ($subject === "") {
		$subject = str_replace(
			["{{subject}}", "{{hostname}}", "{{appname}}"],
			[
				sprintf(_("Welcome to %s"), $_SESSION["APP_NAME"]),
				get_hostname(),
				$_SESSION["APP_NAME"],
			],
			$_SESSION["SUBJECT_EMAIL"],
		);
	}
	$text = translate_email($template, [
		"name" => htmlentities($name),
		"user" => htmlentities($form["v_username"]),
		"password" => htmlentities($form["v_password"]),
		"hostname" => htmlentities(panel_host()),
		"domain" => htmlentities($form["domain"]),
		"nameservers" => htmlentities($form["nameservers"]),
		"appname" => $_SESSION["APP_NAME"],
	]);
	$from = $_SESSION["FROM_EMAIL"] ?: "noreply@" . get_hostname();
	$fromName = $_SESSION["FROM_NAME"] ?: $_SESSION["APP_NAME"];
	$is_sent = send_email($form["v_email"], $subject, $text, $from, $fromName, $name);
	putenv("LANGUAGE=" . detect_user_language());
	return $is_sent;
}

// #region Links into an account
/** Pages that can be opened directly; unknown names give null. */
function panel_open_path(string $open, string $domain): ?string {
	if ($domain !== "" && !is_site_domain($domain)) {
		return null;
	}
	$query = http_build_query(["domain" => $domain, "token" => $_SESSION["token"]]);
	return match ($open) {
		"files" => $domain === ""
			? "/fm/"
			: "/fm/#/?cd=" . rawurlencode("/web/$domain/public_html"),
		"app" => "/add/webapp/?$query",
		"mail" => "/add/mail/?$query",
		"site" => "/add/web/?$query",
		default => null,
	};
}

/** Link to a page of any account; administrators enter the account on the way. */
function ui_open_url(string $user, string $open, string $domain = ""): string {
	$current = $_SESSION["look"] ?? "" ?: $_SESSION["user"];
	if ($user === $current) {
		return (string) panel_open_path($open, $domain);
	}
	return "/login/?" .
		http_build_query([
			"loginas" => $user,
			"token" => $_SESSION["token"],
			"open" => $open,
			"domain" => $domain,
		]);
}
// #endregion
