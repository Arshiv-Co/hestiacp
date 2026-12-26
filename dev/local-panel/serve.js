// Runs the Hestia web UI locally (no server install): PHP dev server + CSS/JS rebuild on change
import { spawn } from 'node:child_process';
import { existsSync, mkdirSync, watch } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(here, '../..');
const tmp = path.join(here, '.tmp');
const php = process.env.PHP_BIN || 'php';
const port = process.env.PORT || '8083';

if (!existsSync(path.join(root, 'web/inc/vendor/autoload.php'))) {
	console.error('PHP dependencies are missing, see dev/local-panel/README.md');
	process.exit(1);
}
mkdirSync(path.join(tmp, 'sessions'), { recursive: true });

// #region Asset builds
let building = false;
let queued = false;

function build() {
	if (building) {
		queued = true;
		return;
	}
	building = true;
	spawn(process.execPath, ['build.js'], { cwd: root, stdio: 'inherit' }).on('exit', () => {
		building = false;
		if (queued) {
			queued = false;
			build();
		}
	});
}

let timer;
for (const dir of ['web/css/src', 'web/js/src']) {
	watch(path.join(root, dir), { recursive: true }, () => {
		clearTimeout(timer);
		timer = setTimeout(build, 150);
	});
}
build();
// #endregion

// #region PHP server
// WHY: PHP 8 lets a script redefine disabled functions, so prepend.php (loaded by router.php) can
// replace the shell calls with demo data and no file under web/ has to change.
const settings = {
	disable_functions: 'exec,shell_exec,passthru,mail',
	'session.save_path': path.join(tmp, 'sessions'),
	display_errors: '0',
	log_errors: '1',
	error_log: path.join(tmp, 'php-errors.log'),
	output_buffering: '4096',
	upload_max_filesize: '64M',
	post_max_size: '64M',
};
const args = Object.entries(settings).flatMap(([key, value]) => ['-d', `${key}=${value}`]);

// Loopback only: this server accepts any password for the demo accounts
const server = spawn(
	php,
	[...args, '-S', `127.0.0.1:${port}`, '-t', path.join(root, 'web'), path.join(here, 'router.php')],
	{ cwd: root, stdio: ['ignore', 'inherit', 'ignore'] },
);
server.on('error', (error) => {
	console.error(`Could not start PHP (${php}):`, error.message);
	process.exit(1);
});
server.on('exit', (code) => process.exit(code ?? 0));
for (const signal of ['SIGINT', 'SIGTERM']) {
	process.on(signal, () => server.kill());
}
console.log(`Hestia panel: http://127.0.0.1:${port}  (user: admin, any password)`);
// #endregion
