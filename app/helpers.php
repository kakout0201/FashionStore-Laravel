<?php

if (! function_exists('n0')) {
    function n0(int|float|string|null $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('vnd')) {
    function vnd(int|float|string|null $value): string
    {
        return n0($value) . 'đ';
    }
}
