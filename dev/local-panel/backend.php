<?php
// Stand-in for the bin/v-* commands: reads answer with demo data, writes report success

namespace LocalPanel;

const EXIT_INVALID = 2;
const EXIT_NOT_EXIST = 3;
const EXIT_EXISTS = 4;
const STATE_FILE = __DIR__ . "/.tmp/state";

/** A command that fails with its own message, like check_result in func/main.sh. */
class CommandError extends \Exception {}

/** @return array{0: int, 1: string[]} exit code and output lines */
function run(string $command): array {
	$args = parse_arguments($command);
	if (($args[0] ?? "") === "/usr/bin/sudo") {
		array_shift($args);
	}
	$name = basename(array_shift($args) ?? "");

	try {
		$result = answer($name, $args);
	} catch (CommandError $error) {
		return [$error->getCode(), ["Error: " . $error->getMessage()]];
	}
	if (is_int($result)) {
		return [$result, $result === 0 ? [] : ["Error: object does not exist"]];
	}
	return [0, $result];
}

/** @return string[]|int output lines, or an exit code */
function answer(string $name, array $args): array|int {
	return match (true) {
		$name === "hostname" => ["panel.example.test"],
		$name === "php" => ["8.3"],
		$name === "nginx" => ["configure arguments: --with-http_v3_module"],
		$name === "mktemp" => [make_temp(in_array("-d", $args, true))],
		str_starts_with($name, "v-") => command($name, $args),
		default => [],
	};
}

/** Splits a command line the way quoteshellarg() and escapeshellarg() quoted it. */
function parse_arguments(string $command): array {
	preg_match_all('/(?:"[^"]*"|\'[^\']*\'|[^\s"\']+)+/', $command, $matches);
	return array_map(fn($part) => str_replace(['"', "'"], "", $part), $matches[0]);
}

function make_temp(bool $directory): string {
	$path = tempnam(sys_get_temp_dir(), "hst");
	if ($directory) {
		unlink($path);
		mkdir($path);
	}
	return $path;
}

// #region Commands
/** @return string[]|int output lines, or an exit code */
function command(string $name, array $args): array|int {
	$data = fixtures();
	[$first, $second, $third] = array_pad($args, 3, "");

	// Login: any password works for an existing demo user
	if ($name === "v-get-user-salt") {
		return isset($data["users"][$first])
			? json([$first => ["METHOD" => "sha-512", "SALT" => "localpanel"]])
			: EXIT_NOT_EXIST;
	}

	// Preferences worth keeping while working on the UI
	$preferences = [
		"v-change-user-theme" => "THEME",
		"v-change-user-language" => "LANGUAGE",
		"v-change-user-sort-order" => "PREF_UI_SORT",
		"v-change-user-role" => "ROLE",
	];
	if (isset($preferences[$name])) {
		save_state("users", $first, $preferences[$name], $second);
		return 0;
	}
	if ($name === "v-change-sys-config-value") {
		save_state("config", "config", $first, $second);
		return 0;
	}
	if ($name === "v-change-sys-language") {
		save_state("config", "config", "LANGUAGE", $first);
		return 0;
	}

	$written = write_object($name, $args, $data);
	if ($written !== null) {
		return $written;
	}

	// Commands that return the same answer for everyone
	if (array_key_exists($name, $data["static"])) {
		return json($data["static"][$name]);
	}
	if (array_key_exists($name, $data["text"])) {
		return explode("\n", $data["text"][$name]);
	}

	// Lists owned by a user, and the matching single-object commands
	if (array_key_exists($name, $data["byUser"])) {
		return json($data["byUser"][$name][$first] ?? new \stdClass());
	}
	if (isset($data["single"][$name])) {
		[$list, $extra] = $data["single"][$name];
		$item = $data["byUser"][$list][$first][$second] ?? null;
		return $item === null ? EXIT_NOT_EXIST : json([$second => $item + $extra]);
	}

	return match ($name) {
		"v-list-users" => json($data["users"]),
		"v-list-sys-users" => json(array_keys($data["users"])),
		"v-list-user" => find($data["users"], $first),
		"v-list-user-package" => find($data["packages"], $first),
		"v-list-user-packages" => json($data["packages"]),
		"v-list-sys-ip" => find($data["static"]["v-list-sys-ips"], $first),
		"v-list-firewall-rule" => find($data["static"]["v-list-firewall"], $first),
		"v-list-firewall-rule-ipv6" => find($data["static"]["v-list-firewall-ipv6"], $first),
		"v-list-dns-records" => json($data["dnsRecords"]),
		"v-list-mail-accounts" => json($data["mailAccounts"]),
		"v-list-mail-account" => isset($data["mailAccounts"][$third])
			? json([
				$third => $data["mailAccounts"][$third] + [
					"RATE_LIMIT" => "200",
					"WEBMAIL_ALIAS" => "webmail.$second",
				],
			])
			: EXIT_NOT_EXIST,
		"v-list-web-domain-ssl", "v-list-mail-domain-ssl" => json([$second => $data["ssl"]]),
		"v-list-dnssec-public-key" => json([$second => $data["dnssec"]]),
		"v-list-access-key" => isset($data["accessKeys"][$first])
			? json($data["accessKeys"][$first] + ["SECRET_ACCESS_KEY" => "demo-secret"])
			: EXIT_NOT_EXIST,
		"v-list-access-keys" => json(
			array_filter($data["accessKeys"], fn($key) => $key["USER"] === $first) ?:
			new \stdClass(),
		),
		"v-list-backup-host" => json([$first => ["HOST" => "", "TYPE" => $first, "BPATH" => ""]]),
		"v-search-object" => json(search($data, $first)),
		"v-search-user-object" => json(search($data, $second, $first)),
		"v-export-rrd" => json(chart($first, $second)),
		default => fallback($name),
	};
}

