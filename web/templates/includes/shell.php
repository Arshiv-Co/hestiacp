<?php
// Page shell: side menu, page header and notifications around the page content

$account = $panel[$user];
$account_name = $account["NAME"] ?: $user;
$is_viewing = ($_SESSION["look"] ?? "") !== "";
$logout_url = "/logout/?token=" . $_SESSION["token"];
$can_edit_account =
	$account["SUSPENDED"] === "no" &&
	!(
		$is_viewing &&
		$user === $_SESSION["ROOT_USER"] &&
		$_SESSION["POLICY_SYSTEM_PROTECTED_ADMIN"] === "yes"
	);
$can_switch_theme = $_SESSION["POLICY_USER_CHANGE_THEME"] !== "no" && !$GLOBALS["read_only"];
$account_url = "/edit/user/?" . http_build_query(["user" => $user, "token" => $_SESSION["token"]]);
?>
<div id="token" token="<?= $_SESSION["token"] ?>"></div>
<a class="skip-link" href="#content"><?= ui_text("Skip to content") ?></a>

<!-- Section: Side menu -->
<aside class="side" id="side-menu">
	<div class="side-head">
		<a class="brand" href="/">
			<img src="/images/logo.svg" alt="" width="22" height="26">
			<span><?= tohtml($_SESSION["APP_NAME"]) ?></span>
		</a>
		<button type="button" class="icon-button side-close" data-menu-toggle aria-label="<?= ui_text("Close menu") ?>">
			<?= ui_icon("close") ?>
		</button>
	</div>

	<form class="side-search" action="/search/" method="get" role="search">
		<input type="hidden" name="token" value="<?= tohtml($_SESSION["token"]) ?>">
		<?= ui_icon("search") ?>
		<input type="search" name="q" placeholder="<?= ui_text("Search everything") ?>" aria-label="<?= ui_text("Search everything") ?>">
	</form>

	<nav class="side-nav" aria-label="<?= ui_text("Main menu") ?>">
		<?php foreach (ui_menu($account) as $group => $items) { ?>
			<div class="side-group">
				<?php if ($group !== "") { ?>
					<p class="side-label"><?= ui_text($group) ?></p>
				<?php } ?>
				<ul>
					<?php foreach ($items as $item) { ?>
						<li>
							<a class="side-link" href="<?= $item["href"] ?>"<?= $item["id"] === $heading["menu"] ? ' aria-current="page"' : "" ?>>
								<?= ui_icon($item["icon"]) ?>
								<span class="side-link-text"><?= ui_text($item["label"]) ?></span>
								<?php if ($item["count"] !== null) { ?>
									<span class="side-count"><?= tohtml($item["count"]) ?></span>
								<?php } ?>
							</a>
						</li>
					<?php } ?>
				</ul>
			</div>
		<?php } ?>
	</nav>

	<!-- Section: Account menu -->
	<div class="account" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
		<button type="button" class="account-button" x-on:click="open = !open" x-bind:aria-expanded="open">
			<span class="avatar" aria-hidden="true"><?= tohtml(mb_strtoupper(mb_substr($user, 0, 1))) ?></span>
			<span class="account-text">
				<strong><?= tohtml($account_name) ?></strong>
				<small><?= tohtml($user) ?></small>
			</span>
			<?= ui_icon("caret-down", "account-caret") ?>
		</button>
		<ul class="menu account-menu" x-cloak x-show="open">
			<?php if ($can_edit_account) { ?>
				<li><a href="<?= tohtml($account_url) ?>"><?= ui_icon("user") ?><?= ui_text("Account settings") ?></a></li>
			<?php } ?>
			<?php if ($can_switch_theme) { ?>
				<li class="account-theme"><button type="button" class="theme-switch" data-theme-switch data-theme-error="<?= ui_text("The theme could not be saved. Please try again.") ?>">
					<span class="to-dark"><?= ui_icon("moon") ?><span><?= ui_text("Use dark theme") ?></span></span>
					<span class="to-light"><?= ui_icon("sun") ?><span><?= ui_text("Use light theme") ?></span></span>
				</button></li>
			<?php } ?>
			<li><button type="button" data-open-shortcuts><?= ui_icon("keyboard") ?><?= ui_text("Shortcuts") ?></button></li>
			<?php if ($_SESSION["HIDE_DOCS"] !== "yes") { ?>
				<li><a href="https://hestiacp.com/docs/" target="_blank" rel="noopener"><?= ui_icon("help") ?><?= ui_text("Help") ?></a></li>
			<?php } ?>
			<li class="menu-split">
				<a href="<?= tohtml($logout_url) ?>"><?= ui_icon("logout") ?><?= ui_text($is_viewing ? "Back to admin account" : "Log out") ?></a>
			</li>
		</ul>
	</div>
