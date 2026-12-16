<?php

namespace App\Fields;

use Log1x\AcfComposer\Field;
use StoutLogic\AcfBuilder\FieldsBuilder;

/**
 * Pola ACF dla produktów konfigurowalnych (konfigurator).
 *
 * Aktywuje się dla każdego produktu WooCommerce.
 * Aby produkt stał się konfiguratorem – zaznacz pole "Produkt konfigurowalny".
 *
 * Struktura opcji:
 *  - type = "product_select"    →  użytkownik wybiera wariant → mapuje na produkt WC
 *  - type = "dimension"         →  użytkownik wpisuje liczbę (szerokość, wysokość itp.)
 *  - type = "constant_product"  →  stały produkt składowy dodawany automatycznie w tle
 *
 * Wzór na ilość (value_qty_formula):
 *  Może zawierać klucze wymiarów, np. "width*height/10000".
 *  Jeśli puste – używana jest wartość z pola "Ilość".
 */
class ConfiguratorFields extends Field
{
    public function fields(): array
    {
        $builder = new FieldsBuilder('product_configurator');

        $builder
            ->setLocation('post_type', '==', 'product')

            // ---- Flaga konfiguratora ----
            ->addTrueFalse('is_configurator', [
                'label'        => 'Produkt konfigurowalny (konfigurator)',
                'ui'           => 1,
                'ui_on_text'   => 'Tak',
                'ui_off_text'  => 'Nie',
                'instructions' => 'Włącz, aby zastąpić standardowe "Dodaj do koszyka" własnym konfiguratorem.',
                'wrapper'      => ['width' => '50'],
            ])

            // ---- Repeater opcji ----
            ->addRepeater('configurator_options', [
                'label'             => 'Opcje konfiguratora',
                'layout'            => 'block',
                'button_label'      => '+ Dodaj opcję',
                'conditional_logic' => [[
                    ['field' => 'is_configurator', 'operator' => '==', 'value' => '1'],
                ]],
            ])

                // -- Ogólne pola każdej opcji (wiersz 1: 40+35+25=100%) --
                ->addText('key', [
                    'label'       => 'Klucz (unikalny, bez spacji, np. ladder_color)',
                    'required'    => 0,
                    'placeholder' => 'ladder_color',
                    'wrapper'     => ['width' => '25', 'class' => 'cfg-hidden-field'],
                ])
                ->addText('label', [
                    'label'    => 'Etykieta dla klienta',
                    'required' => 1,
                    'wrapper'  => ['width' => '40'],
                ])
                ->addSelect('type', [
                    'label'    => 'Typ opcji',
                    'required' => 1,
                    'choices'  => [
                        'product_select'   => 'Wybór produktu (Select)',
                        'dimension'        => 'Wymiar (liczba)',
                        'constant_product' => 'Stały produkt (Element stały w tle)',
                    ],
                    'default_value' => 'product_select',
                    'wrapper'       => ['width' => '35'],
                ])
                ->addTrueFalse('required', [
                    'label'         => 'Wymagane',
                    'default_value' => 1,
                    'ui'            => 1,
                    'wrapper'       => ['width' => '25'],
                ])
                ->conditional('type', '!=', 'constant_product')

                // -- Pola wymiaru (wiersz 2, tylko gdy Typ = Wymiar) --
                ->addText('unit', [
                    'label'       => 'Jednostka (np. mm, cm)',
                    'placeholder' => 'mm',
                    'wrapper'     => ['width' => '25'],
                ])
                ->conditional('type', '==', 'dimension')
                ->addNumber('option_min', [
                    'label'   => 'Min',
                    'wrapper' => ['width' => '20'],
                ])
                ->conditional('type', '==', 'dimension')
                ->addNumber('option_max', [
                    'label'   => 'Max',
                    'wrapper' => ['width' => '20'],
                ])
                ->conditional('type', '==', 'dimension')
                ->addTrueFalse('is_primary_dimension', [
                    'label'         => 'Główny wymiar (np. szerokość) – używany we wzorach bez podanego klucza',
                    'ui'            => 1,
                    'ui_on_text'    => 'Tak',
                    'ui_off_text'   => 'Nie',
                    'default_value' => 0,
                    'instructions'  => 'Zaznacz to TYLKO przy jednym wymiarze (zwykle szerokości). Uproszczone wzory (np. `/50`, `width`) oraz wzory "Elementów stałych" bez podanego klucza wymiaru będą liczone na jego podstawie – nie na podstawie innych wymiarów (np. wysokości).',
                    'wrapper'       => ['width' => '100'],
                ])
                ->conditional('type', '==', 'dimension')
                ->addPostObject('dimension_product', [
                    'label'         => 'Powiązany produkt (opcjonalnie)',
                    'post_type'     => ['product'],
                    'return_format' => 'id',
                    'required'      => 0,
                    'instructions'  => 'Wybierz produkt WC, jeśli ten wymiar dodaje osobną pozycję składnika.',
                    'wrapper'       => ['width' => '35'],
                ])
                ->conditional('type', '==', 'dimension')
                ->addText('dimension_qty_formula', [
                    'label'        => 'Wzór na ilość',
                    'placeholder'  => 'width/100',
                    'instructions' => 'Wzór np. `width/100` lub `width`. Jeśli puste – ilość = wpisany wymiar.',
                    'wrapper'      => ['width' => '100'],
                ])
                ->conditional('type', '==', 'dimension')
                ->addNumber('dimension_price_step', [
                    'label'        => 'Co ile jednostek zmienia się cena',
                    'placeholder'  => '10',
                    'min'          => 0,
                    'step'         => 0.01,
                    'instructions' => 'Np. 10 = cena zmienia się co każde 10 (cm/mm zależnie od jednostki). Puste lub 0 = brak dopłaty za wymiar.',
                    'wrapper'      => ['width' => '50'],
                ])
                ->conditional('type', '==', 'dimension')
                ->addNumber('dimension_price_add', [
                    'label'        => 'O ile zł rośnie cena',
                    'placeholder'  => '20',
                    'min'          => 0,
                    'step'         => 0.01,
                    'instructions' => 'Kwota doliczana do ceny za każdy pełny krok zdefiniowany wyżej.',
                    'wrapper'      => ['width' => '50'],
                ])
                ->conditional('type', '==', 'dimension')
                ->addRepeater('price_ranges', [
                    'label'        => 'Cennik według przedziałów',
                    'instructions' => 'Cena bazowa = cena produktu z przedziału, w który wpada wpisany wymiar (np. produkt z WAPRO „… 101-110cm”). Dopłaty z opcji doliczają się do niej. Wymiar powyżej ostatniego przedziału = zwykła cena produktu.',
                    'layout'       => 'table',
                    'button_label' => '+ Przedział',
                    'conditional_logic' => [[
                        ['field' => 'type', 'operator' => '==', 'value' => 'dimension'],
                    ]],
                ])
                    ->addNumber('range_from', [
                        'label'       => 'Od',
                        'placeholder' => 'np. 101',
                        'min'         => 0,
                        'step'        => 0.01,
                        'wrapper'     => ['width' => '15'],
                    ])
                    ->addNumber('range_to', [
                        'label'       => 'Do',
                        'placeholder' => 'np. 110',
                        'required'    => 1,
                        'min'         => 0,
                        'step'        => 0.01,
                        'wrapper'     => ['width' => '15'],
                    ])
                    ->addPostObject('range_product', [
                        'label'         => 'Produkt (jego cena)',
                        'post_type'     => ['product'],
                        'return_format' => 'id',
                        'required'      => 1,
                        'wrapper'       => ['width' => '70'],
                    ])
                ->endRepeater()

                // -- Pola dla Stałego produktu (constant_product) --
                ->addPostObject('constant_product', [
                    'label'         => 'Produkt WooCommerce',
                    'post_type'     => ['product'],
                    'return_format' => 'id',
                    'required'      => 1,
                    'wrapper'       => ['width' => '35'],
                ])
                ->conditional('type', '==', 'constant_product')
                ->addNumber('constant_qty', [
                    'label'         => 'Ilość',
                    'default_value' => 1,
                    'min'           => 0,
                    'step'          => 0.01,
                    'wrapper'       => ['width' => '25'],
                ])
                ->conditional('type', '==', 'constant_product')
                ->addText('constant_qty_formula', [
                    'label'        => 'Wzór na ilość',
                    'placeholder'  => '/50',
                    'instructions' => 'Wpisz np. `/50`, żeby co 50 jednostek wymiaru doliczyć 1 szt. Jeśli puste – użyj "Ilość".',
                    'wrapper'      => ['width' => '40'],
                ])
                ->conditional('type', '==', 'constant_product')

                // -- Sub-repeater: wartości do wyboru (product_select) --
                ->addRepeater('values', [
                    'label'        => 'Wartości do wyboru',
                    'layout'       => 'block',
                    'button_label' => '+ Dodaj wartość',
                    // Jedna podpowiedź dla całej listy zamiast powtarzania jej w każdym wierszu
                    'instructions' => 'Wzór na ilość: np. /50 = 1 szt. na każde 50 jednostek głównego wymiaru, puste = pole „Ilość”. Dopłata: kwota doliczana do ceny po wybraniu wartości.',
                    'conditional_logic' => [[
                        ['field' => 'type', 'operator' => '==', 'value' => 'product_select'],
                    ]],
                ])
                    ->addText('value_key', [
                        'label'       => 'Klucz',
                        'required'    => 0,
                        'placeholder' => 'white',
                        'wrapper'     => ['width' => '15', 'class' => 'cfg-hidden-field'],
                    ])
                    ->addText('value_label', [
                        'label'       => 'Etykieta',
                        'required'    => 1,
                        'placeholder' => 'np. Biały',
                        'wrapper'     => ['width' => '25'],
                    ])
                    ->addPostObject('value_product', [
                        'label'         => 'Produkt WooCommerce',
                        'post_type'     => ['product'],
                        'return_format' => 'id',
                        'required'      => 0,
                        'wrapper'       => ['width' => '35'],
                    ])
                    ->addNumber('value_qty', [
                        'label'         => 'Ilość',
                        'default_value' => 1,
                        'min'           => 0,
                        'step'          => 0.01,
                        'wrapper'       => ['width' => '10'],
                    ])
                    ->addText('value_qty_formula', [
                        'label'        => 'Wzór na ilość',
                        'placeholder' => 'np. /50',
                        'wrapper'     => ['width' => '15'],
                    ])
                    ->addNumber('value_price_add', [
                        'label'         => 'Dopłata (zł)',
                        'default_value' => 0,
                        'min'           => 0,
                        'step'          => 0.01,
                        'wrapper'       => ['width' => '15'],
                    ])
                    // Składniki dokładane TYLKO gdy wybrano tę wartość (np. zaślepki tylko do profilu alu)
                    ->addRepeater('value_extras', [
                        'label'        => 'Dodatkowe składniki',
                        'layout'       => 'table',
                        'button_label' => '+ Dodatkowy składnik przy tej wartości',
                        'instructions' => 'Dokładane do składu tylko wtedy, gdy klient wybierze tę wartość (np. zaślepki do profilu alu).',
                    ])
                        ->addPostObject('extra_product', [
                            'label'         => 'Produkt WooCommerce',
                            'post_type'     => ['product'],
                            'return_format' => 'id',
                            'required'      => 1,
                            'wrapper'       => ['width' => '50'],
                        ])
                        ->addNumber('extra_qty', [
                            'label'         => 'Ilość',
                            'default_value' => 1,
                            'min'           => 0,
                            'step'          => 0.01,
                            'wrapper'       => ['width' => '20'],
                        ])
                        ->addText('extra_qty_formula', [
                            'label'       => 'Wzór na ilość',
                            'placeholder' => 'np. /50',
                            'wrapper'     => ['width' => '30'],
                        ])
                    ->endRepeater()
                ->endRepeater()

            ->endRepeater();

        return [$builder];
    }
}
