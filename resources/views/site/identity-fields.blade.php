@php($account = app(\App\Services\OrderAccess::class)->customer(request()))
<label>Nama atau organisasi<input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120"></label>
<label>Email<input name="email" type="email" value="{{ $account?->email ?? old('email') }}" autocomplete="email" @readonly($account) required maxlength="190"></label>
<label>WhatsApp<input name="whatsapp" type="tel" value="{{ old('whatsapp') }}" autocomplete="tel" placeholder="+62" required maxlength="35"></label>
