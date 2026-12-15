{{--
  Sidebar "Kategorie" – wspólny dla archiwum sklepu i bloku Produkty.
  Opcjonalnie: $all_term (WP_Term kategorii "Wszystkie"), $all_url (adres linku "Wszystkie")
--}}
@php
  // hide_empty => false: pokazujemy całą listę, także kategorie bez produktów
  $product_categories = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
  $product_categories = is_wp_error($product_categories) ? [] : $product_categories;

  // Kategoria "Wszystkie" ma już swój link na górze listy – nie powtarzamy jej w drzewku
  $all_term = $all_term ?? get_term_by('slug', 'wszystkie', 'product_cat');
  $all_term_id = $all_term instanceof \WP_Term ? $all_term->term_id : 0;
  $all_url = $all_url ?? get_permalink(wc_get_page_id('shop'));

  $current_cat = is_product_category() ? get_queried_object() : null;
  $current_cat_id = $current_cat instanceof \WP_Term ? $current_cat->term_id : 0;

  // Gałąź z bieżącą kategorią jest rozwinięta od razu po wczytaniu strony
  $open_cat_ids = $current_cat_id
    ? array_merge([$current_cat_id], get_ancestors($current_cat_id, 'product_cat', 'taxonomy'))
    : [];

  // Grupujemy kategorie po rodzicu; podkategorie "Wszystkie" trafiają na najwyższy poziom
  $children_by_parent = [];
  foreach ($product_categories as $category) {
    if ($category->term_id === $all_term_id) {
      continue;
    }
    $parent_id = $category->parent === $all_term_id ? 0 : $category->parent;
    $children_by_parent[$parent_id][] = $category;
  }
@endphp

<aside class="bg-white border border-dashed border-primary rounded-3xl lg:col-span-1 h-max p-6">
  <h5 class="text-lg text-primary font-semibold mb-4">Kategorie</h5>
  <ul id="product-cat-filters" class="space-y-2">
    <li>
      <a href="{{ $all_url }}" data-category="all" class="filter-link {{ !$current_cat_id || $current_cat_id === $all_term_id ? 'active font-bold' : '' }}">Wszystkie</a>
    </li>
    @foreach ($children_by_parent[0] ?? [] as $category)
      @include('partials.category-filter-item', ['category' => $category, 'is_top' => true])
    @endforeach
  </ul>
</aside>
