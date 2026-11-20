<?php

namespace App\Blocks;

use Log1x\AcfComposer\Block;
use StoutLogic\AcfBuilder\FieldsBuilder;

class Products extends Block
{
	public $name = 'Produkty';
	public $description = 'products';
	public $slug = 'products';
	public $category = 'formatting';
	public $icon = 'products';
	public $keywords = ['products', 'produkty'];
	public $mode = 'edit';
	public $supports = [
		'align' => false,
		'mode' => true,
		'jsx' => true,
		'anchor' => true,
		'customClassName' => true,
	];

	public function fields()
	{
		$products = new FieldsBuilder('products');

		$products
			->setLocation('block', '==', 'acf/products') // ważne!
			->addText('block-title', [
				'label' => 'Tytuł',
				'required' => 0,
			])
			->addAccordion('accordion1', [
				'label' => 'Produkty',
				'open' => false,
				'multi_expand' => true,
			])
			/*--- GROUP ---*/
			->addTab('Elementy', ['placement' => 'top'])
			->addGroup('g_products', ['label' => ''])
			->addText('shortcode', ['label' => 'Produkty'])
			->endGroup()
			->addTaxonomy('featured_cat', [
				'label' => 'Kategoria wyróżnionych',
				'instructions' => 'Jeśli ustawiona, blok pokazuje tylko produkty z tej kategorii (bez paginacji). Puste = globalna lista sklepu.',
				'taxonomy' => 'product_cat',
				'field_type' => 'select',
				'allow_null' => 1,
				'return_format' => 'id',
				'add_term' => 0,
				'save_terms' => 0,
				'load_terms' => 0,
			])
			->addNumber('featured_count', [
				'label' => 'Liczba wyróżnionych produktów',
				'default_value' => 12,
				'min' => 1,
			])
			->addTaxonomy('all_cat', [
				'label' => 'Kategoria "Wszystkie"',
				'instructions' => 'Kategoria, do której prowadzi link "Wszystkie" oraz paginacja. Puste = strona sklepu.',
				'taxonomy' => 'product_cat',
				'field_type' => 'select',
				'allow_null' => 1,
				'return_format' => 'id',
				'add_term' => 0,
				'save_terms' => 0,
				'load_terms' => 0,
			])

			/*--- USTAWIENIA BLOKU ---*/

			->addTab('Ustawienia bloku', ['placement' => 'top'])
			->addText('section_id', [
				'label' => 'ID',
			])
			->addText('section_class', [
				'label' => 'Dodatkowe klasy CSS',
			])
			->addTrueFalse('nolist', [
				'label' => 'Brak punktatorów',
				'ui' => 1,
				'ui_on_text' => 'Tak',
				'ui_off_text' => 'Nie',
			])
			->addTrueFalse('flip', [
				'label' => 'Odwrotna kolejność',
				'ui' => 1,
				'ui_on_text' => 'Tak',
				'ui_off_text' => 'Nie',
			])
			->addTrueFalse('wide', [
				'label' => 'Szeroka kolumna',
				'ui' => 1,
				'ui_on_text' => 'Tak',
				'ui_off_text' => 'Nie',
			])
			->addTrueFalse('nomt', [
				'label' => 'Usunięcie marginesu górnego',
				'ui' => 1,
				'ui_on_text' => 'Tak',
				'ui_off_text' => 'Nie',
			])
			->addTrueFalse('gap', [
				'label' => 'Większy odstęp',
				'ui' => 1,
				'ui_on_text' => 'Tak',
				'ui_off_text' => 'Nie',
			])
			->addSelect('background', [
				'label' => 'Kolor tła',
				'choices' => [
					'none' => 'Brak (domyślne)',
					'section-white' => 'Białe',
					'section-light' => 'Jasne',
					'section-gray' => 'Szare',
					'section-brand' => 'Marki',
					'section-gradient' => 'Gradient',
					'section-dark' => 'Ciemne',
				],
				'default_value' => 'none',
				'ui' => 0, // Ulepszony interfejs
				'allow_null' => 0,
			]);

		return $products;
	}

	public function with()
	{
		return [
			'g_products' => get_field('g_products'),
			'featured_cat' => get_field('featured_cat'),
			'featured_count' => get_field('featured_count') ?: 12,
			'all_cat' => get_field('all_cat'),
			'section_id' => get_field('section_id'),
			'section_class' => get_field('section_class'),
			'nolist' => get_field('nolist'),
			'flip' => get_field('flip'),
			'wide' => get_field('wide'),
			'nomt' => get_field('nomt'),
			'gap' => get_field('gap'),
			'background' => get_field('background'),
		];
	}
}