/** Creates, suspends and deletes accounts and domains; null when the command is something else. */
function write_object(string $name, array $args, array $data): ?int {
	[$user, $object] = array_pad($args, 2, "");
	$today = ["DATE" => date("Y-m-d"), "TIME" => date("H:i:s")];

	if ($name === "v-search-domain-owner") {
		return domain_owner($data, $user) === null ? EXIT_NOT_EXIST : 0;
	}
	if ($name === "v-add-user") {
		if (isset($data["users"][$user])) {
			throw new CommandError("user $user exists", EXIT_EXISTS);
		}
		if ($user === "mysql") {
			throw new CommandError(
				"The user name '$user' is reserved and cannot be used.",
				EXIT_INVALID,
			);
		}
		[, , $email, $package, $contact] = array_pad($args, 5, "");
		return create_object(
			"users",
			$user,
			"",
			["NAME" => $contact, "CONTACT" => $email, "PACKAGE" => $package] + $today,
		);
	}
	if ($name === "v-suspend-user" || $name === "v-unsuspend-user") {
		save_state("users", $user, "SUSPENDED", $name === "v-suspend-user" ? "yes" : "no");
		return 0;
	}
	if ($name === "v-delete-user") {
		return delete_object("users", $user, "");
	}

	if ($name === "v-add-web-domain-alias" || $name === "v-delete-web-domain-alias") {
		$aliases = array_filter(
			explode(",", $data["byUser"]["v-list-web-domains"][$user][$object]["ALIAS"]),
		);
		$names = explode(",", $args[2]);
		if ($name === "v-add-web-domain-alias") {
			foreach ($names as $alias) {
				if (domain_owner($data, $alias, "v-list-web-domains") !== null) {
					throw new CommandError("Web alias $alias exists", EXIT_EXISTS);
				}
			}
			$aliases = [...$aliases, ...$names];
		} else {
			$aliases = array_diff($aliases, $names);
		}
		save_state("aliases", $user, $object, implode(",", $aliases));
		return 0;
	}

	$types = [
		"web" => "v-list-web-domains",
		"dns" => "v-list-dns-domains",
		"mail" => "v-list-mail-domains",
	];
	foreach ($types as $type => $list) {
		if ($name === "v-delete-$type-domain") {
			return delete_object($type, $user, $object);
		}
		if ($name === "v-add-$type-domain") {
			$owner = domain_owner($data, $object, $list);
			if ($owner !== null) {
				throw new CommandError(
					$owner === $user
						? ucfirst($type) . " domain $object exists"
						: "domain $object belongs to a different user",
					EXIT_EXISTS,
				);
			}
			// A domain that starts with "fail-dns" or "fail-mail" shows how a failed step looks
			if (str_starts_with($object, "fail-$type")) {
				throw new CommandError("$type server restart failed", EXIT_INVALID);
			}
			$values = ($args[4] ?? "") === "none" ? ["ALIAS" => ""] : [];
			return create_object($type, $user, $object, $values + $today);
		}
	}
	return null;
}

