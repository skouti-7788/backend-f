<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductService
{
    public function all(): Collection
    {
        return $this->authenticatedUser()->products()->orderBy('id')->get();
    }

    public function find(int $productId): Product
    {
        return $this->authenticatedUser()->products()->findOrFail($productId);
    }

    public function create(array $attributes): Product
    {
        $owner = $this->authenticatedUser();
        $attributes = $this->normalize($attributes);

        return $owner->products()->create($this->validate($owner, $attributes));
    }

    public function update(int $productId, array $attributes): Product
    {
        $owner = $this->authenticatedUser();
        $product = $owner->products()->findOrFail($productId);
        $attributes = $this->normalize(array_merge(
            $product->only(['reference', 'name', 'wholesale_price', 'brand', 'category', 'barcode']),
            $attributes,
        ));

        $product->fill($this->validate($owner, $attributes, $product));
        $product->save();

        return $product;
    }

    public function delete(int $productId): void
    {
        $this->authenticatedUser()->products()->findOrFail($productId)->delete();
    }

    public function findByReference(string $reference): ?Product
    {
        return $this->authenticatedUser()->products()
            ->where('reference', $this->normalizeReference($reference))
            ->first();
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        return $user;
    }

    private function validate(User $owner, array $attributes, ?Product $product = null): array
    {
        $uniqueReference = Rule::unique('products', 'reference')
            ->where('user_id', $owner->getKey());

        if ($product !== null) {
            $uniqueReference->ignore($product->getKey());
        }

        return Validator::make($attributes, [
            'reference' => ['required', 'string', 'max:64', $uniqueReference],
            'name' => ['required', 'string', 'max:255'],
            'wholesale_price' => ['required', 'string'],
            'brand' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:128'],
        ])->validate();
    }

    private function normalize(array $attributes): array
    {
        if (array_key_exists('reference', $attributes) && is_string($attributes['reference'])) {
            $attributes['reference'] = $this->normalizeReference($attributes['reference']);
        }

        if (array_key_exists('wholesale_price', $attributes)) {
            $attributes['wholesale_price'] = Money::fromCents(
                Money::toUnitCents($attributes['wholesale_price'], 'wholesale_price'),
            );
        }

        return $attributes;
    }

    private function normalizeReference(string $reference): string
    {
        return Str::upper(trim($reference));
    }
}
