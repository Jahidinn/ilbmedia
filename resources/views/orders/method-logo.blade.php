@if(isset(\App\Services\MidtransMethod::LOGOS[$code]))
    <span class="method-icon" aria-hidden="true">
        <img src="{{ asset('images/payments/'.\App\Services\MidtransMethod::LOGOS[$code].'.png') }}" alt="" width="48" height="20">
    </span>
@endif
