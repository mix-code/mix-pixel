<?php

namespace MixCode\MixPixel\Drivers\TikTok\Mapping;

use MixCode\MixPixel\Core\Data\ContentItem;
use MixCode\MixPixel\Core\Data\ConversionPayload;

final class TikTokPropertiesMapper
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

        if ($payload->contents !== []) {
            $data['contents'] = array_map(
                static function (ContentItem $item) use ($payload): array {
                    $entry = [
                        'content_id' => $item->id,
                        'quantity' => $item->quantity,
                    ];

                    $contentType = $item->itemType ?? $payload->contentType;

                    if ($contentType !== null && trim($contentType) !== '') {
                        $entry['content_type'] = $contentType;
                    }

                    if ($item->name !== null && trim($item->name) !== '') {
                        $entry['content_name'] = $item->name;
                    }

                    if ($item->price !== null) {
                        $entry['price'] = $item->price;
                    }

                    if ($item->brand !== null && trim($item->brand) !== '') {
                        $entry['brand'] = $item->brand;
                    }

                    return $entry;
                },
                $payload->contents,
            );
        }

        if ($payload->contentIds !== []) {
            $data['content_ids'] = $payload->contentIds;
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
