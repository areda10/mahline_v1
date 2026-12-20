<?php

declare(strict_types=1);

namespace App\Support\Concerns;

trait HasLocalizedContent
{
    public function getLocalizedNameAttribute(): string
    {
        return $this->localizedValue('name') ?? '';
    }

    public function getLocalizedDescriptionAttribute(): ?string
    {
        return $this->localizedValue('description');
    }

    protected function localizedValue(string $attribute): ?string
    {
        $translations = $this->getAttribute('translations');
        $userLocale = auth()->user()?->locale;
        $routeLocale = request()->route('locale');

        // A localized public URL is authoritative: its content must match
        // its canonical and hreflang language, even for authenticated users.
        // Outside localized routes, retain the user's saved language preference.
        $locale = is_string($routeLocale) && $routeLocale !== ''
            ? $routeLocale
            : (is_string($userLocale) && $userLocale !== '' ? $userLocale : app()->getLocale());

        $translated = data_get($translations, $locale.'.'.$attribute);

        if (is_string($translated) && trim($translated) !== '') {
            return $translated;
        }

        $source = $this->getAttribute($attribute);

        return is_string($source) ? $source : null;
    }
}
