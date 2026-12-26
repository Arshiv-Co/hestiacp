<?php
// Demo data for the local panel; key names mirror the json_list() output of the bin/v-* scripts

$root = dirname(__DIR__, 2);
$version = json_decode(file_get_contents("$root/package.json"), true)["version"];
$stamp = fn(int $daysAgo = 0): array => [
	"TIME" => "09:24:16",
	"DATE" => date("Y-m-d", strtotime("-$daysAgo days")),
];
$active = ["SUSPENDED" => "no"];
$suspended = ["SUSPENDED" => "yes"];

// #region Packages and users
$package = fn(array $limits): array => $limits + [
	"WEB_TEMPLATE" => "default",
	"BACKEND_TEMPLATE" => "PHP-8_3",
	"PROXY_TEMPLATE" => "default",
	"DNS_TEMPLATE" => "default",
	"WEB_DOMAINS" => "10",
	"WEB_ALIASES" => "20",
	"DNS_DOMAINS" => "10",
	"DNS_RECORDS" => "50",
	"MAIL_DOMAINS" => "10",
	"MAIL_ACCOUNTS" => "50",
	"RATE_LIMIT" => "200",
	"DATABASES" => "10",
	"CRON_JOBS" => "10",
	"DISK_QUOTA" => "20480",
	"CPU_QUOTA" => "unlimited",
	"CPU_QUOTA_PERIOD" => "unlimited",
	"MEMORY_LIMIT" => "unlimited",
	"SWAP_LIMIT" => "unlimited",
	"BANDWIDTH" => "102400",
	"NS" => "ns1.example.test,ns2.example.test",
	"SHELL" => "nologin",
	"BACKUPS" => "3",
	"BACKUPS_INCREMENTAL" => "no",
	...$stamp(120),
];
$unlimited = array_fill_keys(
	[
		"WEB_DOMAINS",
		"WEB_ALIASES",
		"DNS_DOMAINS",
		"DNS_RECORDS",
		"MAIL_DOMAINS",
		"MAIL_ACCOUNTS",
		"DATABASES",
		"CRON_JOBS",
		"DISK_QUOTA",
		"BANDWIDTH",
	],
	"unlimited",
);
$packages = [
	"default" => $package($unlimited),
	"business" => $package(["WEB_DOMAINS" => "25", "DISK_QUOTA" => "51200"]),
	"starter" => $package(["WEB_DOMAINS" => "3", "DISK_QUOTA" => "5120"]),
	"system" => $package($unlimited),
];

$user = fn(string $name, string $packageName, array $values): array => $values + [
	"NAME" => $name,
	"PACKAGE" => $packageName,
	"HOME" => "/home/demo",
	"CONTACT" => "demo@example.test",
	"CRON_REPORTS" => "yes",
	"RKEY" => "",
	"TWOFA" => "",
	"QRCODE" => "",
	"ROLE" => "user",
	"SUSPENDED" => "no",
	"SUSPENDED_USERS" => "0",
	"SUSPENDED_WEB" => "0",
	"SUSPENDED_DNS" => "0",
	"SUSPENDED_MAIL" => "0",
	"SUSPENDED_DB" => "0",
	"SUSPENDED_CRON" => "0",
	"IP_AVAIL" => "1",
	"IP_OWNED" => "0",
	"U_USERS" => "0",
	"U_DISK" => "8420",
	"U_DISK_DIRS" => "310",
	"U_DISK_WEB" => "5630",
	"U_DISK_MAIL" => "1860",
	"U_DISK_DB" => "620",
	"U_BANDWIDTH" => "24310",
	"U_WEB_DOMAINS" => "6",
	"U_WEB_SSL" => "4",
	"U_WEB_ALIASES" => "3",
	"U_DNS_DOMAINS" => "2",
	"U_DNS_RECORDS" => "16",
	"U_MAIL_DOMAINS" => "2",
	"U_MAIL_DKIM" => "2",
	"U_MAIL_ACCOUNTS" => "6",
	"U_MAIL_SSL" => "1",
	"U_DATABASES" => "2",
	"U_CRON_JOBS" => "2",
	"U_BACKUPS" => "3",
	"U_BACKUPS_INCREMENTAL" => "0",
	"LANGUAGE" => "en",
	"THEME" => "default",
	"NOTIFICATIONS" => "no",
	"PREF_UI_SORT" => "name",
	"LOGIN_DISABLED" => "no",
	"LOGIN_USE_IPLIST" => "no",
	"LOGIN_ALLOW_IPS" => "",
	"PHPCLI" => "8.3",
	...$packages[$packageName],
];
$users = [
	"admin" => $user("System Administrator", "system", [
		"ROLE" => "admin",
		"SHELL" => "bash",
		"U_USERS" => "4",
		"NOTIFICATIONS" => "yes",
		"IP_OWNED" => "1",
	]),
	"studio" => $user("Studio Demo", "business", [
		"U_DISK" => "31200",
		"U_DISK_WEB" => "22400",
		"U_DISK_MAIL" => "6900",
		"U_DISK_DB" => "1900",
		"U_BANDWIDTH" => "68400",
	]),
	"shop" => $user("Shop Demo", "business", ["U_DISK" => "12800", "NOTIFICATIONS" => "yes"]),
	"blog" => $user("Blog Demo", "starter", ["U_DISK" => "4870", "U_BANDWIDTH" => "1200"]),
	"archive" => $user("Suspended Demo", "starter", ["SUSPENDED" => "yes", "U_DISK" => "940"]),
];
$perUser = fn(callable $make): array => array_combine(
	array_keys($users),
	array_map($make, array_keys($users)),
);
// #endregion

