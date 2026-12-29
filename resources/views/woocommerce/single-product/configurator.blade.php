@php
/**
 * Konfigurator produktu – zastępuje standardowy formularz "Dodaj do koszyka".
 *
 * Zmienne:
 *  $product  – WC_Product
 *  $options  – tablica opcji z ACF (get_field('configurator_options', $product->get_id()))
 */

defined('ABSPATH') || exit;

$productId = $product->get_id();

// Przygotuj dane opcji dla Alpine (tylko to, co frontend powinien znać – bez product_id)
$alpineOptions = array_map(function ($opt) {
    $data = [
        'key'      => $opt['key'],
        'label'    => $opt['label'],
        'type'     => $opt['type'],
        'required' => $opt['type'] === 'constant_product' ? false : (bool) ($opt['required'] ?? true),
    ];

    if ($opt['type'] === 'dimension') {
        $data['unit']        = $opt['unit']       ?? '';
        $data['min']         = isset($opt['option_min'])  && $opt['option_min']  !== '' ? (float) $opt['option_min']  : null;
        $data['max']         = isset($opt['option_max'])  && $opt['option_max']  !== '' ? (float) $opt['option_max']  : null;
        // Przekazanie SKU lub nazwy powiązanego produktu do frontu w celu wyświetlenia w ramce informacyjnej
        $data['productName'] = !empty($opt['dimension_product']) ? get_the_title($opt['dimension_product']) : '';
        $data['formula']     = $opt['dimension_qty_formula'] ?? '';
        $data['priceStep']   = isset($opt['dimension_price_step']) && is_numeric($opt['dimension_price_step']) ? (float) $opt['dimension_price_step'] : 0;
        $data['priceAdd']    = isset($opt['dimension_price_add']) && is_numeric($opt['dimension_price_add']) ? (float) $opt['dimension_price_add'] : 0;
        // Cennik według przedziałów: [{to, price}] rosnąco po "Do" – ta sama reguła co Configurator::rangePrice()
        $ranges = array_values(array_filter(($opt['price_ranges'] ?? null) ?: [],fn($r) => is_numeric($r['range_to'] ?? null) && (int) ($r['range_product'] ?? 0) > 0));
        usort($ranges, fn($a, $b) => (float) $a['range_to'] <=> (float) $b['range_to']);
        $data['priceRanges'] = array_values(array_filter(array_map(function ($r) {
            $rangeProduct = wc_get_product((int) $r['range_product']);
            return $rangeProduct ? ['to' => (float) $r['range_to'], 'price' => (float) $rangeProduct->get_price()] : null;
        }, $ranges)));
    }

    if ($opt['type'] === 'product_select') {
        $data['values'] = array_values(array_map(fn($v) => [
            'key'      => $v['value_key'],
            'label'    => $v['value_label'],
            'priceAdd' => (float) ($v['value_price_add'] ?? 0),
        ], ($opt['values'] ?? null) ?: []));
    }

    return $data;
}, $options);

