// Opens panel pages without a full reload: fetches the page and swaps the part next to the side menu

// WHY: only plain pages. Links that do something (log in as, delete, suspend, download) and pages with
// a live connection or their own app (terminal, file manager) always load the normal way.
const PAGE_PATHS = /^\/(list|add|edit|search)\//;
const FULL_LOAD_PATHS =
	/^\/(list\/(terminal|notifications)|add\/cron\/(autoupdate|reports)|edit\/server\/(iptables|web-terminal))\//;
const SLOW_AFTER_MS = 150;

let onPageReady;
let current;
let request;

/** @param {() => void} callback runs after every swap to attach the page's scripts */
export default function handlePageLoader(callback) {
	if (!document.querySelector('.has-menu .page')) {
		return;
	}
	onPageReady = callback;
	current = pageKey(location);
	history.scrollRestoration = 'manual';
	// After a reload or a normal "back", the place on the page comes from the history entry
	restoreScroll();
	window.addEventListener('pagehide', rememberScroll);

	document.addEventListener('click', (event) => {
		const link = event.target.closest?.('a[href]');
		if (link && isPlainClick(event, link) && canSwap(link)) {
			event.preventDefault();
			openPage(link.href);
		}
	});
	document.addEventListener('submit', (event) => {
		const form = event.target;
		if (event.defaultPrevented || form.method !== 'get' || !canSwap(new URL(form.action))) {
			return;
		}
		event.preventDefault();
		const url = new URL(form.action);
		url.search = new URLSearchParams(new FormData(form, event.submitter));
		openPage(url.href);
	});
	window.addEventListener('popstate', () => {
		// Moving to an anchor on the same page also ends up here
		if (pageKey(location) !== current) {
			load(location.href, { isHistory: true });
		}
	});
}

/** Opens a page of the panel, without a reload where that is possible. */
export function openPage(href) {
	const url = new URL(href, location.href);
	if (!onPageReady || !canSwap(url)) {
		location.href = url.href;
		return;
	}
	load(url.href, { isHistory: false });
}

// #region Which links
const pageKey = (url) => url.pathname + url.search;

function canSwap(url) {
	return (
		url.origin === location.origin &&
		PAGE_PATHS.test(url.pathname) &&
		!FULL_LOAD_PATHS.test(url.pathname) &&
		!FULL_LOAD_PATHS.test(location.pathname)
	);
}

function isPlainClick(event, link) {
	return (
		!event.defaultPrevented &&
		event.button === 0 &&
		!(event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) &&
		(link.target === '' || link.target === '_self') &&
		!link.hasAttribute('download') &&
		!(link.hash && pageKey(link) === pageKey(location))
	);
}
// #endregion

// #region Loading
async function load(href, { isHistory }) {
	request?.abort();
	request = new AbortController();
	const { signal } = request;
	const root = document.documentElement;
	const slowTimer = setTimeout(() => root.classList.add('is-loading'), SLOW_AFTER_MS);

	try {
		const response = await fetch(href, { signal, headers: { Accept: 'text/html' } });
		const html = await response.text();
		const url = new URL(response.url);
		const next = new DOMParser().parseFromString(html, 'text/html');
		if (!response.ok || !canSwap(url) || !isSamePanel(next)) {
			// Signed out, an error page, or a panel that was just updated
			location.href = response.redirected ? url.href : href;
			return;
		}
		if (!isHistory) {
			rememberScroll();
		}
		url.hash = new URL(href).hash;
		if (isHistory) {
			history.replaceState(history.state, '', url);
		} else {
			history.pushState(null, '', url);
		}
		current = pageKey(url);
		swap(next);
		if (isHistory) {
			restoreScroll();
		} else {
			window.scrollTo({ top: 0, behavior: 'instant' });
		}
	} catch (error) {
		if (error.name !== 'AbortError') {
			location.href = href;
		}
	} finally {
		// A newer click has its own timer and its own indicator
		clearTimeout(slowTimer);
		if (request.signal === signal) {
			root.classList.remove('is-loading');
		}
	}
}

/** The same user, menu and build; anything else needs a fresh start. */
function isSamePanel(next) {
	const scriptOf = (page) => page.querySelector('script[src*="main.min.js"]')?.getAttribute('src');
	const accountOf = (page) => page.querySelector('.account-text')?.textContent;
	return (
		next.querySelector('.has-menu .page') !== null &&
		scriptOf(next) === scriptOf(document) &&
		accountOf(next) === accountOf(document)
	);
}

function swap(next) {
	// Lets the old page stop what it still has running, such as charts
	document.dispatchEvent(new CustomEvent('panel:leave'));

	document.title = next.title;
	document.body.className = next.body.className;
	const error = 'meta[name="panel-error"]';
	document.querySelector(error).content = next.querySelector(error).content;
	document
		.querySelector('#token')
		.setAttribute('token', next.querySelector('#token').getAttribute('token'));
	for (const dialog of document.querySelectorAll('dialog[open]')) {
		dialog.close();
	}

	// The menu keeps its own scroll position; its links and numbers are renewed
	document
		.querySelector('.side-nav')
		.replaceChildren(...next.querySelector('.side-nav').childNodes);
	document.querySelector('.page').replaceWith(next.querySelector('.page'));

	// Screen readers and the Tab key continue from the new page
	document.querySelector('#content').focus({ preventScroll: true });
	Alpine.nextTick(() => {
		onPageReady();
		document.dispatchEvent(new CustomEvent('panel:load'));
	});
}
// #endregion

// #region Scroll position
function rememberScroll() {
	history.replaceState({ ...history.state, scroll: window.scrollY }, '');
}

function restoreScroll() {
	window.scrollTo({ top: history.state?.scroll ?? 0, behavior: 'instant' });
}
// #endregion