// #region Objects owned by users
$web = fn(string $domain, array $values): array => $values + [
	"IP" => "192.0.2.10",
	"IP6" => "",
	"DOCUMENT_ROOT" => "/home/demo/web/$domain/public_html/",
	"U_DISK" => "1840",
	"U_BANDWIDTH" => "7300",
	"TPL" => "default",
	"ALIAS" => "www.$domain",
	"STATS" => "awstats",
	"STATS_USER" => "",
	"SSL" => "yes",
	"SSL_HOME" => "same",
	"SSL_HTTP3" => "no",
	"LETSENCRYPT" => "yes",
	"FTP_USER" => "",
	"FTP_PATH" => "",
	"AUTH_USER" => "",
	"BACKEND" => "PHP-8_3",
	"PROXY" => "default",
	"PROXY_EXT" => "jpg,png,css,js,svg,webp",
	"SUSPENDED" => "no",
	...$stamp(40),
];
$mail = fn(string $domain, array $values): array => $values + [
	"ANTIVIRUS" => "yes",
	"ANTISPAM" => "yes",
	"REJECT" => "no",
	"RATE_LIMIT" => "200",
	"DKIM" => "yes",
	"CATCHALL" => "",
	"ACCOUNTS" => "3",
	"U_DISK" => "930",
	"SSL" => "yes",
	"SSL_HTTP3" => "no",
	"SUSPENDED" => "no",
	...$stamp(38),
	"WEBMAIL_ALIAS" => "webmail.$domain",
	"WEBMAIL" => "roundcube",
];
$dns = fn(array $values): array => $values + [
	"IP" => "192.0.2.10",
	"IP6" => "",
	"TPL" => "default",
	"TTL" => "14400",
	"EXP" => date("Y-m-d", strtotime("+200 days")),
	"SOA" => "ns1.example.test",
	"SERIAL" => date("Ymd") . "01",
	"DNSSEC" => "no",
	"SRC" => "",
	"RECORDS" => "8",
	"SUSPENDED" => "no",
	...$stamp(38),
];
$database = fn(string $name, string $type, array $state): array => [
	"DATABASE" => $name,
	"DBUSER" => $name,
	"HOST" => "localhost",
	"TYPE" => $type,
	"CHARSET" => "utf8mb4",
	"U_DISK" => "310",
	...$state,
	...$stamp(30),
];
$cron = fn(string $id, array $schedule, string $command, array $state): array => [
	...array_combine(["MIN", "HOUR", "DAY", "MONTH", "WDAY"], $schedule),
	"CMD" => $command,
	"JOB" => $id,
	...$state,
	...$stamp(25),
];
$backup = fn(string $name, int $age): array => [
	"TYPE" => "local",
	"SIZE" => "2140",
	"WEB" => "$name.test,app.$name.test",
	"DNS" => "$name.test",
	"MAIL" => "$name.test",
	"DB" => "{$name}_main",
	"CRON" => "2",
	"UDIR" => ".ssh",
	"RUNTIME" => "4",
	...$stamp($age),
];
$backupName = fn(string $name, int $age): string => "$name." .
	date("Y-m-d", strtotime("-$age days")) .
	"_05-10-02.tar";
