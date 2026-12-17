<?php

/**
 * get user's time zone offset 
 * 
 * @return active users timezone
 */
if (!function_exists('get_timezone_offset')) {

    function get_timezone_offset($date = "now")
    {

        $timeZone = new DateTimeZone(get_setting("timezone"));

        $dateTime = new DateTime($date, $timeZone);

        return $timeZone->getOffset($dateTime);
    }
}

/**
 * convert a local time 
 * 
 * @param string $date
 * @param string $format
 * @return  date
 */
if (!function_exists('custom_date')) {

    function custom_date($date = "", $format = "")
    {

        if (!$date) {
            return false;
        }
        //local timezone
        $time_offset = get_timezone_offset($date) * -1;

        if (!$format) {
            $format = get_setting("date_format_ro");
        }

        //add time offset
        return date($format, strtotime($date ? $date : ""));
    }
}


if (!function_exists('custom_date_format')) {

    function custom_date_format($date = "", $format = "")
    {

        if (!$date) {
            return false;
        }
        //local timezone
        $time_offset = get_timezone_offset($date) * 2;

        if (!$format) {
            $format = get_setting("date_format");
        }

        //add time offset
        return date($format, strtotime($date ? $date : ""));
    }
}


if (!function_exists('custom_datetime')) {

    function custom_datetime($date = "", $format = "")
    {

        if (!$date) {
            return false;
        }
        //local timezone
        $time_offset = get_timezone_offset($date) * -1;

        if (!$format) {
            $format = get_setting("date_time_format");
        }

        //add time offset
        return date($format, strtotime($date ? $date : ""));
    }
}


if (!function_exists('custom_datetime_format')) {

    function custom_datetime_format($date = "", $format = "")
    {

        if (!$date) {
            return false;
        }

        if (!$format) {
            $format = get_setting("date_time_format");
        }

        //add time offset
        return date($format, strtotime($date ? $date : ""));
    }
}

if (!function_exists('mysql_datetime')) {

    function mysql_datetime($date = "")
    {

        if (!$date) {
            return false;
        }
        //local timezone
        $time_offset = get_timezone_offset($date) * 1;

        $format = get_setting("mysql_date");

        //add time offset
        return date($format, strtotime($date ? $date : ""));
    }
}

if (!function_exists('ConvertToMMYYYY')) {
    function ConvertToMMYYYY($str)
    {
        if ($str) {
            return substr($str, -2) . '.' . substr($str, 0, 4);
        }
    }
}

if (!function_exists('ConvertToYYYY')) {
    function ConvertToYYYY($str)
    {
        if ($str) {
            return substr($str, 0, 4);
        }
    }
}
