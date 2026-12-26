<?php
// Downloads the FileGator release Hestia ships and prepares it for the local panel (run once)

if (PHP_SAPI !== "cli") {
	exit("Run from the command line");
}

$root = dirname(__DIR__, 2);
$tmp = __DIR__ . "/.tmp";
$target = "$tmp/fm";
$zip = "$tmp/filegator.zip";

preg_match("/fm_v='?([0-9.]+)/", file_get_contents("$root/install/upgrade/upgrade.conf"), $match) ||
	exit("File manager version not found in upgrade.conf\n");
$url = "https://github.com/filegator/static/raw/master/builds/filegator_v{$match[1]}.zip";

if (is_dir($target)) {
	exit("Already installed in $target (delete the folder to reinstall)\n");
}
is_dir($tmp) || mkdir($tmp);

echo "Downloading $url\n";
passthru("curl -fL --progress-bar -o " . escapeshellarg($zip) . " $url", $code);
$code === 0 || exit("Download failed\n");

$archive = new ZipArchive();
$archive->open($zip) === true || exit("The download is not a valid ZIP file\n");
$archive->extractTo("$tmp/fm-unpack");
$archive->close();
rename("$tmp/fm-unpack/filegator", $target);
rmdir("$tmp/fm-unpack");
unlink($zip);

// Same overlay order as bin/v-add-sys-filemanager
$overlay = "$root/install/deb/filemanager/filegator";
$files = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator($overlay, FilesystemIterator::SKIP_DOTS),
);
foreach ($files as $file) {
	$path = "$target/" . substr($file->getPathname(), strlen($overlay) + 1);
	is_dir(dirname($path)) || mkdir(dirname($path), 0777, true);
	copy($file->getPathname(), $path);
}

passthru(
	"composer install --no-dev --no-interaction --ignore-platform-reqs -d " .
		escapeshellarg($target),
	$code,
);
exit($code === 0 ? "File manager installed\n" : "Composer failed\n");
