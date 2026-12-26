<?php
// What was created, the DNS to set, the login to hand over and the next steps
["type" => $type, "user" => $owner_name, "domain" => $domain, "site" => $site, "password" => $password] = $created;
$is_customer = $type === "customer";
$states = array_column($created["steps"], "state", "label");
$has_site = ($states["Website"] ?? "") === "done";
$has_files = ($_SESSION["FILE_MANAGER"] ?? "") === "true";
$has_apps = ($_SESSION["PLUGIN_APP_INSTALLER"] ?? "") !== "false" && $type !== "domain";
$open = fn(string $page, string $name): string => tohtml(ui_open_url($owner_name, $page, $name));

// #region DNS to set at the place where the domain was bought
$is_subdomain = $type === "subdomain";
$needs_dns = $has_site && ($states["SSL"] ?? "") !== "done" && !($is_subdomain && isset($states["DNS"]));
$records = $is_subdomain ? [$domain] : [$domain, "www.$domain"];
$copy_value = fn(string $value): string => '<button type="button" class="btn btn-copy" data-copy="' . tohtml($value) . '" data-copied="' . ui_text("Copied") . '">' . ui_icon("copy") . '<span class="sr-only">' . ui_text("Copy %s", $value) . "</span></button>";
$dns_facts = [];
if ($has_dns && !$is_subdomain) {
	foreach (array_values($nameservers) as $index => $nameserver) {
		$dns_facts[] = [sprintf(_("Nameserver %s"), $index + 1), tohtml($nameserver) . $copy_value($nameserver)];
	}
}
$record_facts = array_map(fn($name) => [sprintf(_("A record for %s"), $name), tohtml($created["ip"]) . $copy_value($created["ip"])], $records);
// #endregion

// #region Login for the customer
$details = [
	"Panel" => "https://" . panel_host() . "/",
	"Username" => $owner_name,
	"Password" => $password,
	"Website" => $has_site ? $domain : "",
	"Nameservers" => $has_dns ? implode(", ", $nameservers) : "",
];
$details = array_filter($details, fn($value) => $value !== "");
$details_text = implode("\n", array_map(fn($label, $value) => _($label) . ": $value", array_keys($details), $details));
// #endregion

$icons = ["done" => "check", "waiting" => "clock", "failed" => "warning"];
$labels = ["done" => "Ready", "waiting" => "Waiting", "failed" => "Failed"];
$failed = in_array("failed", $states, true);
$is_single = has_single_site($owner);
?>
<div class="result">
	<h1><?= ui_text($failed ? "%s was created, but something needs attention" : "%s is ready", $has_site ? $domain : $owner_name) ?></h1>

	<!-- Section: Steps -->
	<section>
		<ul class="steps">
			<?php foreach ($created["steps"] as $step) { ?>
				<li class="step-<?= $step["state"] ?>">
					<?= ui_icon($icons[$step["state"]]) ?>
					<strong><?= ui_text($step["label"]) ?></strong>
					<span><?= $step["note"] !== "" ? tohtml($step["note"]) : ui_text($labels[$step["state"]]) ?></span>
				</li>
			<?php } ?>
		</ul>
	</section>

	<?php if ($needs_dns) { ?>
		<!-- Section: DNS to set -->
		<section class="dns-facts">
			<h2><?= ui_text("Point the domain to this server") ?></h2>
			<?php if ($dns_facts !== []) { ?>
				<p class="muted"><?= ui_text("Set these nameservers where the domain was bought.") ?></p>
				<?= part_facts($dns_facts) ?>
				<details>
					<summary><?= ui_text("Keep the current nameservers instead") ?></summary>
					<?= part_facts($record_facts) ?>
				</details>
			<?php } else { ?>
				<p class="muted"><?= ui_text("Add this where the DNS of the domain is managed.") ?></p>
				<?= part_facts($record_facts) ?>
			<?php } ?>
		</section>
	<?php } ?>

	<?php if ($is_customer) { ?>
		<!-- Section: Login for the customer -->
		<section>
			<h2><?= ui_text("Login for the customer") ?></h2>
			<?= part_facts(array_map(fn($label, $value) => [$label, tohtml($value)], array_keys($details), $details)) ?>
			<?php if ($password !== "") { ?>
				<div class="result-send">
					<?php if ($created["can_login"]) { ?>
						<button type="button" class="btn btn-main" data-send-login="<?= tohtml($password) ?>" data-sent="<?= ui_text("Sent to %s", $created["email"]) ?>" data-failed="<?= ui_text("The email could not be sent. Copy the details instead.") ?>"><?= ui_icon("mail") ?><span><?= ui_text("Email to %s", $created["email"]) ?></span></button>
					<?php } ?>
					<button type="button" class="btn" data-copy="<?= tohtml($details_text) ?>" data-copied="<?= ui_text("Copied") ?>"><?= ui_icon("copy") ?><span><?= ui_text("Copy all") ?></span></button>
				</div>
				<p class="form-text" role="status" data-send-status><?= ui_text("The password is shown only once.") ?></p>
			<?php } ?>
		</section>
	<?php } ?>

	<!-- Section: Next steps -->
	<div class="result-actions">
		<?php if ($has_site) { ?>
			<?php if ($has_files) { ?>
				<a class="btn<?= $is_customer ? "" : " btn-main" ?>" href="<?= $open("files", $site) ?>"><?= ui_icon("files") ?><?= ui_text("Open file manager") ?></a>
			<?php } ?>
			<?php if ($has_apps) { ?>
				<a class="btn" href="<?= $open("app", $site) ?>"><?= ui_icon("app") ?><?= ui_text("Install WordPress") ?></a>
			<?php } ?>
			<?php if (($states["Email"] ?? "") === "done") { ?>
				<a class="btn" href="<?= $open("mail", $domain) ?>"><?= ui_icon("mail") ?><?= ui_text("Create email") ?></a>
			<?php } ?>
		<?php } elseif ($domain !== "" || !$is_single) { ?>
			<a class="btn" href="<?= $open("site", $domain) ?>"><?= ui_icon("add") ?><?= ui_text($domain === "" ? "Add a site" : "Try the site again") ?></a>
		<?php } ?>
		<?php if ($is_customer) { ?>
			<a class="btn js-button-back" href="/list/user/"><?= ui_text("All customers") ?></a>
		<?php } else { ?>
			<a class="btn js-button-back" href="/list/web/"><?= ui_text($is_single ? "All domains" : "All sites") ?></a>
		<?php } ?>
	</div>
</div>
