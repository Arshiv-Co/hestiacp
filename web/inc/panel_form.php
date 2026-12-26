<?php
// Form pieces of the one-step forms: a labelled field with its error, and a labelled switch

/** Attributes that connect an input to its error and hint. */
function form_input_attributes(string $name, array $errors, string $hint = ""): string {
	$describedBy = array_filter([
		isset($errors[$name]) ? "$name-error" : "",
		$hint !== "" ? "$name-hint" : "",
	]);
	return "id=\"$name\" name=\"$name\"" .
		(isset($errors[$name]) ? ' aria-invalid="true"' : "") .
		($describedBy !== [] ? ' aria-describedby="' . implode(" ", $describedBy) . '"' : "");
}

/** Error and hint under an input. */
function form_notes(string $name, array $errors, string $hint = ""): string {
	return (isset($errors[$name])
		? "<p class=\"field-error\" id=\"$name-error\">" . tohtml($errors[$name]) . "</p>"
		: "") .
		($hint !== "" ? "<p class=\"form-text\" id=\"$name-hint\">" . ui_text($hint) . "</p>" : "");
}

function form_check(string $name, string $label, bool $checked): string {
	return "<div class=\"form-check\"><input class=\"form-check-input\" type=\"checkbox\" id=\"$name\" name=\"$name\"" .
		($checked ? " checked" : "") .
		"><label for=\"$name\">" .
		ui_text($label) .
		"</label></div>";
}

/** @param array<string, string> $options value => label */
function form_options(array $options, string $selected): string {
	$html = "";
	foreach ($options as $value => $label) {
		$html .=
			'<option value="' .
			tohtml($value) .
			'"' .
			((string) $value === $selected ? " selected" : "") .
			">" .
			tohtml($label) .
			"</option>";
	}
	return $html;
}