// Bezpieczny JSON do osadzenia w atrybucie HTML
$alpineJson = wp_json_encode($alpineOptions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

// Cena regularna jako baza – spójna z logiką setCartItemPrice w PHP
$basePrice  = (float) $product->get_regular_price() ?: (float) $product->get_price();

// Ceny w sklepie są brutto – klient widzi netto jako główną (patrz App\WooCommerce\PriceDisplay)
$vat  = \App\WooCommerce\PriceDisplay::VAT;
$net  = fn($gross) => number_format(\App\WooCommerce\PriceDisplay::net((float) $gross), 2, ',', ' ');
$unit = \App\WooCommerce\PriceDisplay::unit($product);

$formAction = esc_url(apply_filters('woocommerce_add_to_cart_form_action', $product->get_permalink()));

// Dane do live-podglądu składu (AJAX liczony realnie tym samym kodem, co koszyk – żadnych "na oko" wzorów w JS)
$previewAjaxUrl   = esc_url(admin_url('admin-ajax.php'));
$previewNonce     = wp_create_nonce('configurator_preview');
@endphp

<div
    class="configurator"
    x-data="productConfigurator({{ $alpineJson }}, {{ $basePrice }}, {{ $productId }}, '{{ $previewAjaxUrl }}', '{{ $previewNonce }}')"
    x-init="initOptions()"
>
    {{-- Komunikat błędu walidacji --}}
    <template x-if="hasErrors">
        <div class="configurator__errors woocommerce-error" role="alert">
            Uzupełnij wszystkie wymagane pola przed dodaniem do koszyka.
        </div>
    </template>

    <form
        class="cart"
        action="{{ $formAction }}"
        method="POST"
        enctype="multipart/form-data"
        autocomplete="off"
        @submit.prevent="handleSubmit($el)"
    >
        <input type="hidden" name="add-to-cart" value="{{ $productId }}">
        <input type="hidden" name="product_id"  value="{{ $productId }}">
        <input type="hidden" name="quantity"     value="1">
        {{-- Konfiguracja jako JSON – aktualizowana przez Alpine --}}
        <input type="hidden" name="configurator_config" :value="configJson">

        @if (!empty($options))
            <div class="configurator__fields border-t border-dashed border-primary flex flex-col gap-4 pt-8 mt-8">
                @foreach ($options as $opt)

                    {{-- ====== WYMIAR ====== --}}
                    @if ($opt['type'] === 'dimension')
                        @php $dimVar = "dimensions[{$loop->index}]"; @endphp
                        <div
                            class="configurator__field configurator__field--dimension"
                            :class="{ 'configurator__field--error': errors[{{ $loop->index }}] }"
                        >
                            <label class="configurator__label" for="cfg_dim_{{ $loop->index }}">
                                {{ $opt['label'] }}
                                @if (!empty($opt['unit']))
                                    <span class="configurator__unit">({{ $opt['unit'] }})</span>
                                @endif
                                @if (!empty($opt['required'])) <abbr title="Wymagane">*</abbr> @endif
                            </label>
                            @if (!empty($opt['dimension_price_step']) && !empty($opt['dimension_price_add']))
                                <span class="configurator__price-hint text-xs text-gray-500">
                                    Cena rośnie o {{ $net($opt['dimension_price_add']) }} zł netto co {{ rtrim(rtrim(number_format($opt['dimension_price_step'], 2, ',', ' '), '0'), ',') }}{{ !empty($opt['unit']) ? ' ' . $opt['unit'] : '' }}
                                </span>
                            @endif
                            <input
                                id="cfg_dim_{{ $loop->index }}"
                                name="cfg_dim_{{ $loop->index }}"
                                type="number"
                                class="configurator__input input-text w-full"
                                style="background:#fff;border:1px solid var(--color-primary);padding:10px 14px;"
                                x-model.number="{{ $dimVar }}"
                                @if (!empty($opt['option_min'])) min="{{ $opt['option_min'] }}" @endif
                                @if (!empty($opt['option_max'])) max="{{ $opt['option_max'] }}" @endif
                                placeholder="{{ $opt['label'] }}{{ !empty($opt['unit']) ? ' (' . $opt['unit'] . ')' : '' }}"
                                step="1"
                                autocomplete="new-password"
                            >
                            <span
                                class="configurator__error-msg"
                                x-show="errors[{{ $loop->index }}]"
                                x-text="errors[{{ $loop->index }}]"
                            ></span>
                        </div>

                    {{-- ====== WYBÓR PRODUKTU ====== --}}
                    @elseif ($opt['type'] === 'product_select')
                        <div
                            class="configurator__field configurator__field--select"
                            :class="{ 'configurator__field--error': errors[{{ $loop->index }}] }"
                        >
                            <label class="configurator__label" for="cfg_option_{{ $loop->index }}">
                                {{ $opt['label'] }}
                                @if (!empty($opt['required'])) <abbr title="Wymagane">*</abbr> @endif
                            </label>
                            <select
                                id="cfg_option_{{ $loop->index }}"
                                name="cfg_option_{{ $loop->index }}"
                                class="configurator__select input-text w-full"
                                style="background:#fff;border:1px solid var(--color-primary);padding:10px 14px;"
                                x-model="selected[{{ $loop->index }}]"
                                autocomplete="new-password"
                            >
                                <option value="">— wybierz —</option>
                                @foreach (($opt['values'] ?? null) ?: [] as $v)
                                    <option value="{{ $opt['key'] }}::{{ $v['value_key'] }}">
                                        {{ $v['value_label'] }}@if (!empty($v['value_price_add'])) (+{{ $net($v['value_price_add']) }} zł netto)@endif
                                    </option>
                                @endforeach
                            </select>
                            <span
                                class="configurator__error-msg"
                                x-show="errors[{{ $loop->index }}]"
                                x-text="errors[{{ $loop->index }}]"
                            ></span>
                        </div>
                    @endif

                @endforeach
            </div>

            {{-- Realny podgląd składu – liczony przez tę samą metodę PHP, co dodanie do koszyka (AJAX) --}}
            <template x-if="previewComponents.length > 0">
                <div class="mt-3 p-4 bg-gray-50 border border-dotted border-primary rounded-xl text-xs flex flex-col gap-2 transition-all">
                    <span class="font-bold text-primary">Skład wyliczony automatycznie dla podanych wymiarów:</span>
                    <ul class="list-disc pl-4 space-y-1 text-gray-700">
                        <template x-for="(component, idx) in previewComponents" :key="idx">
                            <li>
                                <span x-text="component.name"></span>
                                <code class="text-[11px] bg-gray-200 px-1 rounded" x-text="component.sku"></code>
                                &times; <span class="font-semibold text-black" x-text="component.qty"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </template>
        @else
            <p class="woocommerce-info">Brak zdefiniowanych opcji konfiguratora.</p>
        @endif

        {{-- Live cena --}}
        <div class="border-t border-dashed border-primary pt-8 mt-8 mb-6">
            <p>Cena:</p>
            <p class="price text-h4 !text-primary">
                <span x-text="formatPrice(totalPrice / {{ $vat }})"></span> <small>netto{{ $unit !== '' ? ' / ' . $unit : '' }}</small>
                <small class="block text-sm font-normal text-gray-500"><span x-text="formatPrice(totalPrice)"></span> brutto</small>
            </p>
            <template x-if="totalPriceModifier > 0">
                <small class="text-sm text-gray-500">
                    (cena bazowa <span x-text="formatPrice(currentBasePrice / {{ $vat }})"></span> + dopłaty: <span x-text="formatPrice(totalPriceModifier / {{ $vat }})"></span> netto)
                </small>
            </template>
        </div>

        <div class="configurator__submit">

            <button
                type="submit"
                class="single_add_to_cart_button button alt wp-element-button !float-none"
                :disabled="isSubmitting"
                :aria-busy="isSubmitting"
            >
                <span x-show="!isSubmitting">
                    {{ $product->single_add_to_cart_text() }}
                </span>
                <span x-show="isSubmitting" x-cloak>Dodawanie...</span>
            </button>

        </div>
    </form>
</div>

{{-- Info: stan magazynowy, wysyłka, płatności --}}
@php
$stockStatus = $product->get_stock_status();
@endphp
<div class="__info flex flex-col border-t border-primary border-dashed pt-8 mt-4">
    <div class="__stock flex items-center">
        @if ($stockStatus === 'instock')
            <p class="stock in-stock">W magazynie</p>
        @elseif ($stockStatus === 'outofstock')
            <p class="stock out-of-stock">Brak w magazynie</p>
        @else
            <p class="stock available-on-backorder">Na zamówienie</p>
        @endif
    </div>
    <div class="__shipping flex items-center">Wysyłka w 24–48 h</div>
    <div class="__payment flex items-center">Dostępne płatności na podstawie faktury</div>
</div>
