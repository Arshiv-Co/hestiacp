// Builds the panel icons from Solar: Bold for actions and titles, Outline for quiet labels. Run `node dev/icons/build-icons.mjs` after changing a list.
import fs from "node:fs/promises";

const CREDIT =
	"Solar icons by 480 Design (https://www.figma.com/community/file/1166831539721848736), CC BY 4.0";
const SPRITE = "web/images/icons.svg";
const LEGACY_CSS = "web/css/src/panel/icons.css";

// #region Icon lists
// Names used by ui_icon() => Solar name without "-bold"
const panelIcons = {
	add: "add-circle",
	app: "widget-plus",
	back: "arrow-left",
	backup: "history",
	bell: "bell",
	"caret-down": "alt-arrow-down",
	chart: "graph-up",
	check: "check-circle",
	clock: "clock-circle",
	cpu: "cpu",
	close: "close-circle",
	copy: "copy",
	customers: "users-group-rounded",
	database: "database",
	dns: "routing-2",
	download: "download-minimalistic",
	files: "folder-with-files",
	firewall: "shield-network",
	forward: "arrow-right",
	help: "question-circle",
	home: "home-2",
	info: "info-circle",
	keyboard: "keyboard",
	log: "document-text",
	login: "login-3",
	logout: "logout-2",
	mail: "letter",
	memory: "sd-card",
	menu: "hamburger-menu",
	moon: "moon",
	more: "menu-dots",
	open: "square-arrow-right-up",
	package: "box",
	pause: "pause",
	pen: "pen",
	play: "play",
	refresh: "refresh",
	search: "magnifer",
	server: "server-square",
	settings: "settings",
	shield: "shield-check",
	site: "global",
	sort: "sort-vertical",
	sun: "sun-2",
	terminal: "code-square",
	traffic: "transfer-horizontal",
	trash: "trash-bin-trash",
	user: "user-circle",
	warning: "danger-triangle",
};

// Names used by ui_icon() for the quiet icons before labels and values => Solar name without "-outline"
const outlineIcons = {
	"line-alias": "link",
	"line-backup": "history",
	"line-clock": "clock-circle",
	"line-code": "code-square",
	"line-cpu": "cpu",
	"line-customers": "users-group-rounded",
	"line-database": "database",
	"line-disk": "ssd-square",
	"line-dns": "routing-2",
	"line-home": "home-2",
	"line-inbox": "inbox",
	"line-ip": "server-path",
	"line-log": "document-text",
	"line-mail": "letter",
	"line-memory": "sd-card",
	"line-package": "box",
	"line-records": "list",
	"line-shield": "shield-check",
	"line-site": "global",
	"line-traffic": "transfer-horizontal",
	"line-warning": "danger-triangle",
};

