<?php

if (!function_exists('formatCurrency')) {
    function formatCurrency($amount, $currency = 'FCFA')
    {
        return number_format($amount ?: 0, 0, ',', ' ') . ' ' . $currency;
    }
}