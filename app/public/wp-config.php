<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'local' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', 'root' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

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
define( 'AUTH_KEY',          '3%F~M%V|-ZgS|PgKfk$}0,u.=GB>TGhJb$8H^Db|z.VAEp[E05 ;4q|3pWtGQ>Ct' );
define( 'SECURE_AUTH_KEY',   ',sY&bP+uq!Nc]55 8Qu||,Z/J%ficmAB m%Ge%nq -]U]H>E2`$&)[yi@jODDC~ ' );
define( 'LOGGED_IN_KEY',     '+[kGet4ZS]0[e):p;1e74Tt57L$B4;fu9l;k5exNU9[F~j^5]/!1>|Qi+kt]>C0k' );
define( 'NONCE_KEY',         '{%o@&BGU?C_M+)C3M_EM(laJZ0D:xZ=pdM@q+]Ixn_bgQ//a?UE:-l2Z<#K:+|wZ' );
define( 'AUTH_SALT',         'LAxH`pOt~f>Nc;;>m,~yL:_-mnj`mMRGe]YmWD=c,LmLnFSY#,~h[5 E^|zZ2KU!' );
define( 'SECURE_AUTH_SALT',  '>b*n8yMiA,GRmBIHmXUK5`cFxR~T,}0E`j#*cDF&4V&W#/.Ji!d!0a.<RM/zuJUR' );
define( 'LOGGED_IN_SALT',    '>!@,We=mB4r9&N.W3Yx7V|T&sGD!7NEFDBgDi/^dr,BS/*?P(v[,NlxzjH,b8c)U' );
define( 'NONCE_SALT',        'ga4W;=yY~@{|XBF_Rd~@VK/Es[@xKBu;WBTM]UIt$ipKksD8dQ.V)]tTvwEDdx4X' );
define( 'WP_CACHE_KEY_SALT', 'Nlx7y3,DO)mt$j8aUVkM%~,ED!;KynyWFu?qqF#su{^VARuXsZ`54p[T!K;M8E2]' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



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
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'WP_ENVIRONMENT_TYPE', 'local' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