// Font Awesome names in the original Hestia pages => Solar name without "-bold"
const legacyIcons = {
	"arrow-down": "arrow-down",
	"arrow-down-a-z": "sort-from-top-to-bottom",
	"arrow-left": "arrow-left",
	"arrow-right": "arrow-right",
	"arrow-rotate-left": "restart",
	"arrow-rotate-right": "refresh",
	"arrow-up": "arrow-up",
	"arrow-up-a-z": "sort-from-bottom-to-top",
	"arrows-rotate": "refresh",
	bars: "hamburger-menu",
	bell: "bell",
	"bell-slash": "bell-off",
	binoculars: "document-text",
	"book-atlas": "routing-2",
	"box-open": "box",
	"chart-area": "graph",
	"chart-bar": "chart-2",
	"chart-line": "graph-up",
	"chart-pie": "pie-chart-2",
	check: "check-circle",
	"circle-check": "check-circle",
	"circle-exclamation": "danger-circle",
	"circle-left": "round-arrow-left",
	"circle-minus": "minus-circle",
	"circle-notch": "refresh",
	"circle-plus": "add-circle",
	"circle-question": "question-circle",
	"circle-up": "round-arrow-up",
	"circle-user": "user-circle",
	"circle-xmark": "close-circle",
	clock: "clock-circle",
	"clock-rotate-left": "history",
	clone: "copy",
	"code-branch": "code-square",
	copy: "copy",
	cube: "box",
	database: "database",
	download: "download-minimalistic",
	"earth-americas": "global",
	"earth-europe": "global",
	"envelope-open-text": "letter-opened",
	"envelopes-bulk": "letter",
	ethernet: "server-path",
	exclamation: "danger-triangle",
	eye: "eye",
	"eye-slash": "eye-closed",
	file: "document-text",
	"file-arrow-down": "file-download",
	"file-zipper": "history",
	flask: "test-tube",
	"floppy-disk": "diskette",
	folder: "folder",
	"folder-minus": "remove-folder",
	"folder-open": "folder-with-files",
	gear: "settings",
	globe: "global",
	"hard-drive": "ssd-square",
	inbox: "inbox",
	infinity: "infinite",
	info: "info-circle",
	"info-circle": "info-circle",
	key: "key-minimalistic-square",
	keyboard: "keyboard",
	link: "link",
	list: "list",
	lock: "lock-keyhole",
	magic: "magic-wand-2",
	"magnifying-glass": "magnifer",
	memory: "sd-card",
	microchip: "cpu",
	"paint-brush": "palette",
	"paper-plane": "map-arrow-right",
	pause: "pause",
	pencil: "pen",
	play: "play",
	"puzzle-piece": "puzzle",
	"question-circle": "question-circle",
	"right-from-bracket": "logout-2",
	"right-left": "transfer-horizontal",
	"right-to-bracket": "login-3",
	server: "server-square",
	"shield-halved": "shield-network",
	"square-up-right": "square-arrow-right-up",
	stop: "stop",
	terminal: "code-square",
	"toggle-off": "minus-circle",
	"toggle-on": "check-circle",
	trash: "trash-bin-trash",
	"triangle-exclamation": "danger-triangle",
	user: "user",
	"user-check": "user-check",
	"user-tie": "user-id",
	users: "users-group-rounded",
	vault: "archive",
	xmark: "close-circle",
};
// #endregion

const bold = (name) => `${name}-bold`;
const outline = (name) => `${name}-outline`;
const icons = await loadIcons([
	...[...Object.values(panelIcons), ...Object.values(legacyIcons)].map(bold),
	...Object.values(outlineIcons).map(outline),
]);

const symbol = (id, icon) =>
	`\t<symbol id="${id}" viewBox="0 0 24 24">${icons[icon].body}</symbol>`;
const symbols = [
	...Object.entries(panelIcons).map(([id, name]) => symbol(id, bold(name))),
	...Object.entries(outlineIcons).map(([id, name]) => symbol(id, outline(name))),
];
await fs.writeFile(
	SPRITE,
	`<svg xmlns="http://www.w3.org/2000/svg">\n\t<!-- ${CREDIT} -->\n${symbols.join("\n")}\n</svg>\n`,
);

// WHY: the original pages keep their Font Awesome markup, so upstream updates still merge cleanly
const rules = Object.entries(legacyIcons).map(
	([name, icon]) => `.fa-${name} {\n\t--icon: url("${dataUri(icons[bold(icon)].body)}");\n}`,
);
await fs.writeFile(
	LEGACY_CSS,
	`/* Generated by dev/icons/build-icons.mjs, do not edit. ${CREDIT} */\n${rules.join("\n\n")}\n`,
);
console.log(`${symbols.length} panel icons, ${rules.length} page icons`);

/** Loads the wanted icons from Iconify, the collection behind icones.js.org. */
async function loadIcons(names) {
	const unique = [...new Set(names)].sort();
	const icons = {};
	// The API limits the address length, so ask in small groups
	for (let i = 0; i < unique.length; i += 30) {
		const list = unique.slice(i, i + 30);
		const response = await fetch(`https://api.iconify.design/solar.json?icons=${list.join(",")}`);
		const data = await response.json();
		if (data.not_found?.length) {
			throw new Error(`Not in Solar: ${data.not_found.join(", ")}`);
		}
		for (const [alias, { parent }] of Object.entries(data.aliases ?? {})) {
			data.icons[alias] = data.icons[parent];
		}
		Object.assign(icons, data.icons);
	}
	return icons;
}

function dataUri(content) {
	const svg = `<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'>${content.replaceAll('"', "'")}</svg>`;
	return `data:image/svg+xml,${svg.replaceAll("#", "%23").replaceAll("<", "%3C").replaceAll(">", "%3E")}`;
}
