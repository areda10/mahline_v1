@extends('layouts.storefront')

@section('title', __('storefront.contact_title'))
@section('meta_description', __('storefront.contact_meta_description'))

@section('content')
<section style="max-width:820px;margin:20px auto 45px">
    <span class="shop-eyebrow">MAHLINE</span>
    <h1 class="shop-title">{{ __('storefront.contact_title') }}</h1>
    <p class="shop-muted" style="max-width:680px">{{ __('storefront.contact_intro') }}</p>

    <form method="POST" action="{{ route('storefront.contact.store') }}" class="shop-card" style="padding:clamp(18px,4vw,30px);margin-top:24px">
        @csrf
        <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
            <label for="website">Website</label>
            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>
        <input type="hidden" name="form_started_at" value="{{ now()->timestamp }}">

        <div class="form-grid">
            <div>
                <label class="shop-label" for="contact-name">{{ __('storefront.contact_name') }} *</label>
                <input class="shop-input" id="contact-name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
                @error('name')<p class="shop-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="shop-label" for="contact-phone">{{ __('storefront.contact_phone') }} *</label>
                <input class="shop-input" id="contact-phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="30" required>
                @error('phone')<p class="shop-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="shop-label" for="contact-email">{{ __('storefront.contact_email') }} *</label>
                <input class="shop-input" id="contact-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="254" required>
                @error('email')<p class="shop-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="shop-label" for="contact-subject">{{ __('storefront.contact_subject') }} *</label>
                <input class="shop-input" id="contact-subject" name="subject" value="{{ old('subject') }}" maxlength="150" required>
                @error('subject')<p class="shop-error" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>
        <div style="margin-top:16px">
            <label class="shop-label" for="contact-message">{{ __('storefront.contact_message') }} *</label>
            <textarea class="shop-input" id="contact-message" name="message" rows="7" maxlength="5000" required>{{ old('message') }}</textarea>
            @error('message')<p class="shop-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <p class="shop-muted" style="font-size:12px">{{ __('storefront.contact_note') }}</p>
        <button class="shop-button" type="submit">{{ __('storefront.contact_submit') }}</button>
    </form>
</section>
@endsection