$stats = function (string $name) use ($users): array {
	$months = [];
	for ($i = 5; $i >= 0; $i--) {
		$date = date("Y-m-d", strtotime("first day of -$i months"));
		$months[$date] = ["TIME" => "00:20:01"] + $users[$name];
		$months[$date]["U_BANDWIDTH"] = (string) round(
			$users[$name]["U_BANDWIDTH"] * [1, 0.86, 0.91, 0.64, 0.7, 0.52][$i],
		);
	}
	return $months;
};
$log = fn(string $level, string $category, string $message, int $age): array => [
	...$stamp($age),
	"LEVEL" => $level,
	"CATEGORY" => $category,
	"MESSAGE" => $message,
];
$logs = [
	"1" => $log("Info", "Web", "Added web domain (Name: demo.test)", 9),
	"2" => $log("Info", "Security", "Password changed", 6),
	"3" => $log("Warning", "Backup", "Backup finished with warnings", 3),
	"4" => $log("Error", "Web", "SSL certificate renewal failed (Domain: old.test)", 1),
	"5" => $log("Info", "System", "Service restarted (Name: nginx)", 0),
];
// #endregion

// #region Server
$ip = fn(string $status, array $values): array => $values + [
	"OWNER" => "admin",
	"STATUS" => $status,
	"NAME" => "",
	"U_SYS_USERS" => "admin,studio,shop",
	"U_WEB_DOMAINS" => "12",
	"INTERFACE" => "eth0",
	"NETMASK" => "255.255.255.0",
	"NAT" => "",
	...$stamp(200),
];
$rule = fn(
	string $action,
	string $protocol,
	string $port,
	string $comment,
	array $state,
): array => [
	"ACTION" => $action,
	"PROTOCOL" => $protocol,
	"PORT" => $port,
	"IP" => "0.0.0.0/0",
	"COMMENT" => $comment,
	...$state,
	...$stamp(200),
];
$rules = [
	"1" => $rule("ACCEPT", "TCP", "8083", "HESTIA", $active),
	"2" => $rule("ACCEPT", "TCP", "80,443", "WEB", $active),
	"3" => $rule("ACCEPT", "TCP", "22", "SSH", $active),
	"4" => $rule("ACCEPT", "TCP", "25,465,587", "SMTP", $active),
	"5" => $rule("DROP", "TCP", "21", "FTP", $suspended),
];
$service = fn(string $system, string $state, string $cpu, string $memory): array => [
	"SYSTEM" => $system,
	"STATE" => $state,
	"CPU" => $cpu,
	"MEM" => $memory,
	"RTIME" => "18420",
];
$graph = fn(string $type, string $name, string $title): array => [
	"TYPE" => $type,
	"RRD" => $name,
	"TITLE" => $title,
	...$stamp(),
];
$update = fn(string $package, string $description): array => [
	"VERSION" => $version,
	"ARCH" => "amd64",
	"UPDATED" => "yes",
	"DESCR" => $description,
	...$stamp(12),
];
$ssl = [
	"CRT" => "-----BEGIN CERTIFICATE-----\ndemo\n-----END CERTIFICATE-----",
	"KEY" => "demo key",
	"CA" => "",
	"SUBJECT" => "demo.test",
	"ALIASES" => "www.demo.test",
	"NOT_BEFORE" => date("M d H:i:s Y", strtotime("-30 days")) . " GMT",
	"NOT_AFTER" => date("M d H:i:s Y", strtotime("+60 days")) . " GMT",
	"SIGNATURE" => "sha256WithRSAEncryption",
	"PUB_KEY" => "2048 bit",
	"ISSUER" => "Demo CA",
];
$themes = array_map(fn($file) => preg_replace('/(\.min)?\.css$/', "", basename($file)), [
	...glob("$root/web/css/themes/*.min.css"),
	...glob("$root/web/css/themes/custom/*.css"),
]);
$locales = array_map("basename", glob("$root/web/locale/*", GLOB_ONLYDIR));
$serviceConfig = [
	"CONFIG" => [
		"config_path" => "/etc/demo/service.conf",
		"pg_hba_path" => "/etc/demo/pg_hba.conf",
		// nginx
		"worker_processes" => "auto",
		"worker_connections" => "1024",
		"send_timeout" => "60",
		"proxy_connect_timeout" => "30",
		"proxy_send_timeout" => "180",
		"proxy_read_timeout" => "300",
		"client_max_body_size" => "1024m",
		"gzip" => "on",
		"gzip_comp_level" => "4",
		"charset" => "utf-8",
		// PHP
		"memory_limit" => "256M",
		"max_execution_time" => "60",
		"max_input_time" => "60",
		"upload_max_filesize" => "100M",
		"post_max_size" => "100M",
		"display_errors" => "Off",
		"error_reporting" => "E_ALL",
		// MariaDB
		"max_user_connections" => "30",
		"max_connections" => "100",
		"wait_timeout" => "30",
		"interactive_timeout" => "50",
		"max_allowed_packet" => "32M",
	],
];
$config = [
	"ANTISPAM_SYSTEM" => "spamassassin",
	"ANTIVIRUS_SYSTEM" => "clamav-daemon",
	"API" => "no",
	"API_ALLOWED_IP" => "",
	"API_SYSTEM" => "1",
	"APP_NAME" => "Hestia Control Panel",
	"BACKEND_PORT" => "8083",
	"BACKUP" => "/backup",
	"BACKUP_GZIP" => "4",
	"BACKUP_INCREMENTAL" => "no",
	"BACKUP_MODE" => "zstd",
	"BACKUP_SYSTEM" => "local",
	"CRON_SYSTEM" => "cron",
	"DB_PGA_ALIAS" => "phppgadmin",
	"DB_PMA_ALIAS" => "phpmyadmin",
	"DB_SYSTEM" => "mysql,pgsql",
	"DEBUG_MODE" => "false",
	"DEMO_MODE" => "no",
	"DISABLE_IP_CHECK" => "no",
	"DISK_QUOTA" => "no",
	"RESOURCES_LIMIT" => "no",
	"DNS_CLUSTER" => "no",
	"DNS_CLUSTER_SYSTEM" => "hestia",
	"DNS_SYSTEM" => "bind9",
	"ENFORCE_SUBDOMAIN_OWNERSHIP" => "yes",
	"FILE_MANAGER" => "true",
	"FIREWALL_EXTENSION" => "fail2ban",
	"FIREWALL_SYSTEM" => "iptables",
	"FROM_EMAIL" => "",
	"FROM_NAME" => "",
	"FTP_SYSTEM" => "vsftpd",
	"HIDE_DOCS" => "no",
	"IMAP_SYSTEM" => "dovecot",
	"INACTIVE_SESSION_TIMEOUT" => "600",
	"LANGUAGE" => "en",
	"LOGIN_STYLE" => "default",
	"MAIL_SYSTEM" => "exim4",
	"PHPMYADMIN_KEY" => "",
	"PLUGIN_APP_INSTALLER" => "true",
	"PLUGIN_FILE_MANAGER" => "true",
	"PMA_RESTRICT_ACCESS" => "no",
	"POLICY_BACKUP_SUSPENDED_USERS" => "no",
	// Allows typing panel URLs straight into the address bar
	"POLICY_CSRF_STRICTNESS" => "0",
	"POLICY_SYNC_ERROR_DOCUMENTS" => "yes",
	"POLICY_SYNC_SKELETON" => "yes",
	"POLICY_SYSTEM_ENABLE_BACON" => "false",
	"POLICY_SYSTEM_HIDE_ADMIN" => "no",
	"POLICY_SYSTEM_HIDE_SERVICES" => "no",
	"POLICY_SYSTEM_PASSWORD_RESET" => "yes",
	"POLICY_SYSTEM_PROTECTED_ADMIN" => "no",
	"POLICY_USER_CHANGE_THEME" => "yes",
	"POLICY_USER_DELETE_LOGS" => "yes",
	"POLICY_USER_EDIT_DETAILS" => "yes",
	"POLICY_USER_EDIT_DNS_TEMPLATES" => "yes",
	"POLICY_USER_EDIT_WEB_TEMPLATES" => "yes",
	"POLICY_USER_VIEW_LOGS" => "yes",
	"POLICY_USER_VIEW_SUSPENDED" => "no",
	"PROXY_PORT" => "80",
	"PROXY_SSL_PORT" => "443",
	"PROXY_SYSTEM" => "nginx",
	"RELEASE_BRANCH" => "local",
	"REPOSITORY" => "",
	"ROOT_USER" => "admin",
	"SERVER_SMTP_ADDR" => "",
	"SERVER_SMTP_HOST" => "",
	"SERVER_SMTP_PASSWD" => "",
	"SERVER_SMTP_PORT" => "",
	"SERVER_SMTP_SECURITY" => "",
	"SERVER_SMTP_USER" => "",
	"SMTP_RELAY" => "",
	"SMTP_RELAY_HOST" => "",
	"SMTP_RELAY_PORT" => "",
	"SMTP_RELAY_USER" => "",
	"STATS_SYSTEM" => "awstats",
	"SUBJECT_EMAIL" => "{{subject}}",
	"SUPPORT_DNSSEC" => "no",
	"THEME" => "default",
	"TITLE" => "{{page}} - {{hostname}} - {{appname}}",
	"UPDATE_AVAILABLE" => "no",
	"UPGRADE_SEND_EMAIL" => "false",
	"UPGRADE_SEND_EMAIL_LOG" => "false",
	"USE_SERVER_SMTP" => "false",
	"VERSION" => $version,
	"WEBMAIL_ALIAS" => "webmail",
	"WEBMAIL_SYSTEM" => "roundcube,snappymail",
	"WEB_BACKEND" => "php-fpm",
	"WEB_PORT" => "8080",
	"WEB_RGROUPS" => "www-data",
	"WEB_SSL" => "mod_ssl",
	"WEB_SSL_PORT" => "8443",
	"WEB_SYSTEM" => "apache2",
	"WEB_TERMINAL" => "true",
	"WEB_TERMINAL_PORT" => "8085",
];
// #endregion