function domain_owner(array $data, string $domain, ?string $onlyList = null): ?string {
	$lists =
		$onlyList === null
			? ["v-list-web-domains", "v-list-dns-domains", "v-list-mail-domains"]
			: [$onlyList];
	foreach ($lists as $list) {
		foreach ($data["byUser"][$list] as $user => $items) {
			$aliases =
				$list === "v-list-web-domains" ? implode(",", array_column($items, "ALIAS")) : "";
			if (isset($items[$domain]) || in_array($domain, explode(",", $aliases), true)) {
				return (string) $user;
			}
		}
	}
	return null;
}

/** Unknown reads return an empty object and are logged; every write "succeeds". */
function fallback(string $name): array|int {
	if (str_starts_with($name, "v-list-") || str_starts_with($name, "v-get-")) {
		error_log("local-panel: no demo data for $name");
		return ["{}"];
	}
	return 0;
}

function find(array $items, string $key): array|int {
	return isset($items[$key]) ? json([$key => $items[$key]]) : EXIT_NOT_EXIST;
}

function json(mixed $value): array {
	return [json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)];
}

function search(array $data, string $query, ?string $onlyUser = null): array|\stdClass {
	$types = [
		"v-list-web-domains" => ["web", "DOMAIN"],
		"v-list-dns-domains" => ["dns", "DOMAIN"],
		"v-list-mail-domains" => ["mail", "DOMAIN"],
		"v-list-databases" => ["db", "DATABASE"],
	];
	$found = [];
	foreach ($types as $command => [$type, $key]) {
		foreach ($data["byUser"][$command] as $user => $items) {
			foreach ($items as $name => $item) {
				if (($onlyUser ?? $user) !== $user || stripos($name, $query) === false) {
					continue;
				}
				$found[count($found) + 1] = [
					"USER" => $user,
					"TYPE" => $type,
					"KEY" => $key,
					"RESULT" => $name,
					"ALIAS" => "",
					"PARENT" => "",
					"LINK" => $name,
					"SUSPENDED" => $item["SUSPENDED"],
					"TIME" => $item["TIME"],
					"DATE" => $item["DATE"],
				];
			}
		}
	}
	return $found ?: new \stdClass();
}

/** Smooth fake series in the `rrdtool xport --json` format. */
function chart(string $service, string $period): array {
	$legend = match (true) {
		$service === "la" => ["Load", "Processes"],
		$service === "mem" => ["Used", "Swap", "Free"],
		str_starts_with($service, "net_") => ["Inbound", "Outbound"],
		str_starts_with($service, "mysql") => ["Queries", "Slow"],
		default => ["Connections"],
	};
	$days = [
		"weekly" => 7,
		"monthly" => 30,
		"yearly" => 365,
		"biennially" => 730,
		"triennially" => 1095,
	];
	$points = 96;
	$step = intdiv(($days[$period] ?? 1) * 86400, $points);
	$scale = $service === "mem" ? 2400 : ($service === "la" ? 2 : 60);
	$rows = [];
	for ($i = 0; $i < $points; $i++) {
		$row = [];
		foreach (array_keys($legend) as $series) {
			$wave = 1 + 0.5 * sin($i / 9 + $series * 2) + 0.15 * sin($i * 1.7 + $series);
			$row[] = round(($scale / ($series + 1)) * $wave, 2);
		}
		$rows[] = $row;
	}
	return [
		"meta" => [
			"start" => time() - $step * $points,
			"end" => time(),
			"step" => $step,
			"legend" => $legend,
		],
		"data" => $rows,
	];
}
// #endregion

