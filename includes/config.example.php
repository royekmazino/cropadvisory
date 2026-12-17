<?php
/**
 * TEMPLATE - copy this file to config.php and fill in your local values.
 * config.php is listed in .gitignore and must NEVER be committed with
 * real credentials.
 *
 * XAMPP defaults below: MySQL root user with an empty password on the
 * local machine only. For the defense, note this is a configuration
 * risk in production (see README "Server configuration risks").
 */
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'cropadvisory_db',
    'user' => 'root',
    'pass' => '', // local XAMPP default; change if you set a MySQL password
];
