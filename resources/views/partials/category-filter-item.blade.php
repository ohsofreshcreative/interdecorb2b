{{--
  Pojedyncza kategoria w drzewku filtrów (rekurencyjnie renderuje podkategorie).
  Wymaga: $category, $children_by_parent, $current_cat_id, $open_cat_ids, $is_top (kategoria nadrzędna – z linią oddzielającą)
--}}
@php
  $children = $children_by_parent[$category->term_id] ?? [];
  $is_current = $category->term_id === $current_cat_id;
  $is_open = in_array($category->term_id, $open_cat_ids, true);
@endphp

<li class="{{ $is_top ? 'border-t border-primary pt-2' : '' }}" @if (!empty($children)) x-data="{ open: {{ $is_open ? 'true' : 'false' }} }" @endif>
  <div class="flex items-center justify-between gap-2">
    <a
      href="{{ get_term_link($category) }}"
      data-category="{{ $category->slug }}"
      class="filter-link {{ $is_current ? 'active font-bold' : '' }}"
      @if (!empty($children)) x-on:click="open = true" @endif
    >{{ $category->name }}</a>

    @if (!empty($children))
      <button
        type="button"
        class="p-1 shrink-0 cursor-pointer text-primary"
        aria-label="Rozwiń lub zwiń podkategorie: {{ $category->name }}"
        aria-expanded="{{ $is_open ? 'true' : 'false' }}"
        x-bind:aria-expanded="open.toString()"
        x-on:click="open = !open"
      >
        <svg class="h-4 w-4 transition-transform duration-200 {{ $is_open ? 'rotate-180' : '' }}" x-bind:class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </button>
    @endif
  </div>

  @if (!empty($children))
    <ul class="pl-4 mt-2 space-y-2" x-show="open" @if (!$is_open) style="display: none;" @endif>
      @foreach ($children as $child_category)
        @include('partials.category-filter-item', ['category' => $child_category, 'is_top' => false])
      @endforeach
    </ul>
  @endif
</li>
