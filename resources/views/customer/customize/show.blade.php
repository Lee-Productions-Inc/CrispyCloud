@extends('layouts.customer')

@section('title', (($editingLine ?? null) ? 'Edit ' : 'Customize ') . $product->name . ' | Chick\'s Pops')
@section('body_class', 'cc-product-page')

@section('page_assets')
    @vite('resources/js/app.js')
@endsection

@php
    // Product images are local assets. The Product model does not have an image column.
    $imagePath = 'images/products/' . \Illuminate\Support\Str::slug($product->name) . '.png';
    $imageAvailable = is_file(public_path($imagePath));
    $saucePolicy = \App\Support\ChicksPopsSauces::policy($product->name);
    $hasSauceSelection = $saucePolicy['kind'] !== 'none';
    $editingLine = $editingLine ?? null;
    $entry = $entry ?? [];
    $editingDrink = $editingDrink ?? null;
    $hasOldInput = session()->hasOldInput();
    $storedSauces = $saucePolicy['kind'] === 'choose' && !empty($entry['sauce_choice']) ? explode(', ', $entry['sauce_choice']) : [];
    $selectedSauces = (array) old('sauce_choices', $hasOldInput ? [] : $storedSauces);
    // Extra quantities are per individual meal. 0 means not selected.
    $selectedAddons = (array) old('add_ons', $hasOldInput ? [] : collect($entry['add_ons'] ?? [])->mapWithKeys(fn ($addon) => [$addon['addon_id'] => $addon['quantity'] ?? 1])->all());
    $selectedRemovals = array_map('intval', (array) old('remove_components', $hasOldInput ? [] : array_column($entry['removals'] ?? [], 'component_id')));
    $initialQty = max(1, min(20, (int) old('quantity', $entry['quantity'] ?? 1)));
    $initialExtras = $product->addOns->sum(fn ($addon) =>
        (float) $addon->price * max(0, min(10, (int) ($selectedAddons[$addon->addon_id] ?? 0)))
    );
    $initialUnit = (float) $product->base_price + $initialExtras;
$drinkId = (int) old('beverage_id', $hasOldInput ? 0 : ($editingDrink['product_id'] ?? 0));
$selectedDrink = $isBeverage ? null : $beverages->firstWhere('product_id', $drinkId);
$drinkPrice = $selectedDrink ? (float) $selectedDrink->base_price : 0;
$initialTotal = ($initialUnit + $drinkPrice) * $initialQty;
@endphp