// #region State
function fixtures(): array {
	static $base = null;
	$base ??= require __DIR__ . "/fixtures.php";
	$data = $base;
	$state = load_state();
	foreach ($state["users"] ?? [] as $user => $values) {
		if (isset($data["users"][$user])) {
			$data["users"][$user] = array_merge($data["users"][$user], $values);
		}
	}
	$data = apply_objects($data, $state);
	$data["static"]["v-list-sys-config"]["config"] = array_merge(
		$data["static"]["v-list-sys-config"]["config"],
		$state["config"]["config"] ?? [],
	);
	return $data;
}

/** Adds created accounts and domains to the demo data and takes deleted ones out. */
function apply_objects(array $data, array $state): array {
	$make = $data["make"];
	foreach ($state["created"]["users"] ?? [] as $user => $objects) {
		$values = $objects[""] + ($state["users"][$user] ?? []);
		$counters = array_fill_keys(
			[
				"U_DISK",
				"U_DISK_DIRS",
				"U_DISK_WEB",
				"U_DISK_MAIL",
				"U_DISK_DB",
				"U_BANDWIDTH",
				"U_WEB_DOMAINS",
				"U_WEB_SSL",
				"U_WEB_ALIASES",
				"U_DNS_DOMAINS",
				"U_DNS_RECORDS",
				"U_MAIL_DOMAINS",
				"U_MAIL_DKIM",
				"U_MAIL_ACCOUNTS",
				"U_MAIL_SSL",
				"U_DATABASES",
				"U_CRON_JOBS",
				"U_BACKUPS",
			],
			"0",
		);
		$package = isset($data["packages"][$values["PACKAGE"]]) ? $values["PACKAGE"] : "default";
		$data["users"][$user] =
			($state["users"][$user] ?? []) +
			$make["user"]($values["NAME"], $package, $values + $counters);
		$data["byUser"]["v-list-user-ips"][$user] = $data["byUser"]["v-list-user-ips"]["admin"];
		$data["byUser"]["v-list-user-ns"][$user] = $data["byUser"]["v-list-user-ns"]["admin"];
	}
	$types = [
		"web" => [
			"v-list-web-domains",
			"U_WEB_DOMAINS",
			["SSL" => "no", "LETSENCRYPT" => "no", "STATS" => ""],
		],
		"dns" => ["v-list-dns-domains", "U_DNS_DOMAINS", []],
		"mail" => ["v-list-mail-domains", "U_MAIL_DOMAINS", ["SSL" => "no", "ACCOUNTS" => "0"]],
	];
	foreach ($types as $type => [$list, $counter, $defaults]) {
		foreach ($state["created"][$type] ?? [] as $user => $domains) {
			foreach ($domains as $domain => $values) {
				$values += $defaults + ["U_DISK" => "0", "U_BANDWIDTH" => "0"];
				$data["byUser"][$list][$user][$domain] =
					$type === "dns" ? $make["dns"]($values) : $make[$type]($domain, $values);
				$data["users"][$user][$counter] =
					(string) ((int) ($data["users"][$user][$counter] ?? 0) + 1);
			}
		}
		foreach ($state["deleted"][$type] ?? [] as $user => $domains) {
			$data["byUser"][$list][$user] = array_diff_key(
				$data["byUser"][$list][$user] ?? [],
				$domains,
			);
		}
	}
	foreach ($state["aliases"] ?? [] as $user => $domains) {
		foreach ($domains as $domain => $aliases) {
			if (isset($data["byUser"]["v-list-web-domains"][$user][$domain])) {
				$data["byUser"]["v-list-web-domains"][$user][$domain]["ALIAS"] = $aliases;
			}
		}
	}
	foreach (array_keys($state["deleted"]["users"] ?? []) as $user) {
		unset($data["users"][$user]);
		foreach (array_keys($types) as $type) {
			unset($data["byUser"][$types[$type][0]][$user]);
		}
	}
	return $data;
}

/** @param array<string, string> $values */
function create_object(string $type, string $user, string $object, array $values): int {
	$state = load_state();
	unset($state["deleted"][$type][$user][$object]);
	if ($type === "users") {
		unset($state["deleted"]["users"][$user]);
	}
	$state["created"][$type][$user][$object] = $values;
	write_state($state);
	return 0;
}

