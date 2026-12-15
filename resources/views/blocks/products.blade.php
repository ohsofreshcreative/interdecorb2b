@if ($block->preview)
	@include('blocks.previews.preview-products')
@else
@php
  $sectionClass = '';
  $sectionClass .= !empty($flip) ? ' order-flip' : '';
  $sectionClass .= !empty($nolist) ? ' no-list' : '';
  $sectionClass .= !empty($wide) ? ' wide' : '';
  $sectionClass .= !empty($nomt) ? ' !mt-0' : '';
  $sectionClass .= !empty($gap) ? ' wider-gap' : '';

  if (!empty($background) && $background !== 'none') {
    $sectionClass .= ' ' . $background;
  }

  // Kategoria "Wszystkie": wskazana w bloku, w przeciwnym razie slug "wszystkie", a na końcu strona sklepu
  $all_term = !empty($all_cat) ? get_term((int) $all_cat, 'product_cat') : get_term_by('slug', 'wszystkie', 'product_cat');
  $all_url  = ($all_term instanceof \WP_Term) ? get_term_link($all_term) : get_permalink(wc_get_page_id('shop'));

  // Tryb wyróżnionych: własne zapytanie bez paginacji
  $featured_query = null;
  if (!empty($featured_cat)) {
    $featured_query = new \WP_Query([
      'post_type'      => 'product',
      'post_status'    => 'publish',
      'posts_per_page' => (int) $featured_count,
      'tax_query'      => [[
        'taxonomy' => 'product_cat',
        'field'    => 'term_id',
        'terms'    => (int) $featured_cat,
      ]],
    ]);
  }

  // Paginacja globalnej listy ma prowadzić na stronę kategorii "Wszystkie"
  $pagination_to_all = function ($args) use ($all_term) {
    if ($all_term instanceof \WP_Term) {
      $args['base']   = trailingslashit(get_term_link($all_term)) . 'page/%#%/';
      $args['format'] = '';
    }
    return $args;
  };
@endphp

<section data-gsap-anim="section" @if(!empty($section_id)) id="{{ $section_id }}" @endif class="b-products relative -smt {{ $sectionClass }} {{ $section_class }}">
  <div class="__wrapper c-main relative">
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8 lg:gap-12">

      {{-- Sidebar z filtrami --}}
      @include('partials.category-filter-sidebar', ['all_term' => $all_term, 'all_url' => $all_url])

      {{-- Kontener na produkty --}}
      <div class="lg:col-span-3">
        @if ($featured_query)
          @php
            if ($featured_query->have_posts()) {
              \App\render_product_list_headers();
              woocommerce_product_loop_start();

              while ($featured_query->have_posts()) {
                $featured_query->the_post();
                wc_get_template_part('content', 'product');
              }

              woocommerce_product_loop_end();
              wp_reset_postdata();
            } else {
              do_action('woocommerce_no_products_found');
            }
          @endphp

          <div class="mt-10 text-center">
            <a class="btn btn-primary" href="{{ $all_url }}">Zobacz wszystkie produkty</a>
          </div>
        @else
          @php
            // Używamy globalnej pętli WordPress, która jest świadoma kontekstu (np. wybranej kategorii)
            if (woocommerce_product_loop()) {
              do_action('woocommerce_before_shop_loop');
              woocommerce_product_loop_start();

              if (wc_get_loop_prop('total')) {
                while (have_posts()) {
                  the_post();
                  do_action('woocommerce_shop_loop');
                  wc_get_template_part('content', 'product');
                }
              }

              woocommerce_product_loop_end();

              add_filter('woocommerce_pagination_args', $pagination_to_all);
              do_action('woocommerce_after_shop_loop');
              remove_filter('woocommerce_pagination_args', $pagination_to_all);
            } else {
              do_action('woocommerce_no_products_found');
            }
          @endphp
        @endif
      </div>

    </div>
  </div>
</section>
@endif
