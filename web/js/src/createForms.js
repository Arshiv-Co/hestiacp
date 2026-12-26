// New customer and new site forms: suggested username, ready password, package limits and copying
import { randomPassword } from './helpers';

export default function handleCreateForms() {
	handleUsername();
	handleNewPassword();
	handlePackageLimits();
	handleCopyButtons();
	handleSendLogin();
}

// Suggests a username from the domain until someone types their own
function handleUsername() {
	const domain = document.querySelector('[data-create-domain]');
	const username = document.querySelector('[data-create-username]');
	if (!domain || !username) {
		return;
	}

	const taken = new Set(JSON.parse(username.dataset.taken));
	let isOwn = username.value !== '';
	username.addEventListener('input', () => {
		isOwn = username.value !== '';
	});
	domain.addEventListener('input', () => {
		if (!isOwn) {
			username.value = suggestUsername(domain.value, taken);
		}
	});
}

function suggestUsername(domain, taken) {
	const base = domain
		.trim()
		.toLowerCase()
		.replace(/^[a-z]+:\/\//, '')
		.replace(/^www\./, '')
		.split('.')[0]
		.replace(/[^a-z0-9]/g, '')
		.replace(/^\d+/, '')
		.slice(0, 16);
	let name = base;
	for (let number = 2; name !== '' && taken.has(name); number++) {
		name = `${base}${number}`;
	}
	return name;
}

// A strong password is ready from the start; "Generate" makes another one
function handleNewPassword() {
	const input = document.querySelector('[data-create-password]');
	if (!input) {
		return;
	}

	const generate = () => {
		input.value = randomPassword();
		input.dispatchEvent(new Event('input'));
	};
	document.querySelector('[data-create-generate]').addEventListener('click', generate);
	if (input.value === '') {
		generate();
	}
}

function handlePackageLimits() {
	const select = document.querySelector('[data-create-package]');
	if (!select) {
		return;
	}

	const show = () => {
		for (const limits of document.querySelectorAll('[data-package-limits]')) {
			limits.hidden = limits.dataset.packageLimits !== select.value;
		}
	};
	select.addEventListener('change', show);
	show();
}

// Copies a field, or the text the button carries, and says so on the button
function handleCopyButtons() {
	for (const button of document.querySelectorAll('[data-copy]')) {
		const label = button.querySelector('span');
		const text = label.textContent;
		button.addEventListener('click', async () => {
			const field = document.querySelector(`#${button.dataset.copyFrom}`);
			await navigator.clipboard.writeText(field ? field.value : button.dataset.copy);
			label.textContent = button.dataset.copied;
			setTimeout(() => {
				label.textContent = text;
			}, 2000);
		});
	}
}

// Emails the login to the customer without leaving the page, which shows the password only once
function handleSendLogin() {
	const button = document.querySelector('[data-send-login]');
	if (!button) {
		return;
	}

	const status = document.querySelector('[data-send-status]');
	button.addEventListener('click', async () => {
		button.disabled = true;
		const isSent = await sendLogin(button.dataset.sendLogin);
		status.textContent = isSent ? button.dataset.sent : button.dataset.failed;
		status.classList.toggle('field-error', !isSent);
		button.disabled = isSent;
	});
}

async function sendLogin(password) {
	try {
		const token = document.querySelector('#token').getAttribute('token');
		const response = await fetch('/add/done/', {
			method: 'POST',
			body: new URLSearchParams({ token, password }),
		});
		return response.status === 204;
	} catch {
		return false;
	}
}
