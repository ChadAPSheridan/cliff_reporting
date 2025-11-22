<?php
namespace CliffReporting;
/**
 * General Functions
 *
 * This file contains general utility functions that are used throughout the application.
 * These functions do not have any dependencies and can be used in any part of the application.
 *
 * @package App
 */
use Exception;
// General utility functions

/** 
 * Generate a simple GUID-like string 
 */
function guid()
{
    $digits = 4;
    $mtgID = str_pad(rand(0, pow(10, $digits)-1), $digits, '0', STR_PAD_LEFT);
    $mtgID .= "-". str_pad(rand(0, pow(10, $digits)-1), $digits, '0', STR_PAD_LEFT);
    $mtgID .= "-". str_pad(rand(0, pow(10, $digits)-1), $digits, '0', STR_PAD_LEFT);
    return $mtgID;
}

/** 
 * Generate a unique UUID-like string
 */
function unique_uuid($length = 15) {
    // uniqid gives 15 chars, but you could adjust it to your needs.
    if (function_exists("random_bytes")) {
        $bytes = random_bytes(ceil($length / 2));
    } elseif (function_exists("openssl_random_pseudo_bytes")) {
        $bytes = openssl_random_pseudo_bytes(ceil($length / 2));
    } else {
        throw new Exception("no cryptographically secure random function available");
    }
    return substr(bin2hex($bytes), 0, $length);
}

/** 
 * Generate a UUID (version 4) 
 */
function generate_uuid(): string
{
    $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000, // version 4 UUID
        mt_rand(0, 0x3fff) | 0x8000, // variant 1 UUID
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
    return $uuid;
}
