<?php

namespace App\Http\Requests\Pokedex;

use App\Services\PokeApi\PokeApiService;
use App\Support\PagedCards;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:50'],
            // Validated against the cached /type list, so a bad value never costs an API call.
            'type' => $this->filled('type')
                ? ['string', Rule::in(app(PokeApiService::class)->types())]
                : ['nullable'],
        ];
    }

    public function search(): string
    {
        return trim((string) $this->input('q', ''));
    }

    public function typeFilter(): ?string
    {
        $type = $this->input('type');

        return is_string($type) && $type !== '' ? $type : null;
    }

    /**
     * Junk page numbers (letters, zero, negatives) fall back to page 1.
     */
    public function pageNumber(): int
    {
        return PagedCards::requestedPage($this);
    }
}
