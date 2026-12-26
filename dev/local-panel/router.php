<?php
// Request router for the PHP dev server: demo backend for the panel, plus /fm/ (nginx alias on a server)

$path = rawurldecode(parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) ?? "/");

if (!str_starts_with($path, "/fm/")) {
	if (!preg_match('/\.(?!php$)\w+$/', $path)) {
		require_once __DIR__ . "/prepend.php";
	}
	return false;
}

$app = __DIR__ . "/.tmp/fm";
$overlay = dirname(__DIR__, 2) . "/install/deb/filemanager/filegator";

if (!is_dir($app)) {
	http_response_code(503);
	exit("File manager is not installed: php dev/local-panel/install-file-manager.php");
}

// #region Static files, read from the repo first so edits show up on reload
$types = [
	"css" => "text/css",
	"js" => "text/javascript",
	"json" => "application/json",
	"svg" => "image/svg+xml",
	"png" => "image/png",
	"gif" => "image/gif",
	"ico" => "image/x-icon",
	"woff" => "font/woff",
	"woff2" => "font/woff2",
	"ttf" => "font/ttf",
];
$asset = substr($path, 4);
$type = $types[pathinfo($asset, PATHINFO_EXTENSION)] ?? null;
if ($type !== null && !str_contains($asset, "..")) {
	foreach (["$overlay/dist/$asset", "$app/dist/$asset"] as $file) {
		if (is_file($file)) {
			header("Content-Type: $type");
			header("Cache-Control: no-cache");
			readfile($file);
			exit();
		}
	}
	http_response_code(404);
	exit();
}
// #endregion

require_once __DIR__ . "/prepend.php";

// WHY: the shipped configuration.php loads its sample by __DIR__ and talks SFTP to /home/<user>.
// Run a fresh copy next to the app and only swap the storage for the local demo folder.
copy("$overlay/configuration.php", "$app/configuration.shipped.php");
file_put_contents(
	"$app/configuration.php",
	'<?php return LocalPanel\file_manager_config(require __DIR__ . "/configuration.shipped.php");',
);

$_SERVER["SCRIPT_NAME"] = "/fm/index.php";
$_SERVER["PHP_SELF"] = "/fm/index.php";
require "$app/dist/index.php";
