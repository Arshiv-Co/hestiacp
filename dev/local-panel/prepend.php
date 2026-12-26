<?php
// Local-only bootstrap: replaces shell access and gettext before any panel script runs

if (PHP_SAPI !== "cli-server") {
	exit("Local development only");
}

$_SERVER["HESTIA"] = dirname(__DIR__, 2);
$_SERVER["DOCUMENT_URI"] = $_SERVER["SCRIPT_NAME"];

require_once __DIR__ . "/backend.php";
require_once __DIR__ . "/process.php";

// WHY: the Quick Install code calls realpath() on HESTIA_DIR_BIN, so point it at the repo's bin/.
// main.php defines the constant again; only that one warning is silenced.
define("HESTIA_DIR_BIN", $_SERVER["HESTIA"] . "/bin/");
set_error_handler(
	fn(int $level, string $message): bool => str_contains(
		$message,
		"HESTIA_DIR_BIN already defined",
	),
	E_WARNING,
);

// #region Shell functions (disabled in php.ini by serve.js, so they can be redefined)
function exec(string $command, &$output = null, &$result_code = null): string|false {
	[$result_code, $lines] = LocalPanel\run($command);
	$output = array_merge(is_array($output) ? $output : [], $lines);
	return $lines === [] ? "" : end($lines);
}

function shell_exec(string $command): string|false|null {
	return implode("\n", LocalPanel\run($command)[1]);
}

function passthru(string $command, &$result_code = null): ?false {
	[$result_code, $lines] = LocalPanel\run($command);
	echo implode("\n", $lines);
	return null;
}

/** Nothing leaves this machine: emails end up in a file, and addresses starting with "fail" are refused. */
function mail(string $to, string $subject, string $message): bool {
	if (str_contains($to, "<fail") || str_starts_with($to, "fail")) {
		return false;
	}
	$text = "To: $to\nSubject: $subject\n\n$message\n\n";
	return file_put_contents(__DIR__ . "/.tmp/mail.log", $text, FILE_APPEND) !== false;
}
// #endregion

// #region Gettext
// WHY: the panel binds its catalogues to /usr/local/hestia, so read the same .mo files from the repo
if (!function_exists("gettext")) {
	function local_panel_catalogue(): array {
		static $catalogues = [];
		$language = basename($_SESSION["language"] ?? ($_SESSION["LANGUAGE"] ?? "en"));
		return $catalogues[$language] ??= LocalPanel\read_mo(
			$_SERVER["HESTIA"] . "/web/locale/$language/LC_MESSAGES/hestiacp.mo",
		);
	}
	function gettext(string $message): string {
		return (local_panel_catalogue()[$message] ?? [])[0] ?? $message;
	}
	function _(string $message): string {
		return gettext($message);
	}
	function ngettext(string $singular, string $plural, int $count): string {
		$forms = local_panel_catalogue()[$singular] ?? [$singular, $plural];
		return $forms[$count === 1 ? 0 : count($forms) - 1];
	}
	function bindtextdomain(string $domain, ?string $directory = null): string|false {
		return $directory ?? false;
	}
	function textdomain(?string $domain = null): string {
		return $domain ?? "hestiacp";
	}
}
// #endregion

// WHY: the posix extension does not exist on Windows. Quick Install reads the home directory from it.
if (!function_exists("posix_getpwnam")) {
	function posix_getpwnam(string $username): array|false {
		return ["name" => $username, "dir" => LocalPanel\home_directory($username)];
	}
}
