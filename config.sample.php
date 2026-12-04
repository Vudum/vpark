<?php
// Copy this file to config.php and fill in your own values.
return [
    // 'sqlite' = local test on your computer (no MySQL needed). 'mysql' = live server.
    'db_driver' => 'mysql',

    // cPanel > MySQL Databases
    'db_host' => 'localhost',
    'db_name' => 'cpaneluser_vpark',
    'db_user' => 'cpaneluser_vpark',
    'db_pass' => 'CHANGE_ME',

    // Owner login. Make the hash with setup.php, paste it here, then delete setup.php.
    'owner_user'      => 'owner',
    'owner_pass_hash' => '',

    'timezone' => 'Asia/Kolkata',
    'base_url' => 'https://lvudum.com/vpark',
    'lot_name' => 'Sri Venkata Chaitanya Parking',
];