return [
	// Builders for accounts and domains created while using the demo
	"make" => ["user" => $user, "web" => $web, "dns" => $dns, "mail" => $mail],
	"users" => $users,
	"packages" => $packages,
	"ssl" => $ssl,

	// Lists where the first argument is the owner
	"byUser" => [
		"v-list-web-domains" => $perUser(
			fn($name) => [
				"$name.test" => $web("$name.test", []),
				"app.$name.test" => $web("app.$name.test", [
					"U_DISK" => "3100",
					"STATS" => "",
					...$stamp(12),
				]),
				"blog.$name.test" => $web("blog.$name.test", [
					"U_DISK" => "640",
					"U_BANDWIDTH" => "2100",
					"ALIAS" => "news.$name.test",
					...$stamp(90),
				]),
				"shop.$name.test" => $web("shop.$name.test", [
					"U_DISK" => "9200",
					"U_BANDWIDTH" => "18400",
					...$stamp(210),
				]),
				"landing.$name.test" => $web("landing.$name.test", [
					"U_DISK" => "85",
					"U_BANDWIDTH" => "320",
					"SSL" => "no",
					"LETSENCRYPT" => "no",
					...$stamp(2),
				]),
				"old.$name.test" => $web("old.$name.test", [
					"SSL" => "no",
					"LETSENCRYPT" => "no",
					"SUSPENDED" => "yes",
				]),
			],
		),
		"v-list-dns-domains" => $perUser(
			fn($name) => ["$name.test" => $dns([]), "old.$name.test" => $dns($suspended)],
		),
		"v-list-mail-domains" => $perUser(
			fn($name) => [
				"$name.test" => $mail("$name.test", []),
				"old.$name.test" => $mail("old.$name.test", ["SSL" => "no", "SUSPENDED" => "yes"]),
			],
		),
		"v-list-databases" => $perUser(
			fn($name) => [
				"{$name}_main" => $database("{$name}_main", "mysql", $active),
				"{$name}_stats" => $database("{$name}_stats", "pgsql", $suspended),
			],
		),
		"v-list-cron-jobs" => $perUser(
			fn($name) => [
				"1" => $cron("1", ["*/5", "*", "*", "*", "*"], "php /home/$name/cron.php", $active),
				"2" => $cron("2", ["0", "3", "*", "*", "0"], "/home/$name/cleanup.sh", $suspended),
			],
		),
		"v-list-user-backups" => $perUser(
			fn($name) => [
				$backupName($name, 2) => $backup($name, 2),
				$backupName($name, 1) => $backup($name, 1),
				$backupName($name, 0) => $backup($name, 0),
			],
		),
		"v-list-user-stats" => $perUser($stats),
		"v-list-user-log" => $perUser(fn() => $logs) + ["system" => $logs],
		"v-list-user-auth-log" => $perUser(
			fn() => [
				"1" => [
					...$stamp(1),
					"IP" => "198.51.100.7",
					"ACTION" => "login",
					"STATUS" => "failed",
					"USER_AGENT" => "Mozilla/5.0 (Windows NT 10.0) Firefox/140.0",
					"SESSION" => "",
					"ACTIVE" => "no",
				],
				"2" => [
					...$stamp(),
					"IP" => "127.0.0.1",
					"ACTION" => "login",
					"STATUS" => "success",
					"USER_AGENT" => "Mozilla/5.0 (Windows NT 10.0) Chrome/140.0",
					"SESSION" => "",
					"ACTIVE" => "yes",
				],
			],
		),
		"v-list-user-notifications" => $perUser(
			fn() => [
				"1" => [
					"TOPIC" => "Backup finished",
					"NOTICE" => "<p>The daily backup completed.</p>",
					"TYPE" => "",
					"ACK" => "no",
					"PRIORITY" => "0",
					...$stamp(1),
				],
				"2" => [
					"TOPIC" => "Welcome",
					"NOTICE" => "<p>This is demo data from the local panel.</p>",
					"TYPE" => "",
					"ACK" => "no",
					"PRIORITY" => "1",
					...$stamp(3),
				],
			],
		),
		"v-list-user-ips" => $perUser(
			fn() => [
				"192.0.2.10" => [
					"OWNER" => "admin",
					"STATUS" => "shared",
					"NAME" => "",
					"NAT" => "",
				],
			],
		),
		"v-list-user-ssh-key" => $perUser(
			fn() => ["demo@laptop" => ["ID" => "demo@laptop", "KEY" => "AAAAC3NzaC1lZDI1NTE5DEMO"]],
		),
		"v-list-user-backup-exclusions" => $perUser(
			fn($name) => [
				"WEB" => ["app.$name.test" => "public_html/cache"],
				"DNS" => [],
				"MAIL" => [],
				"DB" => [],
				"CRON" => [],
				"USER" => [],
			],
		),
		"v-list-user-ns" => $perUser(fn() => ["ns1.example.test", "ns2.example.test"]),
	],

	// Single-object command => [list it reads from, keys only the single command returns]
	"single" => [
		"v-list-web-domain" => [
			"v-list-web-domains",
			[
				"SSL_FORCE" => "yes",
				"SSL_HSTS" => "no",
				"SSL_KEY_ALGO" => "",
				"LETSENCRYPT_FAIL_COUNT" => "0",
				"FASTCGI_CACHE" => "",
				"FASTCGI_DURATION" => "",
				"REDIRECT" => "",
				"REDIRECT_CODE" => "",
				"CUSTOM_DOCROOT" => "",
			],
		],
		"v-list-dns-domain" => ["v-list-dns-domains", []],
		"v-list-mail-domain" => [
			"v-list-mail-domains",
			[
				"DKIM_SELECTOR" => "mail",
				"SSL_KEY_ALGO" => "",
				"LETSENCRYPT" => "yes",
				"U_SMTP_RELAY" => "",
				"U_SMTP_RELAY_HOST" => "",
				"U_SMTP_RELAY_PORT" => "",
				"U_SMTP_RELAY_USERNAME" => "",
			],
		],
		"v-list-database" => ["v-list-databases", []],
		"v-list-cron-job" => ["v-list-cron-jobs", []],
		"v-list-user-backup" => ["v-list-user-backups", []],
	],

	"dnsRecords" => array_map(
		fn($record) => array_combine(["ID", "RECORD", "TYPE", "PRIORITY", "VALUE"], $record) + [
			"SUSPENDED" => "no",
			...$stamp(38),
			"TTL" => "14400",
		],
		[
			"1" => ["1", "@", "NS", "", "ns1.example.test."],
			"2" => ["2", "@", "A", "", "192.0.2.10"],
			"3" => ["3", "www", "A", "", "192.0.2.10"],
			"4" => ["4", "@", "MX", "10", "mail.example.test."],
			"5" => ["5", "@", "TXT", "", '"v=spf1 a mx ip4:192.0.2.10 -all"'],
		],
	),
	"mailAccounts" => array_map(
		fn($values) => $values + [
			"ALIAS" => "",
			"FWD" => "",
			"FWD_ONLY" => "",
			"AUTOREPLY" => "no",
			"QUOTA" => "1024",
			"U_DISK" => "310",
			"SUSPENDED" => "no",
			...$stamp(20),
		],
		[
			"info" => ["ALIAS" => "contact,hello"],
			"sales" => ["U_DISK" => "870", "FWD" => "team@example.test"],
			"old" => ["SUSPENDED" => "yes", "QUOTA" => "unlimited"],
		],
	),
	"dnssec" => [
		"RECORD" => "demo.test. IN DNSKEY 257 3 13 DEMO",
		"KEYTAG" => "12345",
		"FLAG" => "257",
		"ALGORITHM" => "13",
		"KEY" => "DEMO",
		"DS" => "demo.test. IN DS 12345 13 2 DEMO",
	],
	"accessKeys" => [
		"DEMOKEY0000000000000" => [
			"ACCESS_KEY_ID" => "DEMOKEY0000000000000",
			"USER" => "admin",
			"PERMISSIONS" => ["billing"],
			"COMMENT" => "Demo key",
			...$stamp(14),
		],
	],

	// JSON answers that do not depend on arguments
	"static" => [
		"v-list-sys-config" => ["config" => $config],
		"v-list-sys-info" => [
			"sysinfo" => [
				"HOSTNAME" => "panel.example.test",
				"OS" => "Debian",
				"VERSION" => "12",
				"ARCH" => "x86_64",
				"HESTIA" => $version,
				"RELEASE" => "local",
				"UPTIME" => "18420",
				"LOADAVERAGE" => "0.42 / 0.38 / 0.31",
			],
		],
		"v-list-sys-services" => [
			"nginx" => $service("reverse proxy", "running", "0.8", "64"),
			"apache2" => $service("web server", "running", "2.1", "310"),
			"php8.3-fpm" => $service("PHP interpreter", "running", "3.4", "420"),
			"mariadb" => $service("database server", "running", "4.2", "780"),
			"postgresql" => $service("database server", "running", "0.3", "120"),
			"bind9" => $service("DNS server", "running", "0.1", "48"),
			"exim4" => $service("mail server", "running", "0.2", "36"),
			"dovecot" => $service("POP/IMAP server", "running", "0.1", "28"),
			"clamav-daemon" => $service("email anti-virus", "stopped", "0", "0"),
			"spamassassin" => $service("email spam filter", "running", "0.2", "140"),
			"vsftpd" => $service("FTP server", "running", "0", "4"),
			"cron" => $service("job scheduler", "running", "0", "3"),
			"ssh" => $service("SSH server", "running", "0", "9"),
			"iptables" => $service("firewall", "running", "0", "0"),
			"fail2ban" => $service("brute-force protection", "running", "0.4", "52"),
		],
		"v-list-sys-ips" => [
			"192.0.2.10" => $ip("shared", ["NAME" => "panel.example.test"]),
			"192.0.2.11" => $ip("dedicated", ["OWNER" => "studio", "U_WEB_DOMAINS" => "3"]),
		],
		"v-list-sys-interfaces" => ["eth0"],
		"v-list-sys-rrd" => [
			"1" => $graph("la", "la", "Load Average"),
			"2" => $graph("mem", "mem", "Memory Usage"),
			"3" => $graph("web", "nginx", "NGINX Usage"),
			"4" => $graph("db", "mysql_localhost", "MySQL Usage on localhost"),
			"5" => $graph("mail", "mail", "Exim Usage"),
			"6" => $graph("net", "net_eth0", "Bandwidth Usage eth0"),
		],
		"v-list-sys-hestia-updates" => [
			"hestia" => $update("hestia", "core package"),
			"hestia-nginx" => $update("hestia-nginx", "internal web server"),
			"hestia-php" => $update("hestia-php", "internal PHP interpreter"),
		],
		"v-list-sys-languages" => array_values(array_unique(["en", ...$locales])),
		"v-list-sys-themes" => $themes,
		"v-list-sys-php" => ["8.2", "8.3", "8.4"],
		"v-list-sys-shells" => ["bash", "nologin", "sh"],
		"v-list-sys-webmail" => ["roundcube", "snappymail"],
		"v-list-sys-hestia-ssl" => ["HESTIA" => $ssl],
		"v-get-sys-timezones" => DateTimeZone::listIdentifiers(),
		"v-list-firewall" => $rules,
		"v-list-firewall-ipv6" => array_map(
			fn($entry) => array_diff_key($entry, ["IP" => 0]) + ["IP6" => "::/0"],
			$rules,
		),
		"v-list-firewall-ban" => [
			"198.51.100.23" => ["IP" => "198.51.100.23", "CHAIN" => "SSH", ...$stamp()],
			"203.0.113.80" => ["IP" => "203.0.113.80", "CHAIN" => "WEB", ...$stamp(1)],
		],
		"v-list-firewall-ipset" => [
			"blocklist" => [
				"IP_VERSION" => "v4",
				"AUTOUPDATE" => "yes",
				"SUSPENDED" => "no",
				"SOURCE" => "https://example.test/blocklist.txt",
				...$stamp(10),
			],
		],
		"v-list-firewall-ipset-ipv6" => new stdClass(),
		"v-list-apis" => [
			"billing" => ["COMMANDS" => ["v-add-user", "v-list-users"], "ROLE" => "admin"],
			"purge-nginx-cache" => ["COMMANDS" => ["v-purge-nginx-cache"], "ROLE" => "user"],
		],
		"v-list-users-stats" => $stats("admin"),
		"v-list-database-hosts" => [
			[
				"HOST" => "localhost",
				"PORT" => "3306",
				"TYPE" => "mysql",
				"CHARSETS" => "UTF8MB4,UTF8",
				"MAX_DB" => "500",
				"U_SYS_USERS" => "admin",
				"U_DB_BASES" => "5",
				"TPL" => "",
				...$active,
				...$stamp(200),
			],
			[
				"HOST" => "localhost",
				"PORT" => "5432",
				"TYPE" => "pgsql",
				"CHARSETS" => "UTF8",
				"MAX_DB" => "500",
				"U_SYS_USERS" => "admin",
				"U_DB_BASES" => "5",
				"TPL" => "template1",
				...$active,
				...$stamp(200),
			],
		],
		"v-list-remote-dns-hosts" => new stdClass(),
		"v-list-web-templates" => ["default", "hosting", "wordpress"],
		"v-list-web-templates-backend" => ["default", "no-php", "PHP-8_2", "PHP-8_3", "PHP-8_4"],
		"v-list-web-templates-proxy" => ["caching", "default", "hosting"],
		"v-list-dns-templates" => ["child-ns", "default", "gmail", "office365"],
		"v-list-web-stats" => ["none", "awstats"],
		"v-list-web-domain-backendtpl-all" => array_map(
			fn($name) => ["backend" => "PHP-8_3", "user" => $name, "domain" => "$name.test"],
			array_keys($users),
		),
		"v-list-mail-domain-dkim-dns" => [
			"mail._domainkey" => ["TTL" => "3600", "TXT" => "'v=DKIM1; k=rsa; p=DEMO'"],
		],
		"v-list-user-backups-restic" => [],
		...array_fill_keys(
			array_map(fn($name) => "v-list-sys-$name-config", [
				"clamd",
				"dovecot",
				"mysql",
				"nginx",
				"pgsql",
				"php",
				"proftpd",
				"spamd",
				"vsftpd",
			]),
			$serviceConfig,
		),
	],

	// Plain-text answers
	"text" => [
		"v-get-sys-timezone" => "UTC",
		"v-list-sys-hestia-autoupdate" => "Enabled",
		"v-open-fs-config" => "# Demo configuration file\nsetting = value",
		"v-list-sys-cpu-status" => "top - demo output\n%Cpu(s): 4.2 us, 1.1 sy, 94.7 id",
		"v-list-sys-memory-status" => "        total   used   free\nMem:    32768   9216  23552",
		"v-list-sys-disk-status" =>
			"Filesystem  Size  Used Avail Use%\n/dev/sda1   960G  212G  748G  23%",
		"v-list-sys-network-status" => "tcp  0  0 0.0.0.0:443  0.0.0.0:*  LISTEN",
		"v-list-sys-web-status" => "Demo web server status",
		"v-list-sys-dns-status" => "Demo DNS server status",
		"v-list-sys-mail-status" => "Demo mail queue status",
		"v-list-sys-db-status" => "Demo database status",
		"v-list-web-domain-accesslog" => '127.0.0.1 - - "GET / HTTP/2.0" 200 5120',
		"v-list-web-domain-errorlog" => "[error] demo entry",
	],
];
