// Hestia additions to FileGator: panel theme, folder sidebar, file type icons, keyboard access
(() => {
	const root = document.documentElement;

	// #region Theme
	// WHY: app.css follows the operating system's dark mode; the panel has its own theme setting
	for (const sheet of document.styleSheets) {
		if (!sheet.href?.includes('/fm/css/app.css')) continue;
		for (const rule of sheet.cssRules) {
			if (rule.media?.mediaText.includes('prefers-color-scheme')) {
				rule.media.mediaText = root.dataset.theme === 'dark' ? 'all' : 'not all';
			}
		}
	}
	// #endregion

	// #region Header
	/** Hestia handles login and logout, so FileGator's own links are relabelled and unhooked. */
	function patchHeader() {
		const profile = document.querySelector('.navbar-item.profile:not([data-patched])');
		if (profile) {
			const copy = profile.cloneNode(true);
			copy.dataset.patched = '';
			profile.replaceWith(copy);
		}
		const logout = document.querySelector('.navbar-item.logout');
		if (logout && logout.textContent !== 'Exit to Control Panel') {
			logout.textContent = 'Exit to Control Panel';
		}
	}
	// #endregion

	// #region Folder from the link
	// WHY: FileGator always starts at "/" and drops the folder a panel link asks for,
	// so it is opened again as soon as the first list is on the page
	let requested = new URLSearchParams(location.hash.split('?')[1]).get('cd');
	root.toggleAttribute('data-opening', Boolean(requested));
	setTimeout(() => root.removeAttribute('data-opening'), 4000);

	function openRequestedFolder() {
		if (requested && document.querySelector('.file-row') && !location.hash.includes('cd=')) {
			location.hash = `#/?cd=${encodeURIComponent(requested)}`;
			requested = null;
		} else if (!requested) {
			root.removeAttribute('data-opening');
		}
	}
	// #endregion

	// #region File rows
	const kinds = {
		code: 'php js mjs ts css scss html htm xml json yml yaml py sh sql twig tpl vue htaccess env',
		image: 'png jpg jpeg gif svg webp avif ico bmp',
		archive: 'zip gz tgz tar rar 7z bz2 xz zst',
		media: 'mp4 webm mov avi mkv mp3 wav ogg flac',
		text: 'txt md log csv ini conf config pdf doc docx',
	};
	const kindByExtension = Object.fromEntries(
		Object.entries(kinds).flatMap(([kind, list]) => list.split(' ').map((ext) => [ext, kind])),
	);

	function patchRows() {
		for (const row of document.querySelectorAll('.file-row')) {
			const name = row.querySelector('a.name')?.textContent.trim() ?? '';
			const kind = row.classList.contains('type-file')
				? (kindByExtension[name.split('.').pop().toLowerCase()] ?? '')
				: '';
			// Vue reuses rows, so the values are written again whenever the name changes
			if (row.dataset.kind !== kind) row.dataset.kind = kind;
			row.querySelector('.checkbox-cell input')?.setAttribute('aria-label', name);
			row.querySelector('.dropdown-trigger button')?.setAttribute('aria-label', `Actions: ${name}`);
		}
	}
	// #endregion

	// #region Keyboard access
	const labels = { search: 'Search', sitemap: 'Folders' };

	/** FileGator uses links without href as buttons; make them reachable with the keyboard. */
	function patchControls() {
		const controls = document.querySelectorAll(
			'#browser a:not([href], [tabindex], .add-new), .navbar-item.logout:not([tabindex]), .tree-list a:not([tabindex])',
		);
		for (const control of controls) {
			control.tabIndex = 0;
			control.setAttribute('role', 'button');
			if (labels[control.id]) {
				control.setAttribute('aria-label', labels[control.id]);
				control.title = labels[control.id];
			}
		}
		document.querySelector('.add-new .dropdown-trigger')?.setAttribute('tabindex', '0');
	}

	document.addEventListener('keydown', (event) => {
		if (event.key !== 'Enter' && event.key !== ' ') return;
		if (event.target.matches('a:not([href]), .dropdown-trigger')) {
			event.preventDefault();
			(event.target.querySelector('span') ?? event.target).click();
		}
	});
	// #endregion

	// #region Folder sidebar
	const wide = window.matchMedia('(width >= 1024px)');
	/** Folder path -> names of its sub-folders; missing until it has been read. */
	const children = new Map();
	const open = new Set(['/']);
	let sidebar;
	let csrfToken;
	let lastListing;

	// WHY: after a reload FileGator reopens the last folder without putting it in the address
	const currentFolder = () => {
		const parts = [...document.querySelectorAll('.breadcrumb li')].slice(1);
		return `/${parts.map((part) => part.textContent.trim()).join('/')}`;
	};
	const join = (parent, name) => `${parent === '/' ? '' : parent}/${name}`;
	const ancestors = (path) => {
		const parts = path.split('/').filter(Boolean);
		return ['/', ...parts.map((_, i) => `/${parts.slice(0, i + 1).join('/')}`)];
	};

	async function readFolder(path) {
		if (!csrfToken) {
			const session = await fetch('/fm/?r=/getuser', { headers: { Accept: 'application/json' } });
			csrfToken = session.headers.get('X-CSRF-Token');
		}
		const response = await fetch('/fm/?r=/getdir', {
			method: 'POST',
			headers: {
				Accept: 'application/json',
				'Content-Type': 'application/json',
				'X-CSRF-Token': csrfToken,
			},
			body: JSON.stringify({ dir: path }),
		});
		if (!response.ok) return;
		const { data } = await response.json();
		const names = data.files.filter((file) => file.type === 'dir').map((file) => file.name);
		children.set(
			path,
			names.sort((a, b) => a.localeCompare(b)),
		);
	}

	function renderNode(path, name) {
		const names = children.get(path);
		const isOpen = open.has(path) && names?.length > 0;
		const item = document.createElement('li');
		const line = document.createElement('div');
		line.className = 'fm-node';

		const toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.dataset.path = path;
		toggle.hidden = names?.length === 0;
		toggle.setAttribute('aria-expanded', String(isOpen));
		toggle.setAttribute('aria-label', name);

		const link = document.createElement('a');
		link.href = `#/?cd=${encodeURIComponent(path)}`;
		link.textContent = name;
		link.title = name;
		if (path === currentFolder()) link.setAttribute('aria-current', 'page');

		line.append(toggle, link);
		item.append(line);
		if (isOpen) {
			const list = document.createElement('ul');
			list.append(...names.map((child) => renderNode(join(path, child), child)));
			item.append(list);
		}
		return item;
	}

	function renderSidebar() {
		const focused = document.activeElement?.closest?.('.fm-sidebar button')?.dataset.path;
		const list = document.createElement('ul');
		list.append(renderNode('/', 'Home'));
		sidebar.querySelector('ul').replaceWith(list);
		if (focused) list.querySelector(`button[data-path="${CSS.escape(focused)}"]`)?.focus();
	}

	async function toggleFolder(path) {
		if (open.has(path)) {
			open.delete(path);
		} else {
			open.add(path);
			if (!children.has(path)) await readFolder(path);
		}
		renderSidebar();
	}

	/** Follows the list on the page: opens the way to the folder and picks up new or removed ones. */
	async function syncSidebar() {
		if (!wide.matches || !document.querySelector('.b-table')) return;
		const folder = currentFolder();
		const names = [...document.querySelectorAll('.file-row.type-dir a.name')].map((link) =>
			link.textContent.trim(),
		);
		const listing = JSON.stringify([folder, names]);
		if (listing === lastListing) return;
		lastListing = listing;

		if (!sidebar) {
			sidebar = document.createElement('nav');
			sidebar.className = 'fm-sidebar';
			sidebar.setAttribute('aria-labelledby', 'fm-folders');
			sidebar.innerHTML = '<h2 id="fm-folders">Folders</h2><ul></ul>';
			sidebar.addEventListener('click', ({ target }) => {
				const { path } = target.closest('button')?.dataset ?? {};
				if (path) toggleFolder(path);
			});
			document.body.append(sidebar);
		}
		const path = ancestors(folder);
		for (const parent of path) open.add(parent);
		await Promise.all(
			path.filter((parent) => parent === folder || !children.has(parent)).map(readFolder),
		);
		renderSidebar();
	}
	// #endregion

	// #region Keep up with the Vue app
	let timer;
	function refresh() {
		openRequestedFolder();
		patchHeader();
		patchRows();
		patchControls();
		syncSidebar();
	}
	const schedule = () => {
		clearTimeout(timer);
		timer = setTimeout(refresh, 60);
	};
	new MutationObserver((changes) => {
		if (changes.some((change) => !sidebar?.contains(change.target))) schedule();
	}).observe(document.body, { childList: true, subtree: true, characterData: true });
	wide.addEventListener('change', schedule);
	refresh();
	// #endregion
})();
