// Page navigation methods called by shortcuts
import { openPage } from './pageLoader';

const MENU_SELECTOR = '.side-nav .side-link';

export function moveFocusLeft() {
	moveFocusLeftRight('left');
}

export function moveFocusRight() {
	moveFocusLeftRight('right');
}

export function moveFocusDown() {
	moveFocusUpDown('down');
}

export function moveFocusUp() {
	moveFocusUpDown('up');
}

// Navigate to whatever item has been selected in the UI by other shortcuts
export function enterFocused() {
	const focusedMenuLink = document.querySelector(`${MENU_SELECTOR}.focus`);
	if (focusedMenuLink) {
		openPage(focusedMenuLink.href);
		return;
	}

	const activeUnit = document.querySelector(
		'.js-unit.focus .units-table-row-actions .shortcut-enter a',
	);
	if (activeUnit) {
		openPage(activeUnit.href);
	}
}

// Either click or follow a link based on the data-key-action attribute
export function executeShortcut(elm) {
	const action = elm.dataset.keyAction;
	if (action === 'js') {
		return elm.querySelector('.data-controls').click();
	}

	if (action === 'href') {
		openPage(elm.querySelector('a').href);
	}
}

// Moves the highlight one menu item back or forward, starting from the current page
function moveFocusLeftRight(direction) {
	const links = Array.from(document.querySelectorAll(MENU_SELECTOR));
	const from =
		links.find((link) => link.classList.contains('focus')) ??
		links.find((link) => link.ariaCurrent === 'page');
	const next = links[links.indexOf(from) + (direction === 'left' ? -1 : 1)];
	if (!next) {
		return;
	}

	for (const link of links) {
		link.classList.toggle('focus', link === next);
	}
	next.scrollIntoView({ block: 'nearest' });
}

function moveFocusUpDown(direction) {
	const units = Array.from(document.querySelectorAll('.js-unit'));
	const currentFocused = document.querySelector('.js-unit.focus');
	let index = units.indexOf(currentFocused);

	if (index === -1) {
		index = 0;
	}

	if (direction === 'up' && index > 0) {
		index--;
	} else if (direction === 'down' && index < units.length - 1) {
		index++;
	} else {
		return;
	}

	if (currentFocused) {
		currentFocused.classList.remove('focus');
	}

	units[index].classList.add('focus');

	window.scrollTo({
		top: units[index].getBoundingClientRect().top - 200 + window.scrollY,
		behavior: 'smooth',
	});
}
