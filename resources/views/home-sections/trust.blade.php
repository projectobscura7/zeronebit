<section class="hx-trust" id="trust-bar" aria-labelledby="hx-trust-title">
    <div class="hx-container">
        <h2 class="hx-visually-hidden" id="hx-trust-title">ZeroOneBit by the numbers</h2>

        <div class="hx-trust__grid">
            <div class="hx-trust__card hx-trust__card--green">
                <span class="hx-trust__dot" aria-hidden="true"></span>
                <strong data-count="{{ $totalProducts }}">{{ number_format($totalProducts) }}</strong>
                <span class="hx-trust__label">Reviews Published</span>
            </div>

            <div class="hx-trust__card hx-trust__card--blue">
                <span class="hx-trust__dot" aria-hidden="true"></span>
                <strong data-count="{{ count($gearGroups) }}">{{ count($gearGroups) }}</strong>
                <span class="hx-trust__label">Gear Categories</span>
            </div>

            <div class="hx-trust__card hx-trust__card--violet">
                <span class="hx-trust__dot" aria-hidden="true"></span>
                <strong data-count="{{ $totalTypes }}">{{ number_format($totalTypes) }}</strong>
                <span class="hx-trust__label">Types Covered</span>
            </div>

            <div class="hx-trust__card hx-trust__card--gold">
                <span class="hx-trust__dot" aria-hidden="true"></span>
                <strong data-count-skip>{{ date('Y') }}</strong>
                <span class="hx-trust__label">Always Updated</span>
            </div>
        </div>
    </div>
</section>