</aside>
<div class="side-shade" data-menu-toggle></div>

<div class="page">
	<?php if ($is_viewing) { ?>
		<p class="viewing">
			<?= ui_text("You are viewing the account of %s", $user) ?>
			<a href="<?= tohtml($logout_url) ?>"><?= ui_text("Back to admin account") ?></a>
		</p>
	<?php } ?>

	<!-- Section: Page header -->
	<header class="page-head">
		<button type="button" class="icon-button menu-button" data-menu-toggle aria-controls="side-menu" aria-expanded="false" aria-label="<?= ui_text("Open menu") ?>">
			<?= ui_icon("menu") ?>
		</button>
		<?php if ($heading["isList"]) { ?>
			<h1><?= ui_text($heading["title"]) ?><?php if ($heading["object"] !== "") { ?> <small><?= tohtml($heading["object"]) ?></small><?php } ?></h1>
		<?php } else { ?>
			<a class="crumb" href="<?= $heading["href"] ?>"><?= ui_text($heading["section"]) ?></a>
		<?php } ?>

		<div class="page-head-end">
			<!-- Section: Theme switch; on small screens it is in the account menu -->
			<?php if ($can_switch_theme) { ?>
				<button type="button" class="icon-button theme-switch" data-theme-switch data-theme-error="<?= ui_text("The theme could not be saved. Please try again.") ?>">
					<span class="to-dark"><?= ui_icon("moon") ?><span class="sr-only"><?= ui_text("Use dark theme") ?></span></span>
					<span class="to-light"><?= ui_icon("sun") ?><span class="sr-only"><?= ui_text("Use light theme") ?></span></span>
				</button>
			<?php } ?>

			<!-- Section: Notifications -->
			<div class="notices" x-data="notifications" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
				<button type="button" class="icon-button" x-on:click="toggle()" x-bind:aria-expanded="open" aria-label="<?= ui_text("Notifications") ?>">
					<?= ui_icon("bell") ?>
					<?php if ($account["NOTIFICATIONS"] === "yes") { ?>
						<span class="notices-dot" x-show="!initialized || notifications.length > 0"></span>
					<?php } ?>
				</button>
				<div class="menu notices-panel" x-cloak x-show="open">
					<p class="notices-empty" x-show="!initialized"><?= ui_text("Loading...") ?></p>
					<p class="notices-empty" x-show="initialized && notifications.length === 0"><?= ui_text("No notifications") ?></p>
					<template x-for="notification in notifications" :key="notification.ID">
						<article class="notice" x-bind:class="notification.ACK && 'is-new'">
							<h2 x-text="notification.TOPIC"></h2>
							<div x-html="notification.NOTICE"></div>
							<time x-bind:datetime="notification.TIMESTAMP_ISO" x-text="notification.TIMESTAMP_TEXT"></time>
							<button type="button" class="icon-button" x-on:click="remove(notification.ID)" aria-label="<?= ui_text("Delete notification") ?>"><?= ui_icon("close") ?></button>
						</article>
					</template>
					<button type="button" class="notices-clear" x-show="notifications.length > 1" x-on:click="removeAll()"><?= ui_text("Delete all notifications") ?></button>
				</div>
			</div>
			<?php if ($heading["create"] !== null && !$GLOBALS["read_only"]) { ?>
				<a class="btn btn-main js-button-create" href="<?= $heading["create"][1] ?>"><?= ui_icon("add") ?><span><?= ui_text($heading["create"][0]) ?></span></a>
			<?php } ?>
		</div>
	</header>

	<main class="content" id="content" tabindex="-1">
