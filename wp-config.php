<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'dreamcar' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         '!luT&@TUO6>i,X6GYO/LUvz6yk!|t;Vv{O1[^XEirZO,db/hBXC*kI*lq-tv:Jii' );
define( 'SECURE_AUTH_KEY',  '%hN>OI/4-;B-X)KRw8vk5X]b R;M.qGasN3fH<]_~m+x-|~8;q*w`3HTQtJS+P{k' );
define( 'LOGGED_IN_KEY',    'j-p}0b1+6~qi0-e1[?+G|K<jc%tn>Y>{u z+Y.ujY8@ck.g0hS(zyNz`O y<)uw&' );
define( 'NONCE_KEY',        '>CXV|rG1Fbf1)0Yt:Iz5sS{C,HO5vwnqm!c`I(H^,rG~%0U5HTjDR#3%M oByWOW' );
define( 'AUTH_SALT',        'O0W~15,_p,RC$FDOb{9=}-jNzV6MhN-v:^I^SpE=x2z-89a$C(yj9zY4@jtA_M^%' );
define( 'SECURE_AUTH_SALT', 'lWCPb`=.NgI15/AkFNGM)YvQZvop~RGMqs0Xq#f1PAXVZy~k}?NQ^?W4d~I#XcF*' );
define( 'LOGGED_IN_SALT',   'O<tXsHw<*aC)c%%ZB-8FK]<L9~~uKsM-6_Zl*Y y[)]rv5Fh*I}z`& o8yju3~j$' );
define( 'NONCE_SALT',       'uo^!{D{n<.lJ4y9S@J+CNAT0m);/CLokduEoy)B!<8fj=2NW9(rGSFdxL,$k8FHh' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
