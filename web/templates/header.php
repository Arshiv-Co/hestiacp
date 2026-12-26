<!doctype html>
<html class="no-js" lang="en" data-theme="<?= ui_theme() ?>">

<head>
<?php
require $_SERVER["HESTIA"] . "/web/templates/includes/title.php";
require $_SERVER["HESTIA"] . "/web/templates/includes/css.php";
require $_SERVER["HESTIA"] . "/web/templates/includes/js.php";
?>
</head>

<body class="page-<?= strtolower($TAB) ?> ui<?= $has_menu ?? false ? " has-menu" : "" ?>">
	<div class="app">
