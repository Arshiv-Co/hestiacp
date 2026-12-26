// Light and dark switch: changes the page at once and saves the choice in the account
import { createConfirmationDialog } from './helpers';

export default function handleThemeSwitch() {
	// The header is renewed on every page, so the switch is found when it is clicked
	document.addEventListener('click', async (event) => {
		const button = event.target.closest('[data-theme-switch]');
		if (!button) {
			return;
		}

		const previous = document.documentElement.dataset.theme;
		const next = previous === 'dark' ? 'light' : 'dark';
		showTheme(next);
		if (!(await saveTheme(next))) {
			showTheme(previous);
			createConfirmationDialog({ message: button.dataset.themeError });
		}
	});
}

function showTheme(theme) {
	const apply = () => {
		document.documentElement.dataset.theme = theme;
		// Charts are drawn with fixed colours and have to be told
		document.dispatchEvent(new CustomEvent('panel:theme'));
	};
	const isCalm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (document.startViewTransition && !isCalm) {
		// A quick second click cancels the first fade, which is fine
		document.startViewTransition(apply).ready.catch(() => {});
	} else {
		apply();
	}
}

async function saveTheme(theme) {
	try {
		const response = await fetch('/edit/user/theme/', {
			method: 'POST',
			body: new URLSearchParams({
				token: document.querySelector('#token').getAttribute('token'),
				theme: theme === 'dark' ? 'dark' : 'default',
			}),
		});
		// Signed out: the answer is a redirect to the login page
		return response.status === 204;
	} catch {
		return false;
	}
}