function delete_object(string $type, string $user, string $object): int {
	$state = load_state();
	if (isset($state["created"][$type][$user][$object])) {
		unset($state["created"][$type][$user][$object]);
		if ($type === "users") {
			unset(
				$state["created"]["users"][$user],
				$state["users"][$user],
				$state["aliases"][$user],
			);
			foreach (["web", "dns", "mail"] as $domains) {
				unset($state["created"][$domains][$user]);
			}
		}
	} else {
		$state["deleted"][$type][$user][$object] = true;
	}
	write_state($state);
	return 0;
}

function load_state(): array {
	return is_file(STATE_FILE) ? json_decode(file_get_contents(STATE_FILE), true) ?? [] : [];
}

function save_state(string $group, string $object, string $key, string $value): void {
	$state = load_state();
	$state[$group][$object][$key] = $value;
	write_state($state);
}

function write_state(array $state): void {
	file_put_contents(STATE_FILE, json_encode($state, JSON_PRETTY_PRINT));
}
// #endregion

/** @return array<string, string[]> message => translated plural forms */
function read_mo(string $file): array {
	if (!is_file($file)) {
		return [];
	}
	$raw = file_get_contents($file);
	$format = unpack("V", $raw)[1] === 0x950412de ? "V" : "N";
	[, $count, $originals, $translations] = unpack("{$format}3", $raw, 8);
	$messages = [];
	for ($i = 0; $i < $count; $i++) {
		[, $length, $offset] = unpack("{$format}2", $raw, $originals + $i * 8);
		$id = explode("\0", substr($raw, $offset, $length))[0];
		[, $length, $offset] = unpack("{$format}2", $raw, $translations + $i * 8);
		if ($id !== "" && $length > 0) {
			$messages[$id] = explode("\0", substr($raw, $offset, $length));
		}
	}
	return $messages;
}

// #region Demo home folders and file manager
/** Creates /home/<user> with sample files, and later adds the folder of any new demo site. */
function home_directory(string $user): string {
	$user = basename($user);
	$home = __DIR__ . "/.tmp/home/$user";
	$page = "<!doctype html>\n<title>Demo</title>\n<h1>Demo site</h1>\n";
	$files = is_dir($home)
		? []
		: [
			".bashrc" => "# demo\n",
			"backup/readme.txt" => "Backups are listed here.\n",
			"mail/readme.txt" => "Mail folders are listed here.\n",
			"tmp/.keep" => "",
		];
	foreach (array_keys(fixtures()["byUser"]["v-list-web-domains"][$user] ?? []) as $domain) {
		$site = "web/$domain";
		if (is_dir("$home/$site")) {
			continue;
		}
		$files += [
			"$site/public_html/index.html" => $page,
			"$site/public_html/robots.txt" => "User-agent: *\n",
			"$site/public_html/assets/style.css" => "body { margin: 0; }\n",
			"$site/public_html/assets/app.js" => "console.log('demo');\n",
			"$site/public_html/config.php" => "<?php\nreturn ['debug' => false];\n",
			"$site/logs/access.log" => "127.0.0.1 - GET /\n",
			"$site/private/notes.md" => "# Notes\n",
		];
	}
	foreach ($files as $path => $content) {
		is_dir(dirname("$home/$path")) || mkdir(dirname("$home/$path"), 0777, true);
		file_put_contents("$home/$path", $content);
	}
	return $home;
}

/** Keeps Hestia's file manager settings but reads the demo folder instead of SFTP. */
function file_manager_config(array $config): array {
	$storage = &$config["services"]["Filegator\Services\Storage\Filesystem"]["config"];
	$storage["adapter"] = function () {
		$user = $_SESSION["look"] ?? "" ?: $_SESSION["user"] ?? "";
		if ($user === "") {
			return new \League\Flysystem\Adapter\NullAdapter();
		}
		return new \League\Flysystem\Adapter\Local(home_directory($user));
	};
	// The Hestia archiver unpacks with v-extract-fs-archive, which does not exist here
	$config["services"]["Filegator\Services\Archiver\ArchiverInterface"]["handler"] =
		"\Filegator\Services\Archiver\Adapters\ZipArchiver";
	return $config;
}
// #endregion
