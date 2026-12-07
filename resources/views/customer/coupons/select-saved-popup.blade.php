@if (($couponPopup ?? null) && ! session()->has('saved_coupon_popup'))
    <div class="ck-popup" data-saved-coupon-select role="dialog" aria-modal="true" aria-labelledby="saved-coupon-select-title">
        <div class="ck-popup-card">
            <h2 id="saved-coupon-select-title">{{ $couponPopupTitle ?? 'Your new coupon' }}</h2>
            <p>{{ $couponPopup->discountSummary() }} on a package or an individual backlink. Apply this coupon before you place the order.</p>
            <p class="ck-popup-code">{{ $couponPopup->code }}</p>
            <div class="ck-popup-actions">
                <form method="POST" action="{{ $applyUrl }}">
                    @csrf
                    <input type="hidden" name="coupon_code" value="{{ $couponPopup->code }}">
                    <button class="ck-apply" type="submit">Apply</button>
                </form>
            </div>
        </div>
    </div>
@endif
