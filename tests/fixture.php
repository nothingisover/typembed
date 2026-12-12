<?php

/**
 * Stage the PHP entry and resolver at the paths used by the install ZIP.
 */
function plugin_fixture($platform, $filename)
{
    $root = dirname(__DIR__);
    $fixture = tempnam(sys_get_temp_dir(), 'typembed-test-');
    unlink($fixture);
    mkdir($fixture);
    mkdir($fixture . '/src');
    $shared = array('Resolver.php', 'Settings.php', 'Player.php', 'Messages.php', 'messages.json', 'player.css');
    foreach ($shared as $file) {
        copy("$root/src/$file", "$fixture/src/$file");
    }
    $entry = $fixture . '/' . $filename;
    copy("$root/platforms/$platform/$filename", $entry);
    register_shutdown_function(function () use ($entry, $fixture, $shared) {
        unlink($entry);
        foreach ($shared as $file) {
            unlink("$fixture/src/$file");
        }
        rmdir($fixture . '/src');
        rmdir($fixture);
    });
    return $entry;
}
