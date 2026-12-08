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
        $routeLocale = request()->route('locale');
        $userLocale = auth()->user()?->locale;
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
