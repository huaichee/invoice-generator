<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property int $user_id
 * @property string $number
 * @property CarbonImmutable $issue_date
 * @property CarbonImmutable|null $due_date
 * @property string $currency
 * @property string $from_name
 * @property string|null $from_details
 * @property string $bill_to_name
 * @property string|null $bill_to_details
 * @property string $tax_rate
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'number',
    'issue_date',
    'due_date',
    'currency',
    'from_name',
    'from_details',
    'bill_to_name',
    'bill_to_details',
    'tax_rate',
    'notes',
])]
class Invoice extends Model implements HasMedia
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory, InteractsWithMedia;

    public const string APPENDIX_COLLECTION = 'appendices';

    /**
     * The file types that may be attached as an appendix.
     *
     * @var list<string>
     */
    public const array APPENDIX_MIME_TYPES = ['application/pdf', 'image/png', 'image/jpeg'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'tax_rate' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    /**
     * The files attached to the invoice, in print order.
     *
     * @return MorphMany<Media, $this>
     */
    public function appendices(): MorphMany
    {
        return $this->media()
            ->where('collection_name', self::APPENDIX_COLLECTION)
            ->orderBy('order_column');
    }

    /**
     * Resolve the {appendix} route parameter through appendices() rather than the guessed "appendixes".
     *
     * @param  string  $childType
     */
    protected function childRouteBindingRelationshipName($childType): string
    {
        return $childType === 'appendix' ? 'appendices' : parent::childRouteBindingRelationshipName($childType);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::APPENDIX_COLLECTION)
            ->useDisk(config()->string('invoices.appendix_disk'))
            ->acceptsMimeTypes(self::APPENDIX_MIME_TYPES);
    }

    /**
     * Replace the invoice's line items, keeping the given order.
     *
     * @param  array<int, array{description: string, quantity: numeric-string|int|float, unit_price: numeric-string|int|float}>  $items
     */
    public function replaceItems(array $items): void
    {
        $this->items()->delete();

        $this->items()->createMany(array_map(
            fn (array $item, int $position): array => [
                ...Arr::only($item, ['description', 'quantity', 'unit_price']),
                'position' => $position,
            ],
            array_values($items),
            array_keys(array_values($items)),
        ));

        $this->unsetRelation('items');
    }

    public function subtotalInCents(): int
    {
        return $this->items->sum(fn (InvoiceItem $item): int => $item->lineTotalInCents());
    }

    public function taxInCents(): int
    {
        $subtotal = $this->subtotalInCents();
        $product = $subtotal * (int) round((float) $this->tax_rate * 100);

        return intdiv($product + ($product >= 0 ? 5000 : -5000), 10000);
    }

    public function totalInCents(): int
    {
        return $this->subtotalInCents() + $this->taxInCents();
    }
}
