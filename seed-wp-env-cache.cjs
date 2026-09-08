// One-off helper: seeds wp-env's "latest WordPress version" cache so `wp-env start` doesn't
// need its own online check (a raw dns.resolve() call that fails on this machine because of a
// stale VPN-installed loopback DNS entry — see README.md's Local development section).
// Safe to delete after running once; wp-env only reads this cache when its DNS check fails.
const path = require('path');
const getCacheDirectory = require('./node_modules/@wordpress/env/lib/config/get-cache-directory');
const md5 = require('./node_modules/@wordpress/env/lib/md5');
const { setCache } = require('./node_modules/@wordpress/env/lib/cache');

(async () => {
	const configFilePath = path.resolve(__dirname, '.wp-env.json');
	const cacheDirectoryPath = path.resolve(await getCacheDirectory(), md5(configFilePath));
	await setCache('latestWordPressVersion', '7.1', { workDirectoryPath: cacheDirectoryPath });
	console.log('Seeded wp-env cache at', cacheDirectoryPath);
})();