@section('content')
<main id="main-content" class="ccx-main" data-customizer data-base-price="{{ $product->base_price }}">
    <div class="ccx-container"> 
        <nav class="ccx-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ $editingLine ? route('customer.cart.index') : route('customer.menu') }}">{{ $editingLine ? 'Cart' : 'Menu' }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $editingLine ? 'Edit item' : 'Customize your order' }}</span>
        </nav>

        @if($errors->any())
            <div class="ccx-form-errors" role="alert" tabindex="-1">
                <strong>Please check your selections.</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="ccx-form" method="POST" action="{{ $editingLine ? route('customer.cart.replace', $editingLine) : route('customer.cart.store', $product->product_id) }}">
            @csrf
            @if($editingLine) @method('PATCH') @endif
            @if($editingLine && (array_diff(array_column($entry['add_ons'] ?? [], 'addon_id'), $product->addOns->pluck('addon_id')->all()) || array_diff(array_column($entry['removals'] ?? [], 'component_id'), $product->components->pluck('component_id')->all())))
                <p class="ccx-form-errors" role="alert">Some previous options are no longer available. Review the available choices before saving.</p>
            @endif
            @if($editingLine && $editingDrink && !$beverages->contains('product_id', $editingDrink['product_id']))
                <p class="ccx-form-errors" role="alert">The previous drink is unavailable. Choose another drink or save without one.</p>
            @endif

            <section class="ccx-intro" aria-labelledby="ccx-product-name">
                <div class="ccx-photo-wrap">
                    @if($imageAvailable)
                        <button type="button" class="ccx-photo-preview" data-product-preview data-preview-src="{{ asset($imagePath) }}" data-preview-name="{{ $product->name }}" aria-label="View larger photo of {{ $product->name }}">
                            <img class="ccx-product-img" src="{{ asset($imagePath) }}" alt="{{ $product->name }}" fetchpriority="high">
                        </button>
                    @else
                        <div class="ccx-photo-fallback" role="img" aria-label="Product photo unavailable">
                            <span class="ccx-fallback-symbol" aria-hidden="true">{{ $isBeverage ? '🥤' : '🍗' }}</span>
                            <span>Product photo coming soon</span>
                        </div>
                    @endif
                </div>

                <div class="ccx-intro-copy">
                    <h1 id="ccx-product-name">{{ $product->name }}</h1>
                    @if(filled($product->description))<p class="ccx-intro-description">{{ $product->description }}</p>@endif
                    <div class="ccx-intro-price">
                        <span>Starting at</span>
                        <strong>₱{{ number_format((float) $product->base_price, 2) }}</strong>
                    </div>
                </div>
            </section>

            <div class="ccx-section-heading">
                <div>
                    <h2>{{ $isBeverage ? 'Drink options' : 'Customize meal' }}</h2>
                </div>
                <a href="{{ $editingLine ? route('customer.cart.index') : route('customer.menu') }}" class="ccx-continue-link">{{ $editingLine ? '← Back to cart' : '← Back to menu' }}</a>
            </div>

            <div class="ccx-content-grid">
                <div class="ccx-choice-column">
                    @unless($isBeverage)
                    @if($saucePolicy['kind'] === 'choose')
                        <fieldset class="ccx-choice-panel" data-sauce-limit="{{ $saucePolicy['limit'] }}">
                            <legend class="ccx-panel-legend"><span class="ccx-step">01</span> Choose your sauce <span class="ccx-optional">Up to {{ $saucePolicy['limit'] }} included</span></legend>
                            <p class="ccx-panel-help">Included in the meal price.</p>
                            <div class="ccx-choice-list" id="cc-sauce-options">
                                @foreach(\App\Support\ChicksPopsSauces::FLAVORS as $sauce)
                                    <label class="ccx-select-option">
                                        <input type="checkbox" name="sauce_choices[]" value="{{ $sauce }}" @checked(in_array($sauce, $selectedSauces, true))>
                                        <span class="ccx-choice-name">{{ $sauce }}</span>
                                        <span class="ccx-choice-extra">Included</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @elseif($saucePolicy['kind'] === 'fixed')
                        <section class="ccx-choice-panel" aria-label="Included meal flavor">
                            <h3 class="ccx-panel-heading"><span class="ccx-step">01</span> Included flavor</h3>
                            <p class="ccx-panel-help"><strong>{{ $saucePolicy['fixed'] }}</strong> is included.</p>
                        </section>
                    @endif

                    <fieldset class="ccx-choice-panel">
                        <legend class="ccx-panel-legend"><span class="ccx-step">{{ $hasSauceSelection ? '02' : '01' }}</span> Add extras <span class="ccx-optional">Optional</span></legend>
                        <p class="ccx-panel-help">Up to 10 of each extra per meal.</p>
                        <div class="ccx-choice-list">
                            @forelse($product->addOns as $addon)
                                <div class="ccx-select-option ccx-extra-row">
                                    <label class="ccx-choice-name" for="ccx-extra-{{ $addon->addon_id }}">{{ $addon->name }}</label>
                                    <span class="ccx-choice-price">+₱{{ number_format((float) $addon->price, 2) }} each</span>
                                    <div class="ccx-extra-count">
                                        <label class="ccx-visually-hidden" for="ccx-extra-{{ $addon->addon_id }}">{{ $addon->name }} quantity per meal</label>
                                        <div class="ccx-extra-stepper" role="group" aria-label="{{ $addon->name }} quantity">
                                            <button type="button" data-addon-step="-1" data-addon-target="ccx-extra-{{ $addon->addon_id }}" aria-label="Remove one {{ $addon->name }}" aria-controls="ccx-extra-{{ $addon->addon_id }}">−</button>
                                            <input type="number" id="ccx-extra-{{ $addon->addon_id }}" name="add_ons[{{ $addon->addon_id }}]"
                                                min="0" max="10" step="1" readonly inputmode="none" required
                                                data-addon-price="{{ $addon->price }}" data-addon-name="{{ $addon->name }}"
                                                value="{{ max(0, min(10, (int) ($selectedAddons[$addon->addon_id] ?? 0))) }}">
                                            <button type="button" data-addon-step="1" data-addon-target="ccx-extra-{{ $addon->addon_id }}" aria-label="Add one {{ $addon->name }}" aria-controls="ccx-extra-{{ $addon->addon_id }}">+</button>
                                        </div>
                                        <small>per meal</small>
                                    </div>
                                </div>
                            @empty
                                <p class="ccx-empty">No food extras available for this product.</p>
                            @endforelse
                        </div>
                    </fieldset>

                    <fieldset class="ccx-choice-panel">
                        <legend class="ccx-panel-legend"><span class="ccx-step">{{ $hasSauceSelection ? '03' : '02' }}</span> Remove ingredients <span class="ccx-optional">Optional</span></legend>
                        <p class="ccx-panel-help">Select ingredients to leave out.</p>
                        <div class="ccx-choice-list">
                            @forelse($product->components as $component)
                                @php $isSauce = str_contains(strtolower($component->component_name), 'sauce'); @endphp
                                <label class="ccx-select-option">
                                    <input type="checkbox" name="remove_components[]" value="{{ $component->component_id }}" @checked(in_array((int) $component->component_id, $selectedRemovals, true)) @if($isSauce) data-remove-sauce @endif>
                                    <span class="ccx-choice-name">No {{ $component->component_name }}</span>
                                    <span class="ccx-choice-extra">No price change</span>
                                </label>
                            @empty
                                <p class="ccx-empty">No removable ingredients for this product.</p>
                            @endforelse
                        </div>
                    </fieldset>

                    <fieldset class="ccx-choice-panel ccx-drink-panel" aria-describedby="ccx-drink-help">
                        <legend class="ccx-panel-legend"><span class="ccx-step">{{ $hasSauceSelection ? '04' : '03' }}</span> Add a drink <span class="ccx-optional">Optional</span></legend>
                        <p class="ccx-panel-help" id="ccx-drink-help">One drink per meal.</p>
                        <div class="ccx-choice-list ccx-drink-options">
                            <label class="ccx-select-option">
                                <input type="radio" name="beverage_id" value="" data-beverage-price="0" data-beverage-name="No drink" @checked(!$selectedDrink)>
                                <span class="ccx-choice-name">No drink</span>
                                <span class="ccx-choice-extra">Optional</span>
                            </label>
                            @foreach($beverages as $drink)
                                <label class="ccx-select-option">
                                    <input type="radio" name="beverage_id" value="{{ $drink->product_id }}"
                                        data-beverage-price="{{ $drink->base_price }}"
                                        data-beverage-name="{{ $drink->name }}"
                                        @checked($selectedDrink && (int) $selectedDrink->product_id === (int) $drink->product_id)>
                                    <span class="ccx-choice-name">{{ $drink->name }}</span>
                                    <strong class="ccx-choice-price">+₱{{ number_format((float) $drink->base_price, 2) }} / meal</strong>
                                </label>
                            @endforeach
                        </div>
                        @if($beverages->isEmpty())
                            <p class="ccx-context-hint">No drinks available.</p>
                        @endif
                        <a class="ccx-drink-browse" href="{{ route('customer.menu', ['section' => 'beverages']) }}#browse-menu">Browse the full beverages menu →</a>
                    </fieldset>
                    @endunless

                    <section class="ccx-choice-panel" aria-labelledby="ccx-notes-label">
                        <h3 class="ccx-panel-heading" id="ccx-notes-label"><span class="ccx-step">{{ $isBeverage ? '01' : ($hasSauceSelection ? '05' : '04') }}</span> Special instructions <span class="ccx-optional">Optional</span></h3>
                        <label for="ccx-notes" class="ccx-visually-hidden">Special instructions</label>
                        <textarea class="ccx-notes" id="ccx-notes" name="item_notes" maxlength="500" rows="3" placeholder="Example: Extra crispy, sauce on the side...">{{ old('item_notes', $entry['item_notes'] ?? '') }}</textarea>
                        <p class="ccx-context-hint">Maximum 500 characters.</p>
                    </section>
                </div>

                <aside class="ccx-summary-column" aria-label="Your order summary">
                    <div class="ccx-summary-card">
                        <div class="ccx-summary-heading">
                            <h2>Your order</h2>
                        </div>

                        <div class="ccx-order-name">{{ $product->name }}</div>
                        <dl class="ccx-price-rows">
                            <div><dt>Base price</dt><dd>₱{{ number_format((float) $product->base_price, 2) }}</dd></div>
                            @unless($isBeverage)
                                <div><dt>Food extras</dt><dd id="ccx-extras-price">₱{{ number_format($initialExtras, 2) }}</dd></div>
                            @endunless
                            @unless($isBeverage)
                                <div><dt>Drink per meal</dt><dd id="ccx-drink-price">₱{{ number_format($drinkPrice, 2) }}</dd></div>
                            @endunless
                            @if($hasSauceSelection)
                                <div><dt>Included flavor{{ $saucePolicy['kind'] === 'choose' ? 's' : '' }}</dt><dd id="ccx-sauce-selected" data-fixed-sauce="{{ $saucePolicy['fixed'] ?? '' }}">{{ $saucePolicy['fixed'] ?: ($selectedSauces ? implode(', ', $selectedSauces) : 'Choose your sauce') }}</dd></div>
                            @endif
                        </dl>
                        @unless($isBeverage)
                            <p id="ccx-extras-description" class="ccx-extra-description" aria-live="polite">
                                {{ $initialExtras > 0 ? 'Selected extras included in the total.' : 'No extras selected.' }}
                            </p>
                        @endunless
                        <div class="ccx-summary-divider"></div>
                        <div class="ccx-unit-total"><span>{{ $isBeverage ? 'Item price' : 'Meal price' }}</span><strong id="ccx-unit-price">₱{{ number_format($initialUnit, 2) }}</strong></div>
                        @unless($isBeverage)
                            <p class="ccx-drink-summary" id="ccx-drink-selected" aria-live="polite">{{ $selectedDrink ? 'With ' . $selectedDrink->name . ' (with meal)' : 'No drink selected' }}</p>
                        @endunless

                        <div class="ccx-quantity-block">
                            <label for="item-quantity">Quantity</label>
                            <div class="ccx-quantity-group">
                                <button type="button" data-quantity-step="-1" aria-label="Decrease quantity">−</button>
                                <input id="item-quantity" type="number" name="quantity" min="1" max="20" step="1" readonly value="{{ $initialQty }}" required inputmode="numeric" aria-describedby="ccx-qty-hint">
                                <button type="button" data-quantity-step="1" aria-label="Increase quantity">+</button>
                            </div>
                            <small id="ccx-qty-hint">1–20 items. Add different customizations separately.</small>
                        </div>

                        <div class="ccx-final-total" aria-live="polite"><span>Total</span><strong id="item-total">₱{{ number_format($initialTotal, 2) }}</strong></div>
                        <button type="submit" class="ccx-add-to-cart">{{ $editingLine ? 'Save changes' : 'Add to cart' }} <span aria-hidden="true">→</span><span class="ccx-visually-hidden">for <span id="cart-button-total">₱{{ number_format($initialTotal, 2) }}</span></span></button>
                        <p class="ccx-summary-notice">{{ $editingLine ? 'Updates this cart item.' : 'Review items before checkout.' }}</p>
                    </div>
                </aside>
            </div>
        </form>
    </div>
</main>
@endsection
