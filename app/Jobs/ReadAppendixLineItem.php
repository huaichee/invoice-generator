<?php

namespace App\Jobs;

use App\Actions\Invoices\ExtractAppendixText;
use App\Actions\Invoices\ParseLineItemSuggestion;
use App\Enums\LineItemSuggestionStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Reads an appendix and stores a suggested line item (vendor and total) on it.
 */
class ReadAppendixLineItem implements ShouldQueue
{
    use Queueable;

    public const string PROPERTY = 'line_item_suggestion';

    public int $tries = 1;

    public int $timeout = 300;

    /**
     * Skip the job when the appendix was removed before it ran.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Media $appendix) {}

    public function handle(ExtractAppendixText $extractText, ParseLineItemSuggestion $parseSuggestion): void
    {
        try {
            $suggestion = $parseSuggestion->handle($extractText->handle($this->appendix));
        } catch (Throwable $exception) {
            report($exception);

            $this->store(['status' => LineItemSuggestionStatus::Failed->value]);

            return;
        }

        $this->store([
            'status' => $suggestion['amount'] === null
                ? LineItemSuggestionStatus::NoMatch->value
                : LineItemSuggestionStatus::Ready->value,
            'description' => $suggestion['description'] ?? pathinfo($this->appendix->file_name, PATHINFO_FILENAME),
            'amount' => $suggestion['amount'],
        ]);
    }

    /**
     * @param  array<string, string|null>  $suggestion
     */
    private function store(array $suggestion): void
    {
        $this->appendix->refresh();
        $this->appendix->setCustomProperty(self::PROPERTY, $suggestion)->save();
    }
}
