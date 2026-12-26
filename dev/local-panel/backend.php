<?php
// Stand-in for the bin/v-* commands: reads answer with demo data, writes report success

namespace LocalPanel;

const EXIT_NOT_EXIST = 3;
const STATE_FILE = __DIR__ . "/.tmp/state";

/** @return array{0: int, 1: string[]} exit code and output lines */
function run(string $command): array {
	$args = parse_arguments($command);
	if (($args[0] ?? "") === "/usr/bin/sudo") {
		array_shift($args);
	}
	$name = basename(array_shift($args) ?? "");

	$result = match (true) {
		$name === "hostname" => ["panel.example.test"],
		$name === "php" => ["8.3"],
		$name === "nginx" => ["configure arguments: --with-http_v3_module"],
		$name === "mktemp" => [make_temp(in_array("-d", $args, true))],
		str_starts_with($name, "v-") => command($name, $args),
		default => [],
	};
	if (is_int($result)) {
		return [$result, $result === 0 ? [] : ["Error: object does not exist"]];
	}
	return [0, $result];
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
	$data["static"]["v-list-sys-config"]["config"] = array_merge(
		$data["static"]["v-list-sys-config"]["config"],
		$state["config"]["config"] ?? [],
	);
	return $data;
}

function load_state(): array {
	return is_file(STATE_FILE) ? json_decode(file_get_contents(STATE_FILE), true) ?? [] : [];
}

function save_state(string $group, string $object, string $key, string $value): void {
	$state = load_state();
	$state[$group][$object][$key] = $value;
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
