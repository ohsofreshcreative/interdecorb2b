<?php
/**
 * Szablon dla głównej strony sklepu (np. /produkty/).
 * Wczytuje dedykowany plik Blade bez sidebara.
 * Wyniki wyszukiwania produktów używają standardowego archiwum z listą i sidebarem.
 */
if (is_search()) {
    echo \Roots\view('woocommerce.archive-product')->render();
    return;
}

echo \Roots\view('woocommerce.archive-shop-full-width')->render();
