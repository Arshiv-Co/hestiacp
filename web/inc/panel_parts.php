<?php
// Small HTML pieces shared by the dashboard, sites and customers pages

/** Attributes that sorting, filtering and keyboard shortcuts read from a list item. */
function part_item_attributes(array $item): string {
	$values = [
		"data-name" => $item["name"],
		"data-search" => implode(" ", [$item["name"], ...$item["search"]]),
		"data-state" => $item["state"],
		"data-date" => $item["createdAt"],
		"data-disk" => $item["disk"],
		"data-bandwidth" => $item["bandwidth"],
	];
	return implode(
		" ",
		array_map(
			fn($name, $value) => $name . '="' . tohtml($value) . '"',
			array_keys($values),
			$values,
		),
	);
}

/** Coloured first letter that makes an item easy to spot. */
function part_item_tile(array $item): string {
	return "<span class=\"tile tone-{$item["tone"]}\" aria-hidden=\"true\">" .
		tohtml($item["letter"]) .
		"</span>";
}

function part_item_name(array $item): string {
	$name = tohtml($item["name"]);
	return $item["link"] === null
		? "<span class=\"item-name\">$name</span>"
		: "<a class=\"item-name\" href=\"" . tohtml($item["link"]) . "\">$name</a>";
}

function part_item_status(array $item): string {
	return "<span class=\"status status-{$item["state"]}\">" . ui_text($item["status"]) . "</span>";
}

function part_item_checkbox(array $item, bool $readOnly): string {
	if ($readOnly) {
		return "";
	}
	return '<label class="check"><input type="checkbox" class="js-unit-checkbox" name="' .
		$item["input"] .
		'" value="' .
		tohtml($item["name"]) .
		'"><span class="sr-only">' .
		ui_text("Select %s", $item["name"]) .
		"</span></label>";
}

/** Row of shortcut links; $labels shows the text next to the icon. */
function part_item_shortcuts(array $item, bool $labels = true, ?int $limit = null): string {
	$html = "";
	foreach (array_slice($item["shortcuts"], 0, $limit) as $action) {
		$text = ui_text($action["label"]);
		$html .= '<li><a href="' . tohtml($action["href"]) . '"';
		$html .= $labels ? ">" : " title=\"$text\">";
		$html .= ui_icon($action["icon"]);
		$html .= $labels ? "<span>$text</span>" : "<span class=\"sr-only\">$text</span>";
		$html .= "</a></li>";
	}
	return "<ul class=\"shortcuts-row\">$html</ul>";
}

/** One link of the "more" menu, with the hooks used by shortcuts and confirm dialogs. */
function part_item_menu_item(array $action, string $name): string {
	$confirms = isset($action["confirmMessage"]);
	$class = trim(
		($confirms ? "data-controls js-confirm-action" : "") .
			(isset($action["danger"]) ? " is-danger" : ""),
	);
	$html = "<li" . ($action["id"] !== "" ? " class=\"shortcut-{$action["id"]}\"" : "");
	$html .= ' data-key-action="' . ($confirms ? "js" : "href") . '">';
	$html .= '<a href="' . tohtml($action["href"]) . "\" class=\"$class\"";
	if ($confirms) {
		$html .= ' data-confirm-title="' . ui_text($action["confirmTitle"]) . '"';
		$html .= ' data-confirm-message="' . ui_text($action["confirmMessage"], $name) . '"';
	}
	$html .= isset($action["external"]) ? ' target="_blank" rel="noopener">' : ">";
	return $html . ui_icon($action["icon"]) . ui_text($action["label"]) . "</a></li>";
}

function part_item_menu(array $item): string {
	$items = implode(
		"",
		array_map(fn($action) => part_item_menu_item($action, $item["name"]), $item["menu"]),
	);
	if ($items === "") {
		return "";
	}
	$label = ui_text("More actions for %s", $item["name"]);
	return <<<HTML
	<div class="more" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false; \$refs.button.focus()">
		<button type="button" class="icon-button" x-ref="button" x-on:click="open = !open" x-bind:aria-expanded="open" aria-label="$label">
	HTML
	.
		ui_icon("more") .
		"</button><ul class=\"menu\" x-cloak x-show=\"open\">$items</ul></div>";
}

function part_item_visit(array $item, bool $label = false): string {
	$text = ui_text("Open site");
	$class = $label ? "btn" : "icon-button";
	return "<a class=\"$class\" href=\"" .
		tohtml($item["url"]) .
		"\" target=\"_blank\" rel=\"noopener\" title=\"$text\">" .
		ui_icon("open") .
		($label ? $text : "<span class=\"sr-only\">$text</span>") .
		"</a>";
}

/** Thin usage bar; quotas set to "unlimited" have nothing to fill, so they get no bar. */
function part_meter(string $label, int $percent, string $quota): string {
	if ($quota === "unlimited") {
		return "";
	}
	$level = $percent >= 90 ? "is-full" : ($percent >= 80 ? "is-high" : "");
	return "<span class=\"meter $level\" role=\"img\" aria-label=\"" .
		ui_text($label) .
		" " .
		tohtml($percent) .
		"%\"><span style=\"inline-size: $percent%\"></span></span>";
}

/** @param array<int, array{text: string, href: string, action: string}> $alerts */
function part_alerts(array $alerts): string {
	if ($alerts === []) {
		return '<p class="all-good">' .
			ui_icon("check") .
			ui_text("Everything looks good") .
			"</p>";
	}
	$items = array_map(
		fn($alert) => "<li>" .
			ui_icon("warning") .
			"<span>{$alert["text"]}</span><a href=\"" .
			tohtml($alert["href"]) .
			"\">" .
			ui_text($alert["action"]) .
			"</a></li>",
		$alerts,
	);
	return '<ul class="alerts">' . implode("", $items) . "</ul>";
}

/** @param array<int, array{0: string, 1: string, 2?: string}> $facts label, value as HTML, icon */
function part_facts(array $facts): string {
	$rows = array_map(
		fn($fact) => "<div><dt>" .
			(isset($fact[2]) ? ui_icon($fact[2]) : "") .
			ui_text($fact[0]) .
			"</dt><dd>{$fact[1]}</dd></div>",
		$facts,
	);
	return '<dl class="facts">' . implode("", $rows) . "</dl>";
}

function part_tool(array $tool): string {
	return '<a class="tool" href="' .
		tohtml($tool["href"]) .
		'">' .
		ui_icon($tool["icon"]) .
		"<span>" .
		ui_text($tool["label"]) .
		"</span></a>";
}
