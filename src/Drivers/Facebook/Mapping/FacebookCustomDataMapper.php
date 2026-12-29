<?php

namespace MixCode\MixPixel\Drivers\Facebook\Mapping;

use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\ConversionPayload;

final class FacebookCustomDataMapper
{
    /**
     * @return array<string, mixed>
     */
    public function map(ConversionPayload $payload): array
    {
        $data = $payload->customParameters;

        if ($payload->value !== null) {
            $data['value'] = $payload->value;
        }

        if ($payload->currency !== null && trim($payload->currency) !== '') {
            $data['currency'] = strtoupper(trim($payload->currency));
        }

        if ($payload->contentIds !== []) {
            $data['content_ids'] = $payload->contentIds;
        } elseif ($payload->contents !== []) {
            $data['content_ids'] = array_map(
                static fn (ContentItem $item): string => $item->id,
                $payload->contents,
            );
        }

        if ($payload->contents !== []) {
            $data['contents'] = array_map(
                static function (ContentItem $item): array {
                    $entry = [
                        'id' => $item->id,
                        'quantity' => $item->quantity,
                    ];

                    if ($item->price !== null) {
                        $entry['item_price'] = $item->price;
                    }

                    return $entry;
                },
                $payload->contents,
            );

            $data['num_items'] = array_sum(array_map(
                static fn (ContentItem $item): int => $item->quantity,
                $payload->contents,
            ));
        }

        if ($payload->contentType !== null && trim($payload->contentType) !== '') {
            $data['content_type'] = $payload->contentType;
        }

        if ($payload->contentName !== null && trim($payload->contentName) !== '') {
            $data['content_name'] = $payload->contentName;
        }

        if ($payload->searchTerm !== null && trim($payload->searchTerm) !== '') {
            $data['search_string'] = $payload->searchTerm;
        }

        if ($payload->orderId !== null && trim($payload->orderId) !== '') {
            $data['order_id'] = $payload->orderId;
        }

        return $data;
    }
}
